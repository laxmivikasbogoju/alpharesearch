<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\RecommendationFile;
use App\Services\InvoiceService;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Private-file access for admins. Routes are registered inside the Filament panel's authenticated
 * route group, so the admin guard + 2FA middleware apply; we re-check the role here as well.
 */
class AdminFileController extends Controller
{
    private const HEADERS = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

    public function paymentProof(Payment $payment): StreamedResponse
    {
        $this->ensureAdmin();
        abort_unless($payment->screenshot_path && Storage::disk('local')->exists($payment->screenshot_path), 404);

        return Storage::disk('local')->response($payment->screenshot_path, null, self::HEADERS + [
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'",
        ]);
    }

    public function invoice(Payment $payment, InvoiceService $invoices): StreamedResponse
    {
        $this->ensureAdmin();
        abort_unless($payment->isVerified(), 404);

        return Storage::disk('local')->download($invoices->pathFor($payment), 'Invoice-'.str_replace('/', '-', $payment->invoice_no).'.pdf', self::HEADERS);
    }

    public function researchFile(RecommendationFile $file): StreamedResponse
    {
        $this->ensureAdmin();
        abort_unless(Storage::disk($file->disk)->exists($file->path), 404);

        return Storage::disk($file->disk)->download($file->path, $file->original_name, self::HEADERS);
    }

    private function ensureAdmin(): void
    {
        abort_unless(Filament::auth()->user()?->isAdmin(), 403);
    }
}
