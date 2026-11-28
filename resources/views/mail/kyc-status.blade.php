<x-mail::message>
# Your KYC status has been updated

Hello {{ $client->name }},

Your KYC verification status with {{ ra_setting('brand') }} is now **{{ $client->kra_status->getLabel() }}**.

@if ($client->kra_remarks)
**Remarks:** {{ $client->kra_remarks }}
@endif

@if ($client->kra_status === \App\Enums\KraStatus::Verified)
You can now choose a research plan and pay the fee through CeFCoM.
@else
Please review the remarks and update your KYC details, or contact {{ ra_setting('compliance_officer.email') }} for help.
@endif

<x-mail::button :url="$url">
Go to your account
</x-mail::button>

{{ ra_setting('brand') }} · SEBI Reg. No. {{ ra_setting('sebi_reg_no') }}
</x-mail::message>
