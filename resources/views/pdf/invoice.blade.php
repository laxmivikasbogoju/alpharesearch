@php
    $rs = fn ($v) => str_replace('₹', 'Rs. ', inr($v));
    $isTaxInvoice = $gstin && (float) $payment->gst > 0;
    $sub = $payment->subscription;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Invoice {{ $payment->invoice_no }}</title>
<style>
    @page { margin: 28px 34px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1d2840; line-height: 1.45; }
    h1 { font-size: 20px; margin: 0; color: #121b2e; }
    .muted { color: #5b6886; }
    .brand { font-size: 17px; font-weight: bold; color: #121b2e; }
    .accent { color: #1b5f58; }
    table { width: 100%; border-collapse: collapse; }
    .meta td { vertical-align: top; padding: 0; }
    .box { border: 1px solid #ddd6c4; border-radius: 6px; padding: 10px 12px; }
    .items th { background: #f3f0e7; text-align: left; padding: 7px 8px; border-bottom: 1px solid #ddd6c4; font-size: 10px; }
    .items td { padding: 8px; border-bottom: 1px solid #ebe6d9; vertical-align: top; }
    .right { text-align: right; }
    .total td { font-weight: bold; font-size: 12px; border-top: 2px solid #121b2e; border-bottom: none; }
    .small { font-size: 8.5px; }
    .stamp { display: inline-block; border: 1.5px solid #1b5f58; color: #1b5f58; padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 10px; }
</style>
</head>
<body>
    <table class="meta">
        <tr>
            <td style="width: 60%;">
                <div class="brand">{{ ra_setting('brand') }}</div>
                <div>{{ ra_setting('name') }}</div>
                <div class="muted">{{ ra_setting('office_address') }}</div>
                <div class="muted">{{ ra_setting('email') }} · {{ ra_setting('phone') }}</div>
                <div style="margin-top: 4px;">SEBI Reg. No. <strong>{{ ra_setting('sebi_reg_no') }}</strong> · BSE Enlistment No. <strong>{{ ra_setting('bse_enlistment_no') }}</strong></div>
                @if ($gstin)
                    <div>GSTIN: <strong>{{ $gstin }}</strong></div>
                @endif
            </td>
            <td style="width: 40%;" class="right">
                <h1>{{ $isTaxInvoice ? 'Tax Invoice' : 'Invoice / Receipt' }}</h1>
                <div style="margin-top: 6px;">Invoice no.: <strong>{{ $payment->invoice_no }}</strong></div>
                <div>Invoice date: {{ $payment->verified_at->format('d M Y') }}</div>
                <div style="margin-top: 8px;"><span class="stamp">PAID</span></div>
            </td>
        </tr>
    </table>

    <table class="meta" style="margin-top: 18px;">
        <tr>
            <td style="width: 50%; padding-right: 8px;">
                <div class="box">
                    <div class="muted small">BILLED TO</div>
                    <div><strong>{{ $payment->user->name }}</strong></div>
                    @if ($payment->user->address)<div>{{ $payment->user->address }}</div>@endif
                    <div>{{ $payment->user->email }}@if ($payment->user->mobile) · {{ $payment->user->mobile }}@endif</div>
                    @if ($payment->user->pan)<div>PAN: {{ $payment->user->masked_pan }}</div>@endif
                </div>
            </td>
            <td style="width: 50%; padding-left: 8px;">
                <div class="box">
                    <div class="muted small">PAYMENT</div>
                    <div>Mode: {{ $payment->method === 'CEFCOM' ? 'CeFCoM (Centralised Fee Collection Mechanism)' : $payment->method }}</div>
                    <div>Reference: <strong>{{ $payment->reference_id }}</strong></div>
                    <div>Paid on: {{ $payment->paid_on->format('d M Y') }}</div>
                    <div>Verified on: {{ $payment->verified_at->format('d M Y') }}</div>
                </div>
            </td>
        </tr>
    </table>

    <table class="items" style="margin-top: 18px;">
        <thead>
            <tr>
                <th style="width: 6%;">#</th>
                <th>Description</th>
                <th style="width: 28%;">Service period</th>
                <th class="right" style="width: 18%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>
                    <strong>Research Analyst services: {{ $payment->plan->name }}</strong><br>
                    <span class="muted">{{ $payment->plan->segment_label }} · {{ $payment->plan->duration_label }} subscription</span>
                    @if ($isTaxInvoice)<br><span class="muted small">SAC 998399</span>@endif
                </td>
                <td>
                    @if ($sub)
                        {{ $sub->starts_at->format('d M Y') }} to {{ $sub->ends_at->format('d M Y') }}
                    @else
                        {{ $payment->plan->duration_days }} days from activation
                    @endif
                </td>
                <td class="right">{{ $rs($payment->amount) }}</td>
            </tr>
            @if ((float) $payment->gst > 0)
                <tr>
                    <td></td>
                    <td colspan="2">GST @ {{ rtrim(rtrim(number_format((float) $payment->plan->gst_percent, 2), '0'), '.') }}%</td>
                    <td class="right">{{ $rs($payment->gst) }}</td>
                </tr>
            @endif
            <tr class="total">
                <td></td>
                <td colspan="2">Total paid</td>
                <td class="right">{{ $rs($payment->total) }}</td>
            </tr>
        </tbody>
    </table>

    @unless ($gstin)
        <p class="muted" style="margin-top: 10px;">The Research Analyst is not registered under GST; no GST has been charged.</p>
    @endunless

    <div style="margin-top: 26px;" class="small muted">
        <p><strong>Grievances:</strong> {{ ra_setting('grievance_officer.email') }} · SEBI SCORES: scores.sebi.gov.in · SMART ODR: smartodr.in</p>
        <p>Investment in securities market are subject to market risks. Read all the related documents carefully before investing. Registration granted by SEBI, enlistment as RA with Exchange and certification from NISM in no way guarantee performance of the intermediary or provide any assurance of returns to investors.</p>
        <p>This is a computer-generated invoice and does not require a signature.</p>
    </div>
</body>
</html>
