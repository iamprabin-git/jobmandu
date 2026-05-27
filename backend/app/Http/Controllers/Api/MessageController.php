<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\NewMessageMail;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class MessageController extends Controller
{
    public function conversations(Request $request): JsonResponse
    {
        $user = $request->user();
        $filter = $request->query('filter', 'inbox');

        $query = Conversation::query()
            ->where('job_seeker_id', $user->id);

        match ($filter) {
            'archived' => $query->where('archived_by_seeker', true)->where('spam_by_seeker', false),
            'spam' => $query->where('spam_by_seeker', true),
            default => $query->where('archived_by_seeker', false)->where('spam_by_seeker', false),
        };

        $conversations = $query
            ->with(['company:id,name,slug,logo_path', 'application.jobPosting:id,title,slug', 'latestMessage'])
            ->withCount(['messages as unread_count' => function ($q) {
                $q->whereNull('read_at')->where('sender_type', 'company');
            }])
            ->orderByDesc('last_message_at')
            ->get()
            ->map(fn (Conversation $c) => [
                'id' => $c->id,
                'subject' => $c->subject,
                'company' => [
                    'name' => $c->company?->name,
                    'slug' => $c->company?->slug,
                    'logo' => $c->company?->logo_path ? asset('storage/'.$c->company->logo_path) : null,
                ],
                'job' => [
                    'title' => $c->application?->jobPosting?->title,
                    'slug' => $c->application?->jobPosting?->slug,
                ],
                'last_message' => $c->latestMessage ? [
                    'body' => $c->latestMessage->body,
                    'sender_type' => $c->latestMessage->sender_type,
                    'created_at' => $c->latestMessage->created_at->toISOString(),
                ] : null,
                'unread_count' => $c->unread_count,
                'updated_at' => $c->last_message_at?->toISOString(),
            ]);

        $totalUnread = Conversation::query()
            ->where('job_seeker_id', $user->id)
            ->where('archived_by_seeker', false)
            ->where('spam_by_seeker', false)
            ->withCount(['messages as unread_count' => function ($q) {
                $q->whereNull('read_at')->where('sender_type', 'company');
            }])
            ->get()
            ->sum('unread_count');

        return response()->json(['data' => $conversations, 'unread_count' => $totalUnread]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = Message::query()
            ->whereNull('read_at')
            ->where('sender_type', 'company')
            ->whereHas('conversation', function ($q) use ($request) {
                $q->where('job_seeker_id', $request->user()->id)
                    ->where('archived_by_seeker', false);
            })
            ->count();

        return response()->json(['unread_count' => $count]);
    }

    public function messages(Request $request, int $conversationId): JsonResponse
    {
        $user = $request->user();

        $conversation = Conversation::query()
            ->where('id', $conversationId)
            ->where('job_seeker_id', $user->id)
            ->with(['company:id,name,slug,logo_path', 'application.jobPosting'])
            ->firstOrFail();

        Message::query()
            ->where('conversation_id', $conversationId)
            ->where('sender_type', 'company')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = $conversation->messages()
            ->with('sender:id,name')
            ->get()
            ->map(fn (Message $m) => [
                'id' => $m->id,
                'body' => $m->body,
                'sender_type' => $m->sender_type,
                'sender_name' => $m->sender?->name,
                'read_at' => $m->read_at?->toISOString(),
                'created_at' => $m->created_at->toISOString(),
            ]);

        $jp = $conversation->application?->jobPosting;

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'subject' => $conversation->subject,
                'applied_at' => $conversation->application?->created_at?->toISOString(),
                'company' => [
                    'name' => $conversation->company?->name,
                    'slug' => $conversation->company?->slug,
                    'logo' => $conversation->company?->logo_path ? asset('storage/'.$conversation->company->logo_path) : null,
                ],
                'job' => [
                    'title' => $jp?->title,
                    'slug' => $jp?->slug,
                    'location' => $jp?->location,
                    'type' => $jp?->type,
                    'salary_min' => $jp?->salary_min,
                    'salary_max' => $jp?->salary_max,
                    'job_level' => $jp?->job_level,
                    'education' => $jp?->education,
                    'experience' => $jp?->experience,
                    'work_shift' => $jp?->work_shift,
                ],
            ],
            'messages' => $messages,
        ]);
    }

    public function startConversation(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'application_id' => ['required', 'integer', 'exists:applications,id'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $application = \App\Models\Application::query()
            ->where('id', $validated['application_id'])
            ->where('user_id', $user->id)
            ->with(['jobPosting.company.user'])
            ->firstOrFail();

        $existing = Conversation::query()
            ->where('application_id', $application->id)
            ->where('job_seeker_id', $user->id)
            ->first();

        if ($existing) {
            $message = Message::query()->create([
                'conversation_id' => $existing->id,
                'sender_id' => $user->id,
                'sender_type' => 'job_seeker',
                'body' => $validated['body'],
            ]);

            $existing->update(['last_message_at' => now()]);

            return response()->json([
                'conversation_id' => $existing->id,
                'message' => [
                    'id' => $message->id,
                    'body' => $message->body,
                    'sender_type' => $message->sender_type,
                    'sender_name' => $user->name,
                    'created_at' => $message->created_at->toISOString(),
                ],
            ], 200);
        }

        $conversation = Conversation::query()->create([
            'application_id' => $application->id,
            'job_seeker_id' => $user->id,
            'company_id' => $application->jobPosting->company_id,
            'subject' => 'Re: '.$application->jobPosting->title,
            'last_message_at' => now(),
        ]);

        $message = Message::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'sender_type' => 'job_seeker',
            'body' => $validated['body'],
        ]);

        $companyUser = $application->jobPosting->company?->user;
        if ($companyUser) {
            try {
                Mail::to($companyUser->email)->send(
                    new NewMessageMail(
                        $user->name,
                        $application->jobPosting->title,
                        $validated['body'],
                        'job_seeker',
                    )
                );
            } catch (\Throwable $e) {
                \Log::error('New conversation email failed: '.$e->getMessage());
            }
        }

        return response()->json([
            'conversation_id' => $conversation->id,
            'message' => [
                'id' => $message->id,
                'body' => $message->body,
                'sender_type' => $message->sender_type,
                'sender_name' => $user->name,
                'created_at' => $message->created_at->toISOString(),
            ],
        ], 201);
    }

    public function send(Request $request, int $conversationId): JsonResponse
    {
        $user = $request->user();

        $conversation = Conversation::query()
            ->where('id', $conversationId)
            ->where('job_seeker_id', $user->id)
            ->firstOrFail();

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $message = Message::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'sender_type' => 'job_seeker',
            'body' => $validated['body'],
        ]);

        $conversation->update(['last_message_at' => now()]);

        $conversation->loadMissing(['company.user', 'application.jobPosting']);
        $companyUser = $conversation->company?->user;

        if ($companyUser) {
            try {
                Mail::to($companyUser->email)->send(
                    new NewMessageMail($user->name, $conversation->application?->jobPosting?->title ?? 'a position', $validated['body'], 'job_seeker')
                );
            } catch (\Throwable $e) {
                \Log::error('Message email notification failed: '.$e->getMessage());
            }
        }

        return response()->json([
            'message' => [
                'id' => $message->id,
                'body' => $message->body,
                'sender_type' => $message->sender_type,
                'sender_name' => $user->name,
                'created_at' => $message->created_at->toISOString(),
            ],
        ], 201);
    }

    public function archive(Request $request, int $conversationId): JsonResponse
    {
        Conversation::query()
            ->where('id', $conversationId)
            ->where('job_seeker_id', $request->user()->id)
            ->update(['archived_by_seeker' => true, 'spam_by_seeker' => false]);

        return response()->json(['message' => 'Conversation archived.']);
    }

    public function spam(Request $request, int $conversationId): JsonResponse
    {
        Conversation::query()
            ->where('id', $conversationId)
            ->where('job_seeker_id', $request->user()->id)
            ->update(['spam_by_seeker' => true, 'archived_by_seeker' => false]);

        return response()->json(['message' => 'Conversation marked as spam.']);
    }

    public function moveToInbox(Request $request, int $conversationId): JsonResponse
    {
        Conversation::query()
            ->where('id', $conversationId)
            ->where('job_seeker_id', $request->user()->id)
            ->update(['archived_by_seeker' => false, 'spam_by_seeker' => false]);

        return response()->json(['message' => 'Conversation moved to inbox.']);
    }
}
