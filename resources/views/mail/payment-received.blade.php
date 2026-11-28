<x-mail::message>
# We received your payment details

Hello {{ $payment->user->name }},

Thank you. We have received your payment details for the **{{ $payment->plan->name }}** plan and will verify them against the CeFCoM statement, usually within one working day.

| | |
|:--|:--|
| **Reference ID** | {{ $payment->reference_id }} |
| **Paid on** | {{ $payment->paid_on->format('d M Y') }} |
| **Amount** | {{ inr($payment->total) }} |
| **Status** | Pending verification |

Your subscription starts on the day the payment is verified. We'll email you the invoice.

<x-mail::button :url="$url">
View payment status
</x-mail::button>

{{ ra_setting('brand') }} · SEBI Reg. No. {{ ra_setting('sebi_reg_no') }}. We never ask for fees in personal bank accounts.
</x-mail::message>
