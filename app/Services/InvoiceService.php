<?php

namespace App\Services;

use App\Models\ComplaintStat;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;

class InvoiceService
{
    /**
     * Allocate the next gap-free invoice number for the financial year of $date,
     * e.g. AR/2026-27/000001. Must be called inside a DB transaction.
     */
    public function nextNumber(DateTimeInterface $date): string
    {
        $fy = ComplaintStat::financialYearOf($date);

        DB::table('invoice_counters')->insertOrIgnore([
            'financial_year' => $fy, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $row = DB::table('invoice_counters')->where('financial_year', $fy)->lockForUpdate()->first();
        $next = $row->last_number + 1;
        DB::table('invoice_counters')->where('id', $row->id)->update(['last_number' => $next, 'updated_at' => now()]);

        return sprintf('%s/%s/%06d', config('ra.invoice_prefix'), $fy, $next);
    }

    public function render(Payment $payment): string
    {
        if (! $payment->isVerified() || ! $payment->invoice_no) {
            throw new LogicException('Invoices exist only for verified payments.');
        }

        $payment->loadMissing(['user', 'plan', 'subscription']);

        return Pdf::loadView('pdf.invoice', [
            'payment' => $payment,
            'gstin' => ra_setting('gstin'),
        ])->setPaper('a4')->output();
    }

    /** Generate and store the PDF on the private disk; returns its path. */
    public function store(Payment $payment): string
    {
        $path = 'invoices/'.str_replace('/', '-', $payment->invoice_no).'.pdf';
        Storage::disk('local')->put($path, $this->render($payment));

        $payment->forceFill(['invoice_path' => $path])->saveQuietly();

        return $path;
    }

    /** Path of the stored PDF, generating it if missing. */
    public function pathFor(Payment $payment): string
    {
        if ($payment->invoice_path && Storage::disk('local')->exists($payment->invoice_path)) {
            return $payment->invoice_path;
        }

        return $this->store($payment);
    }
}
