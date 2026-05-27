<x-mail::message>
# Hello {{ $applicantName }},

@if($statusKey === 'reviewed')
We wanted to let you know that your application for **{{ $jobTitle }}** at **{{ $companyName }}** is currently being reviewed by the hiring team.

We appreciate your patience and will get back to you with an update soon.

@elseif($statusKey === 'shortlisted')
Great news! After careful review, you have been **shortlisted** for the position of **{{ $jobTitle }}** at **{{ $companyName }}**.

This means your profile stood out among the applicants, and the team would like to learn more about you. Please keep an eye on your email for further updates regarding next steps.

@elseif($statusKey === 'interview')
We are pleased to invite you for an **interview** for the position of **{{ $jobTitle }}** at **{{ $companyName }}**.

@if($interviewDate)
**Date & Time:** {{ $interviewDate }}
@endif

@if($interviewLocation)
**Location / Meeting Link:** {{ $interviewLocation }}
@endif

Please confirm your availability by replying to this email. If you need to reschedule, let us know as soon as possible.

@elseif($statusKey === 'offered')
Congratulations! We are delighted to extend a **job offer** to you for the position of **{{ $jobTitle }}** at **{{ $companyName }}**.

We were very impressed with your qualifications and interviews, and we believe you will be a great addition to our team.

Please review the offer details and feel free to reach out if you have any questions. We look forward to your response.

@elseif($statusKey === 'hired')
Welcome to the team! 🎉

We are thrilled to confirm that you have been officially **hired** for the position of **{{ $jobTitle }}** at **{{ $companyName }}**.

We will be in touch shortly with onboarding details and next steps. Congratulations once again!

@elseif($statusKey === 'rejected')
Thank you for your interest in the **{{ $jobTitle }}** position at **{{ $companyName }}**.

After careful consideration, we have decided to move forward with other candidates at this time. This was a difficult decision, as we received many strong applications.

@if($rejectionReason)
**Feedback:** {{ $rejectionReason }}
@endif

We encourage you to apply for future openings that match your skills and experience. We wish you all the best in your job search.

@else
There has been an update to your application for **{{ $jobTitle }}** at **{{ $companyName }}**.

**Current Status:** {{ $statusLabel }}
@endif

@if($customMessage)
---

**Message from {{ $companyName }}:**

{{ $customMessage }}
@endif

<x-mail::button :url="$dashboardUrl">
View My Applications
</x-mail::button>

Thanks,<br>
{{ $companyName }} via {{ config('app.name') }}
</x-mail::message>
