<x-filament-panels::page>
    @if(!$activeConversationId)
        {{-- FILAMENT-STYLE TABLE --}}
        <div class="fi-ta rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="fi-ta-content divide-y divide-gray-200 overflow-x-auto dark:divide-white/10 dark:border-t-white/10">
                <table class="fi-ta-table w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/5">
                    <thead class="divide-y divide-gray-200 dark:divide-white/5">
                        <tr class="bg-gray-50 dark:bg-white/5">
                            <th class="fi-ta-header-cell px-3 py-3.5 sm:first-of-type:ps-6 sm:last-of-type:pe-6">
                                <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">Applicant</span>
                            </th>
                            <th class="fi-ta-header-cell px-3 py-3.5">
                                <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">Phone</span>
                            </th>
                            <th class="fi-ta-header-cell px-3 py-3.5">
                                <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">Job</span>
                            </th>
                            <th class="fi-ta-header-cell px-3 py-3.5">
                                <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">Status</span>
                            </th>
                            <th class="fi-ta-header-cell px-3 py-3.5 sm:last-of-type:pe-6">
                                <button wire:click="$set('filter', 'inbox')" class="flex items-center gap-x-1 fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">
                                    Date
                                    <x-heroicon-m-chevron-down class="size-4 text-gray-400" />
                                </button>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 whitespace-nowrap dark:divide-white/5">
                        @forelse($this->conversations as $convo)
                            <tr
                                wire:click="selectConversation({{ $convo->id }})"
                                class="fi-ta-row cursor-pointer transition duration-75 hover:bg-gray-50 dark:hover:bg-white/5 {{ $convo->unread_count > 0 ? 'bg-primary-50/50 dark:bg-primary-400/5' : '' }}"
                            >
                                <td class="fi-ta-cell px-3 py-4 sm:first-of-type:ps-6">
                                    <div>
                                        <div class="text-sm {{ $convo->unread_count > 0 ? 'font-bold text-gray-950 dark:text-white' : 'text-gray-950 dark:text-white' }}">
                                            {{ $convo->jobSeeker?->name ?? '—' }}
                                        </div>
                                        <div class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ $convo->jobSeeker?->email }}
                                        </div>
                                    </div>
                                </td>
                                <td class="fi-ta-cell px-3 py-4">
                                    <div class="text-sm text-gray-950 dark:text-white">
                                        {{ $convo->jobSeeker?->phone ?? '—' }}
                                    </div>
                                </td>
                                <td class="fi-ta-cell px-3 py-4">
                                    <div class="text-sm text-gray-950 dark:text-white">
                                        {{ $convo->application?->jobPosting?->title ?? '—' }}
                                    </div>
                                </td>
                                <td class="fi-ta-cell px-3 py-4">
                                    @php
                                        $status = $convo->application?->status?->value ?? 'pending';
                                        $statusColor = match($status) {
                                            'offered', 'hired' => 'text-orange-600 dark:text-orange-400',
                                            'rejected' => 'text-red-600 dark:text-red-400',
                                            'interview' => 'text-amber-600 dark:text-amber-400',
                                            'shortlisted' => 'text-indigo-600 dark:text-indigo-400',
                                            'reviewed' => 'text-blue-600 dark:text-blue-400',
                                            default => 'text-gray-500 dark:text-gray-400',
                                        };
                                    @endphp
                                    <div class="text-sm {{ $statusColor }}">
                                        {{ $status }}
                                    </div>
                                </td>
                                <td class="fi-ta-cell px-3 py-4 sm:last-of-type:pe-6">
                                    <div class="text-sm text-gray-950 dark:text-white">
                                        {{ $convo->last_message_at?->format('M d, Y H:i:s') ?? '—' }}
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-12 text-center">
                                    <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800 mb-3">
                                        <x-heroicon-o-chat-bubble-left-right class="size-5 text-gray-400" />
                                    </div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">No conversations yet</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer --}}
            @if($this->conversations->count() > 0)
                <div class="fi-ta-footer border-t border-gray-200 dark:border-white/10 px-3 py-3 sm:px-6">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Showing 1 to {{ $this->conversations->count() }} of {{ $this->conversations->count() }} results
                        </p>
                        <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                            Per page
                            <select class="rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm py-1 px-2">
                                <option>10</option>
                                <option>25</option>
                                <option>50</option>
                            </select>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @else
        {{-- CHAT VIEW --}}
        @php $convo = $this->activeConversation; @endphp
        @if($convo)
            <div class="flex overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900" style="height: calc(100vh - 200px); min-height: 500px;">

                <div class="flex flex-1 flex-col min-w-0">
                    {{-- Header --}}
                    <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-700 px-5 py-3 bg-white dark:bg-gray-900">
                        <div class="flex items-center gap-3 min-w-0">
                            <button type="button" wire:click="$set('activeConversationId', null)" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-700 transition" title="Back to list">
                                <x-heroicon-o-arrow-left class="size-5" />
                            </button>
                            <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-100 dark:bg-primary-900 text-primary-700 dark:text-primary-300 text-sm font-bold">
                                {{ strtoupper(substr($convo->jobSeeker?->name ?? '?', 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ $convo->jobSeeker?->name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $convo->application?->jobPosting?->title }} · {{ $convo->jobSeeker?->email }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button wire:click="archiveConversation({{ $convo->id }})" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-600 transition" title="Archive">
                                <x-heroicon-o-archive-box class="size-4" />
                            </button>
                        </div>
                    </div>

                    {{-- Status banner --}}
                    <div class="border-b border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50 px-5 py-2 text-center">
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Applied on <span class="font-medium">{{ $convo->application?->created_at?->format('jS F Y') }}</span>
                            · Status: <span class="font-semibold text-primary-600">{{ ucfirst($convo->application?->status?->value ?? 'pending') }}</span>
                            @if($convo->application?->resume_path)
                                · <a href="{{ asset('storage/' . $convo->application->resume_path) }}" target="_blank" class="font-medium text-primary-600 hover:underline">View Resume</a>
                            @endif
                        </p>
                    </div>

                    {{-- Messages --}}
                    <div class="flex-1 overflow-y-auto px-5 py-4 space-y-3 bg-gray-50/50 dark:bg-gray-950/30" id="messages-container">
                        @php $lastDate = null; @endphp
                        @foreach($convo->messages as $msg)
                            @php $msgDate = $msg->created_at->format('Y-m-d'); @endphp
                            @if($msgDate !== $lastDate)
                                <div class="flex items-center justify-center py-2">
                                    <span class="rounded-full bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 px-3 py-1 text-[11px] font-medium text-gray-600 dark:text-gray-300 shadow-sm">
                                        {{ $msg->created_at->format('j F Y') }}
                                    </span>
                                </div>
                                @php $lastDate = $msgDate; @endphp
                            @endif

                            <div class="flex {{ $msg->sender_type === 'company' ? 'justify-end' : 'justify-start' }}">
                                <div class="max-w-[65%]">
                                    <div class="rounded-2xl px-4 py-2.5 shadow-sm {{ $msg->sender_type === 'company' ? 'bg-primary-600 text-white rounded-tr-sm' : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-gray-100 rounded-tl-sm' }}">
                                        @if($msg->sender_type !== 'company')
                                            <p class="text-[11px] font-semibold text-primary-600 dark:text-primary-400 mb-1">{{ $msg->sender?->name }}</p>
                                        @endif
                                        <p class="text-[13px] leading-relaxed whitespace-pre-wrap">{{ $msg->body }}</p>
                                        <div class="flex items-center justify-end gap-1.5 mt-1 -mb-0.5">
                                            <span class="text-[10px] {{ $msg->sender_type === 'company' ? 'text-primary-200' : 'text-gray-400' }}">
                                                {{ $msg->created_at->format('g:i A') }}
                                            </span>
                                            @if($msg->sender_type === 'company')
                                                @if($msg->read_at)
                                                    <span class="text-[10px] text-blue-200">✓✓</span>
                                                @else
                                                    <span class="text-[10px] text-primary-300">✓</span>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        @if($convo->messages->isEmpty())
                            <div class="py-12 text-center">
                                <x-heroicon-o-chat-bubble-left-right class="mx-auto size-10 text-gray-300 dark:text-gray-600" />
                                <p class="mt-3 text-sm font-medium text-gray-500">No messages yet</p>
                                <p class="mt-1 text-xs text-gray-400">Send a message to start the conversation.</p>
                            </div>
                        @endif
                    </div>

                    {{-- Reply box --}}
                    <div class="border-t border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-4 py-3">
                        <form wire:submit.prevent="sendReply" class="flex items-end gap-3">
                            <textarea
                                wire:model="replyBody"
                                rows="1"
                                placeholder="Type a message..."
                                class="w-full flex-1 rounded-2xl border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800 pl-4 pr-4 py-3 text-sm text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:border-primary-500 focus:ring-1 focus:ring-primary-500 resize-none"
                                style="min-height: 44px; max-height: 120px;"
                                onInput="this.style.height='44px'; this.style.height=Math.min(this.scrollHeight, 120)+'px';"
                            ></textarea>
                            <button type="submit" class="flex size-11 shrink-0 items-center justify-center rounded-full bg-primary-600 text-white shadow-sm hover:bg-primary-700 transition">
                                <x-heroicon-o-paper-airplane class="size-5" />
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Right sidebar --}}
                <div class="hidden xl:flex w-72 flex-col border-l border-gray-200 dark:border-gray-700 shrink-0 bg-white dark:bg-gray-900">
                    <div class="flex-1 overflow-y-auto p-5">
                        @php $seeker = $convo->jobSeeker; $jp = $convo->application?->jobPosting; @endphp

                        <div class="text-center pb-4 border-b border-gray-200 dark:border-gray-700">
                            <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-primary-100 dark:bg-primary-900 text-primary-700 dark:text-primary-300 text-xl font-bold">
                                {{ strtoupper(substr($seeker?->name ?? '?', 0, 1)) }}
                            </div>
                            <h3 class="mt-3 text-sm font-bold text-gray-900 dark:text-white">{{ $seeker?->name }}</h3>
                            @if($seeker?->headline)
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $seeker->headline }}</p>
                            @endif
                            <div class="mt-2 space-y-0.5">
                                <p class="text-xs text-gray-400">{{ $seeker?->email }}</p>
                                @if($seeker?->phone)
                                    <p class="text-xs text-gray-400">{{ $seeker->phone }}</p>
                                @endif
                            </div>
                        </div>

                        @if($seeker?->skills && count($seeker->skills) > 0)
                            <div class="py-4 border-b border-gray-200 dark:border-gray-700">
                                <h4 class="text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2.5">Skills</h4>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($seeker->skills as $skill)
                                        <span class="rounded-full bg-primary-50 dark:bg-primary-950/30 border border-primary-200 dark:border-primary-800 px-2.5 py-0.5 text-[10px] font-medium text-primary-700 dark:text-primary-300">{{ $skill }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if($jp)
                            <div class="py-4 border-b border-gray-200 dark:border-gray-700">
                                <h4 class="text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2.5">Applied for</h4>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $jp->title }}</p>
                                <div class="mt-2.5 space-y-2">
                                    @if($jp->location)
                                        <div class="flex items-center gap-2 text-xs text-gray-500"><x-heroicon-o-map-pin class="size-3.5 shrink-0 text-gray-400" /> {{ $jp->location }}</div>
                                    @endif
                                    @if($jp->employment_type)
                                        <div class="flex items-center gap-2 text-xs text-gray-500"><x-heroicon-o-briefcase class="size-3.5 shrink-0 text-gray-400" /> {{ ucfirst(str_replace(['-','_'], ' ', $jp->employment_type)) }}</div>
                                    @endif
                                    @if($jp->salary_min || $jp->salary_max)
                                        <div class="flex items-center gap-2 text-xs text-gray-500">
                                            <x-heroicon-o-banknotes class="size-3.5 shrink-0 text-gray-400" />
                                            @if($jp->salary_min && $jp->salary_max) £{{ number_format($jp->salary_min) }} – £{{ number_format($jp->salary_max) }}
                                            @elseif($jp->salary_min) From £{{ number_format($jp->salary_min) }}
                                            @else Up to £{{ number_format($jp->salary_max) }} @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        <div class="pt-4">
                            <h4 class="text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2.5">Application</h4>
                            <div class="rounded-xl bg-gray-50 dark:bg-gray-800 p-3.5 space-y-2">
                                <div class="flex justify-between text-xs">
                                    <span class="text-gray-500">Status</span>
                                    <span class="rounded-full bg-primary-100 dark:bg-primary-900/50 px-2 py-0.5 text-[10px] font-semibold text-primary-700 dark:text-primary-300">{{ ucfirst($convo->application?->status?->value ?? 'pending') }}</span>
                                </div>
                                <div class="flex justify-between text-xs">
                                    <span class="text-gray-500">Applied</span>
                                    <span class="text-gray-700 dark:text-gray-300">{{ $convo->application?->created_at?->format('j M Y') }}</span>
                                </div>
                                @if($convo->application?->resume_path)
                                    <div class="pt-1.5 border-t border-gray-200 dark:border-gray-700 mt-1.5">
                                        <a href="{{ asset('storage/' . $convo->application->resume_path) }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-medium text-primary-600 hover:underline">
                                            <x-heroicon-o-document-arrow-down class="size-3.5" /> Download Resume
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif

    <script>
        document.addEventListener('livewire:navigated', scrollMessages);
        document.addEventListener('DOMContentLoaded', scrollMessages);
        document.addEventListener('livewire:morph.updated', scrollMessages);
        function scrollMessages() {
            setTimeout(() => {
                const el = document.getElementById('messages-container');
                if (el) el.scrollTop = el.scrollHeight;
            }, 100);
        }
    </script>
</x-filament-panels::page>
