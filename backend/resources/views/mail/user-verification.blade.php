<x-mail::message>
# Verify your email

Hello {{ $name }},

Click the button below to verify your JobMandu account. This link expires in 24 hours.

<x-mail::button :url="$verifyUrl">
Verify email
</x-mail::button>

If you did not create an account, you can ignore this message.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
