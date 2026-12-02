<x-mail::message>
# KYC pending review

A client has submitted their PAN for KYC verification.

| | |
|:--|:--|
| **Client** | {{ $client->name }} |
| **Email** | {{ $client->email }} |
| **PAN** | {{ $client->masked_pan }} (full PAN visible in the admin panel) |

Please check the PAN on the KRA portal and record the result (Verified / Rejected / Not found) in the admin panel.

<x-mail::button :url="$adminUrl">
Open admin panel
</x-mail::button>
</x-mail::message>
