<?php

namespace Database\Seeders;

use App\Enums\ComplaintStatus;
use App\Enums\KraStatus;
use App\Enums\LoginEvent;
use App\Enums\PaymentStatus;
use App\Enums\RecommendationAction;
use App\Enums\RecommendationStatus;
use App\Enums\RiskCategory;
use App\Enums\SubscriptionStatus;
use App\Models\CmsPage;
use App\Models\Complaint;
use App\Models\ComplaintStat;
use App\Models\Consent;
use App\Models\Lead;
use App\Models\LoginLog;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Recommendation;
use App\Models\RecommendationUpdate;
use App\Models\RiskProfile;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data for local development only (never runs in production).
 * All demo client passwords are "password".
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (User::clients()->where('email', 'like', '%@demo.test')->exists()) {
            $this->command?->warn('Demo data already present — skipping.');

            return;
        }

        $admin = User::admins()->firstOrFail();
        $swing = Plan::where('slug', 'equity-swing-quarterly')->firstOrFail();
        $longTerm = Plan::where('slug', 'long-term-equity-annual')->firstOrFail();
        $fno = Plan::where('slug', 'derivatives-monthly')->firstOrFail();

        // --- 5 demo clients in different lifecycle states ---------------------------------
        $active1 = $this->client('Aarav Sharma', 'aarav@demo.test', RiskCategory::Moderate);
        $active2 = $this->client('Priya Nair', 'priya@demo.test', RiskCategory::Aggressive);
        $expired = $this->client('Rohan Mehta', 'rohan@demo.test', RiskCategory::Conservative);
        $kycPending = User::factory()->create([
            'name' => 'Sneha Iyer', 'email' => 'sneha@demo.test',
            'pan' => 'ABCPI1234K', 'dob' => '1990-04-12', 'address' => '12 Lake Road, Pune',
            'profile_completed_at' => now()->subDays(2), 'kra_status' => KraStatus::Pending,
        ]);
        User::factory()->create(['name' => 'Vikram Rao', 'email' => 'vikram@demo.test']); // just registered

        // --- payments & subscriptions -------------------------------------------------------
        $this->verifiedPaymentWithSubscription($active1, $swing, $admin, now()->subDays(20));
        $this->verifiedPaymentWithSubscription($active2, $swing, $admin, now()->subDays(40));
        $this->verifiedPaymentWithSubscription($active2, $fno, $admin, now()->subDays(10));
        $this->verifiedPaymentWithSubscription($expired, $swing, $admin, now()->subDays(120), SubscriptionStatus::Expired);

        Payment::factory()->for($active1)->for($longTerm)->create([
            'reference_id' => 'CEFDEMO0000P1', 'paid_on' => now()->subDay(), 'status' => PaymentStatus::Pending,
            'client_remarks' => 'Paid via CeFCoM, awaiting verification.',
        ]);
        Payment::factory()->for($expired)->for($swing)->create([
            'reference_id' => 'CEFDEMO0000R1', 'paid_on' => now()->subDays(5), 'status' => PaymentStatus::Rejected,
            'rejection_reason' => 'Reference ID not found in CeFCoM statement. Please re-check and resubmit.',
            'verified_by' => $admin->id, 'verified_at' => now()->subDays(4),
        ]);

        // --- 10 recommendations (mix of statuses) ------------------------------------------
        $calls = [
            ['RELIANCE', RecommendationAction::Buy, 2850, RecommendationStatus::Open, $swing, 2],
            ['TCS', RecommendationAction::Buy, 4100, RecommendationStatus::TargetHit, $swing, 18],
            ['HDFCBANK', RecommendationAction::Buy, 1650, RecommendationStatus::SlHit, $swing, 25],
            ['INFY', RecommendationAction::Hold, 1820, RecommendationStatus::Open, $swing, 6],
            ['LT', RecommendationAction::Buy, 3550, RecommendationStatus::Exited, $swing, 33],
            ['TITAN', RecommendationAction::Buy, 3400, RecommendationStatus::Open, $longTerm, 9],
            ['ASIANPAINT', RecommendationAction::Exit, 2900, RecommendationStatus::Closed, $longTerm, 60],
            ['SUNPHARMA', RecommendationAction::Buy, 1750, RecommendationStatus::Open, null, 1], // segment-wide (equity_cash)
            ['NIFTY 24500 CE', RecommendationAction::Buy, 180, RecommendationStatus::Open, $fno, 1],
            ['BANKNIFTY 52000 PE', RecommendationAction::Sell, 240, RecommendationStatus::TargetHit, $fno, 4],
        ];

        foreach ($calls as [$symbol, $action, $entry, $status, $plan, $daysAgo]) {
            $isFno = $plan?->segment === 'fno';
            $rec = Recommendation::factory()->published(now()->subDays($daysAgo))->create([
                'plan_id' => $plan?->id,
                'segment' => $plan->segment ?? 'equity_cash',
                'instrument' => $symbol,
                'exchange' => 'NSE',
                'action' => $action,
                'entry_low' => $entry,
                'entry_high' => round($entry * 1.01, 2),
                'target1' => round($entry * ($action === RecommendationAction::Sell ? 0.9 : 1.08), 2),
                'target2' => round($entry * ($action === RecommendationAction::Sell ? 0.8 : 1.15), 2),
                'stop_loss' => round($entry * ($action === RecommendationAction::Sell ? 1.06 : 0.95), 2),
                'horizon' => $isFno ? 'Intraday to 3 days' : ($plan?->is($longTerm) ? '12-24 months' : '2-6 weeks'),
                'status' => RecommendationStatus::Open,
                'created_by' => $admin->id,
            ]);

            RecommendationUpdate::create([
                'recommendation_id' => $rec->id, 'type' => 'update', 'created_by' => $admin->id,
                'note' => 'Price trading within the entry range. Maintain stop-loss.',
            ]);

            if ($status !== RecommendationStatus::Open) {
                $rec->status = $status;
                $rec->save();
                RecommendationUpdate::create([
                    'recommendation_id' => $rec->id, 'type' => 'status_change', 'status' => $status,
                    'created_by' => $admin->id, 'note' => match ($status) {
                        RecommendationStatus::TargetHit => 'Target 1 achieved. Book profits as per plan.',
                        RecommendationStatus::SlHit => 'Stop-loss triggered. Call closed.',
                        RecommendationStatus::Exited => 'Exit advised early due to change in the technical set-up.',
                        default => 'Call closed.',
                    },
                ]);
            }
        }

        // A sample research note PDF on the first call (stored on the private disk).
        $first = Recommendation::where('instrument', 'RELIANCE')->first();
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML('<h1>Demo research note: RELIANCE</h1><p>Sample document for local testing only. Not a recommendation.</p>')->output();
        $path = 'research/'.$first->id.'/demo-research-note.pdf';
        \Illuminate\Support\Facades\Storage::disk('local')->put($path, $pdf);
        \App\Models\RecommendationFile::create([
            'recommendation_id' => $first->id, 'disk' => 'local', 'path' => $path,
            'original_name' => 'RELIANCE-research-note.pdf', 'mime' => 'application/pdf',
            'size' => strlen($pdf), 'uploaded_by' => $admin->id,
        ]);

        // One unpublished draft so the admin "Publish" flow can be tried.
        Recommendation::factory()->create([
            'plan_id' => $swing->id, 'segment' => 'equity_cash', 'instrument' => 'MARUTI',
            'status' => RecommendationStatus::Open, 'created_by' => $admin->id,
        ]);

        // --- complaints + monthly stats (last 6 months) ------------------------------------
        $c = Complaint::factory()->create([
            'user_id' => $active1->id, 'name' => $active1->name, 'email' => $active1->email,
            'subject' => 'Invoice not received', 'category' => 'service',
            'received_at' => now()->subDays(40), 'status' => ComplaintStatus::Resolved,
            'resolved_at' => now()->subDays(37), 'resolution' => 'Invoice re-sent to registered email.',
        ]);
        $c->updates()->create(['status' => ComplaintStatus::Resolved, 'note' => 'Invoice re-sent.', 'created_by' => $admin->id]);
        Complaint::factory()->create([
            'user_id' => $active2->id, 'name' => $active2->name, 'email' => $active2->email,
            'subject' => 'Dashboard not showing F&O calls', 'category' => 'service',
        ]);

        for ($i = 6; $i >= 1; $i--) {
            $month = now()->startOfMonth()->subMonthsNoOverflow($i);
            ComplaintStat::updateOrCreate(['month' => $month->toDateString()], [
                'pending_at_start' => 0, 'received' => $i === 2 ? 1 : 0, 'resolved' => $i === 2 ? 1 : 0,
                'pending_at_end' => 0, 'pending_over_3_months' => 0,
                'avg_resolution_days' => $i === 2 ? 3 : null,
                'received_by_source' => ['direct' => $i === 2 ? 1 : 0, 'scores' => 0, 'odr' => 0, 'other' => 0],
            ]);
        }

        // --- leads & login logs -------------------------------------------------------------
        Lead::create(['name' => 'Karan Gupta', 'phone' => '9876500001', 'email' => 'karan@example.com', 'plan_id' => $swing->id, 'message' => 'Please call after 6 pm.', 'consent' => true, 'ip' => '127.0.0.1']);
        Lead::create(['name' => 'Meera Joshi', 'phone' => '9876500002', 'plan_id' => $longTerm->id, 'consent' => true, 'ip' => '127.0.0.1']);

        foreach ([$active1, $active2, $expired] as $u) {
            LoginLog::create(['user_id' => $u->id, 'email_attempted' => $u->email, 'event' => LoginEvent::Success, 'ip' => '127.0.0.1', 'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0', 'browser' => 'Chrome 131', 'os' => 'Windows 10', 'device' => 'desktop']);
        }
        LoginLog::create(['email_attempted' => 'unknown@example.com', 'event' => LoginEvent::Failed, 'ip' => '127.0.0.1', 'browser' => 'Firefox 133', 'os' => 'Linux', 'device' => 'desktop']);
    }

    private function client(string $name, string $email, RiskCategory $risk): User
    {
        $user = User::factory()->onboarded()->create(['name' => $name, 'email' => $email, 'risk_category' => $risk]);

        RiskProfile::create([
            'user_id' => $user->id, 'score' => match ($risk) { RiskCategory::Conservative => 12, RiskCategory::Moderate => 22, RiskCategory::Aggressive => 32 },
            'category' => $risk, 'answers' => ['demo' => true],
        ]);

        foreach (array_keys(Consent::REQUIRED_DOCUMENTS) as $doc) {
            Consent::create([
                'user_id' => $user->id, 'document' => $doc,
                'version' => 'v'.(CmsPage::findBySlug($doc)?->version ?? 1),
                'ip' => '127.0.0.1', 'accepted_at' => now()->subDays(30),
            ]);
        }

        return $user;
    }

    private function verifiedPaymentWithSubscription(User $user, Plan $plan, User $admin, \Carbon\CarbonInterface $verifiedAt, SubscriptionStatus $status = SubscriptionStatus::Active): void
    {
        static $seq = 0;
        $seq++;

        $payment = Payment::factory()->for($user)->for($plan)->create([
            'reference_id' => 'CEFDEMO'.str_pad((string) $seq, 6, '0', STR_PAD_LEFT),
            'paid_on' => $verifiedAt->copy()->subDay()->toDateString(),
            'status' => PaymentStatus::Verified,
            'verified_by' => $admin->id,
            'verified_at' => $verifiedAt,
            'invoice_no' => config('ra.invoice_prefix').'/DEMO/'.str_pad((string) $seq, 6, '0', STR_PAD_LEFT),
        ]);

        Subscription::create([
            'user_id' => $user->id, 'plan_id' => $plan->id, 'payment_id' => $payment->id,
            'starts_at' => $verifiedAt, 'ends_at' => $verifiedAt->copy()->addDays($plan->duration_days),
            'status' => $status,
        ]);
    }
}
