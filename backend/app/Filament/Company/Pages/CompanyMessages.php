<?php

namespace App\Filament\Company\Pages;

use App\Mail\NewMessageMail;
use App\Models\Application;
use App\Models\Conversation;
use App\Models\Message;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;

class CompanyMessages extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Messages';

    protected static string|\UnitEnum|null $navigationGroup = 'CRM';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Messages';

    protected string $view = 'filament.company.pages.company-messages';

    public ?int $activeConversationId = null;

    public string $replyBody = '';

    public string $filter = 'inbox';

    public static function getNavigationBadge(): ?string
    {
        $companyId = auth()->user()?->company?->id;
        if (! $companyId) {
            return null;
        }

        $count = Message::query()
            ->whereNull('read_at')
            ->where('sender_type', 'job_seeker')
            ->whereHas('conversation', function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                    ->where('archived_by_company', false)
                    ->where('spam_by_company', false);
            })
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'info';
    }

    public function getConversationsProperty()
    {
        $companyId = auth()->user()?->company?->id;

        $query = Conversation::query()
            ->where('company_id', $companyId);

        match ($this->filter) {
            'archived' => $query->where('archived_by_company', true)->where('spam_by_company', false),
            'spam' => $query->where('spam_by_company', true),
            default => $query->where('archived_by_company', false)->where('spam_by_company', false),
        };

        return $query
            ->with(['jobSeeker:id,name,email,phone', 'application.jobPosting:id,title,slug', 'latestMessage'])
            ->withCount(['messages as unread_count' => function ($q) {
                $q->whereNull('read_at')->where('sender_type', 'job_seeker');
            }])
            ->orderByDesc('last_message_at')
            ->get();
    }

    public function getActiveConversationProperty(): ?Conversation
    {
        if (! $this->activeConversationId) {
            return null;
        }

        $companyId = auth()->user()?->company?->id;

        return Conversation::query()
            ->where('id', $this->activeConversationId)
            ->where('company_id', $companyId)
            ->with(['jobSeeker:id,name,email,phone,headline,skills', 'application.jobPosting', 'messages.sender:id,name'])
            ->first();
    }

    public function selectConversation(int $id): void
    {
        $this->activeConversationId = $id;
        $this->replyBody = '';

        Message::query()
            ->where('conversation_id', $id)
            ->where('sender_type', 'job_seeker')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function setFilter(string $filter): void
    {
        $this->filter = $filter;
        $this->activeConversationId = null;
        $this->replyBody = '';
    }

    public function sendReply(): void
    {
        if (empty(trim($this->replyBody))) {
            Notification::make()->title('Message cannot be empty')->danger()->send();

            return;
        }

        $conversation = $this->activeConversation;
        if (! $conversation) {
            return;
        }

        $user = auth()->user();

        Message::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'sender_type' => 'company',
            'body' => $this->replyBody,
        ]);

        $conversation->update(['last_message_at' => now()]);

        try {
            $conversation->loadMissing(['jobSeeker', 'application.jobPosting']);

            Mail::to($conversation->jobSeeker->email)->send(
                new NewMessageMail(
                    $user->company?->name ?? $user->name,
                    $conversation->application?->jobPosting?->title ?? 'a position',
                    $this->replyBody,
                    'company',
                )
            );
        } catch (\Throwable $e) {
            \Log::error('Reply email failed: '.$e->getMessage());
        }

        $this->replyBody = '';

        Notification::make()->title('Reply sent')->success()->send();
    }

    public function archiveConversation(int $id): void
    {
        Conversation::query()
            ->where('id', $id)
            ->where('company_id', auth()->user()?->company?->id)
            ->update(['archived_by_company' => true, 'spam_by_company' => false]);

        if ($this->activeConversationId === $id) {
            $this->activeConversationId = null;
        }

        Notification::make()->title('Conversation archived')->send();
    }

    public function spamConversation(int $id): void
    {
        Conversation::query()
            ->where('id', $id)
            ->where('company_id', auth()->user()?->company?->id)
            ->update(['spam_by_company' => true, 'archived_by_company' => false]);

        if ($this->activeConversationId === $id) {
            $this->activeConversationId = null;
        }

        Notification::make()->title('Reported as spam')->warning()->send();
    }

    public function moveToInbox(int $id): void
    {
        Conversation::query()
            ->where('id', $id)
            ->where('company_id', auth()->user()?->company?->id)
            ->update(['archived_by_company' => false, 'spam_by_company' => false]);

        if ($this->activeConversationId === $id) {
            $this->activeConversationId = null;
        }

        Notification::make()->title('Moved to inbox')->success()->send();
    }

    protected function getHeaderActions(): array
    {
        $companyId = auth()->user()?->company?->id;

        return [
            Action::make('new_message')
                ->label('New Message')
                ->icon('heroicon-o-pencil-square')
                ->color('primary')
                ->form([
                    Select::make('application_id')
                        ->label('Select Applicant')
                        ->options(function () use ($companyId) {
                            return Application::query()
                                ->whereHas('jobPosting', fn ($q) => $q->where('company_id', $companyId))
                                ->whereDoesntHave('conversation')
                                ->with(['user', 'jobPosting'])
                                ->get()
                                ->mapWithKeys(fn (Application $a) => [
                                    $a->id => ($a->applicant_name ?? $a->user?->name).' — '.$a->jobPosting?->title,
                                ]);
                        })
                        ->searchable()
                        ->required(),
                    Textarea::make('body')
                        ->label('Message')
                        ->required()
                        ->rows(4)
                        ->maxLength(5000)
                        ->placeholder('Write your message...'),
                ])
                ->action(function (array $data): void {
                    $user = auth()->user();
                    $application = Application::query()
                        ->with(['user', 'jobPosting'])
                        ->findOrFail($data['application_id']);

                    $conversation = Conversation::query()->create([
                        'application_id' => $application->id,
                        'job_seeker_id' => $application->user_id,
                        'company_id' => $user->company->id,
                        'subject' => 'Re: '.$application->jobPosting?->title,
                        'last_message_at' => now(),
                    ]);

                    Message::query()->create([
                        'conversation_id' => $conversation->id,
                        'sender_id' => $user->id,
                        'sender_type' => 'company',
                        'body' => $data['body'],
                    ]);

                    try {
                        Mail::to($application->user->email)->send(
                            new NewMessageMail(
                                $user->company?->name ?? $user->name,
                                $application->jobPosting?->title ?? 'a position',
                                $data['body'],
                                'company',
                            )
                        );
                    } catch (\Throwable $e) {
                        \Log::error('New conversation email failed: '.$e->getMessage());
                    }

                    $this->activeConversationId = $conversation->id;

                    Notification::make()->title('Conversation started')->success()->send();
                }),
        ];
    }
}
