<x-mail::message>
# We could not verify your payment

Hello {{ $payment->user->name }},

We were unable to verify payment reference **{{ $payment->reference_id }}** for the **{{ $payment->plan->name }}** plan.

**Reason:** {{ $payment->rejection_reason }}

Please check the details on your CeFCoM receipt and submit them again, or reply to this email if you believe this is a mistake. If any amount was debited and cannot be matched, it will be handled as per our Refund Policy.

<x-mail::button :url="$url">
View payment
</x-mail::button>

{{ ra_setting('brand') }} · SEBI Reg. No. {{ ra_setting('sebi_reg_no') }}
</x-mail::message>
