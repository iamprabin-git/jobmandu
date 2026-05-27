<x-mail::message>
# New {{ ucfirst($accountType) }} Registration

A new **{{ $accountType }}** account has been registered on JobMandu.

**Name:** {{ $userName }}
**Email:** {{ $userEmail }}
@if($accountType === 'company' && $companyName)
**Company:** {{ $companyName }}
**Status:** Pending Approval
@endif

@if($accountType === 'company')
Please review and approve this company registration from the admin panel.

<x-mail::button :url="$adminUrl">
Go to Admin Panel
</x-mail::button>
@else
This job seeker has been registered and a verification email has been sent to them.
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
