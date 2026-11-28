<x-mail::message>
# Update on complaint {{ $complaint->ticket_no }}

Hello {{ $complaint->name }},

**Status:** {{ $complaint->status->getLabel() }}

{{ $update->note }}

@if ($complaint->resolution && in_array($complaint->status, [\App\Enums\ComplaintStatus::Resolved, \App\Enums\ComplaintStatus::Closed], true))
**Resolution:** {{ $complaint->resolution }}
@endif

@if ($url)
<x-mail::button :url="$url">
View complaint
</x-mail::button>
@endif

If you are not satisfied, you may lodge your complaint on SEBI SCORES (scores.sebi.gov.in) and thereafter through SMART ODR (smartodr.in).

Grievance Officer: {{ ra_setting('grievance_officer.name') }} · {{ ra_setting('grievance_officer.email') }}
</x-mail::message>
