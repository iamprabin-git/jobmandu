<x-mail::message>
# New Message from {{ $senderName }}

You have a new message regarding **{{ $jobTitle }}**:

<x-mail::panel>
{{ Str::limit($messageBody, 300) }}
</x-mail::panel>

<x-mail::button :url="config('app.frontend_url', 'http://localhost:3000') . '/dashboard/messages'">
View Messages
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
