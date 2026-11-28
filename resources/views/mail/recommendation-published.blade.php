<x-mail::message>
# New research published

Hello {{ $client->name }},

A new recommendation on **{{ $rec->instrument }}** ({{ $rec->exchange }}) was published at {{ $rec->published_at->format('d M Y, h:i A') }} IST for your subscription.

Log in to view the entry range, targets, stop-loss, rationale and research report.

<x-mail::button :url="$url">
View in my dashboard
</x-mail::button>

Investment in securities market are subject to market risks. Read all the related documents carefully before investing. Registration granted by SEBI, enlistment as RA with Exchange and certification from NISM in no way guarantee performance of the intermediary or provide any assurance of returns to investors.

{{ ra_setting('name') }} · SEBI Reg. No. {{ ra_setting('sebi_reg_no') }}
</x-mail::message>
