<x-mail::message>
# Your subscription ends {{ $daysLeft <= 1 ? 'tomorrow' : 'in '.$daysLeft.' days' }}

Hello {{ $subscription->user->name }},

Your **{{ $subscription->plan->name }}** subscription is valid until **{{ $subscription->ends_at->format('d M Y, h:i A') }}**. After that, research for this plan will no longer be visible in your dashboard.

If you would like to continue, you can renew below. A renewal starts when your current period ends, so you do not lose any days. Renewing is entirely optional; please renew only if the service remains suitable for you.

<x-mail::button :url="$url">
Renew subscription
</x-mail::button>

Payments are accepted only through SEBI's Centralised Fee Collection Mechanism (CeFCoM). We never ask for payment to personal accounts.

{{ ra_setting('brand') }} · SEBI Reg. No. {{ ra_setting('sebi_reg_no') }}
</x-mail::message>
