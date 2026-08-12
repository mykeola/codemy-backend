<x-mail::message>
# Hello {{ $name }},

@if($days > 0)
Your Premium subscription is set to expire in **{{ $days }} {{ \Illuminate\Support\Str::plural('day', $days) }}**.

Don't lose your access to 100+ premium courses, exclusive webinars, and verified certificates. Renew now to keep your learning journey uninterrupted!
@else
Your Premium subscription has **expired**.

Your account has been moved to the free tier. You can no longer access premium-only courses or download new certificates. We'd love to have you back!
@endif

<x-mail::button :url="config('app.url') . '/subscribe'">
{{ $days > 0 ? 'Renew Subscription' : 'Upgrade to Premium' }}
</x-mail::button>

If you have any questions, feel free to reply to this email.

Happy Learning,<br>
The {{ config('app.name') }} Team
</x-mail::message>
