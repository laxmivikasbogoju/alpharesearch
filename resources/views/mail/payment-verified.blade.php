<x-mail::message>
# Your subscription is active

Hello {{ $payment->user->name }},

Your payment **{{ $payment->reference_id }}** has been verified.

| | |
|:--|:--|
| **Plan** | {{ $payment->plan->name }} |
| **Valid from** | {{ $payment->subscription?->starts_at?->format('d M Y') }} |
| **Valid until** | {{ $payment->subscription?->ends_at?->format('d M Y') }} |
| **Invoice no.** | {{ $payment->invoice_no }} |
| **Amount** | {{ inr($payment->total) }} |

Your invoice is attached. Research for your plan is now available in your dashboard.

<x-mail::button :url="$url">
Go to my dashboard
</x-mail::button>

Investment in securities market are subject to market risks. Read all the related documents carefully before investing. No assured returns.
</x-mail::message>
