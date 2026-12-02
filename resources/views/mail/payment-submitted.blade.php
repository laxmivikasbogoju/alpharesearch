<x-mail::message>
# Payment awaiting verification

| | |
|:--|:--|
| **Client** | {{ $payment->user->name }} ({{ $payment->user->email }}) |
| **Plan** | {{ $payment->plan->name }} |
| **Method** | {{ $payment->method }} |
| **Reference ID** | {{ $payment->reference_id }} |
| **Paid on** | {{ $payment->paid_on->format('d M Y') }} |
| **Amount declared** | {{ inr($payment->amount_paid) }} (invoice total {{ inr($payment->total) }}) |
| **Proof uploaded** | {{ $payment->screenshot_path ? 'Yes' : 'No' }} |
@if ($payment->suitability_acknowledged_at)
| **Suitability** | Client acknowledged a risk-profile mismatch warning |
@endif

Please match the reference against the CeFCoM statement, then verify or reject it in the admin panel.

<x-mail::button :url="$adminUrl">
Open admin panel
</x-mail::button>
</x-mail::message>
