<x-mail::message>
# Welcome to JobMandu, {{ $name }}!

Your company account for **{{ $companyName }}** has been registered successfully. Here are your login credentials:

<x-mail::panel>
**Email:** {{ $email }}
**Password:** {{ $password }}
</x-mail::panel>

For security, we recommend changing your password after your first login.

**What happens next?**
- Your company registration is currently **under review** by our admin team.
- Once approved, you will be able to log in to the Company Panel and start posting jobs.
- You will receive a notification when your account is approved.

<x-mail::button :url="$loginUrl">
Company Panel Login
</x-mail::button>

If you did not create this account, please ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
