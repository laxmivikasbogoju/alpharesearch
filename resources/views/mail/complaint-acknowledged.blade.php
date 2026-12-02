<x-mail::message>
# We've received your complaint

Hello {{ $complaint->name }},

Your complaint has been registered and acknowledged.

| | |
|:--|:--|
| **Ticket no.** | {{ $complaint->ticket_no }} |
| **Subject** | {{ $complaint->subject }} |
| **Received** | {{ $complaint->received_at->format('d M Y, h:i A') }} |

We aim to resolve complaints within **{{ ra_setting('grievance.resolve_within_days') }} days** of receipt.

@if ($url)
<x-mail::button :url="$url">
Track my complaint
</x-mail::button>
@else
Please quote the ticket number in any correspondence with us.
@endif

If you are not satisfied with our response, you may lodge your complaint on **SEBI SCORES** (scores.sebi.gov.in) and thereafter through **SMART ODR** (smartodr.in).

Grievance Officer: {{ ra_setting('grievance_officer.name') }} · {{ ra_setting('grievance_officer.email') }}
</x-mail::message>
