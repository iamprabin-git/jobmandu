<x-mail::message>
# Welcome to JobMandu, {{ $name }}!

Your job seeker account has been created successfully. Here are your login credentials:

<x-mail::panel>
**Email:** {{ $email }}
**Password:** {{ $password }}
</x-mail::panel>

For security, we recommend changing your password after your first login.

**Next steps:**
1. Verify your email (check for a separate verification email)
2. Complete your profile — add your phone number, skills, and upload your resume
3. Start applying for jobs!

<x-mail::button :url="$loginUrl">
Login to Your Account
</x-mail::button>

If you did not create this account, please ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
