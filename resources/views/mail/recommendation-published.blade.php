<x-mail::message>
# New recommendation in your dashboard

Hello {{ $client->name }},

There is a new recommendation in your dashboard for **{{ $rec->instrumentLabel() }}**.

<x-mail::panel>
**Instrument:** {{ strtoupper($rec->instrument) }}<br>
**Type:** {{ $rec->instrumentType() ?? \App\Models\Plan::SEGMENTS[$rec->segment] ?? $rec->segment }}<br>
**Exchange:** {{ $rec->exchange }}<br>
**Published:** {{ $rec->published_at->timezone(config('app.timezone'))->format('d M Y, h:i A') }} IST
</x-mail::panel>

Log in to your dashboard to view the entry range, targets, stop-loss, rationale and research report.

<x-mail::button :url="$url">
View in my dashboard
</x-mail::button>

Investment in securities market are subject to market risks. Read all the related documents carefully before investing. Registration granted by SEBI, enlistment as RA with Exchange and certification from NISM in no way guarantee performance of the intermediary or provide any assurance of returns to investors.

{{ ra_setting('name') }} · SEBI Reg. No. {{ ra_setting('sebi_reg_no') }}
</x-mail::message>
