<x-mail::message>
# New callback request

| | |
|:--|:--|
| **Name** | {{ $lead->name }} |
| **Phone** | {{ $lead->phone }} |
| **Email** | {{ $lead->email ?: '—' }} |
| **Plan of interest** | {{ $lead->plan?->name ?? '—' }} |
| **Received** | {{ $lead->created_at->format('d M Y, h:i A') }} IST |

@if ($lead->message)
**Message**

{{ $lead->message }}
@endif

<x-mail::button :url="$adminUrl">
Open admin panel
</x-mail::button>

Please record the outcome of the call in the admin panel (Leads).
</x-mail::message>
