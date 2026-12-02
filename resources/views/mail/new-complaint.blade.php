<x-mail::message>
# New complaint: {{ $complaint->ticket_no }}

| | |
|:--|:--|
| **Client** | {{ $complaint->name }} ({{ $complaint->email }}) |
| **Category** | {{ \App\Models\Complaint::CATEGORIES[$complaint->category] ?? $complaint->category }} |
| **Subject** | {{ $complaint->subject }} |
| **Received** | {{ $complaint->received_at->format('d M Y, h:i A') }} |
| **Resolve by** | {{ $resolveBy->format('d M Y') }} |

{{ $complaint->description }}

<x-mail::button :url="$adminUrl">
Open admin panel
</x-mail::button>
</x-mail::message>
