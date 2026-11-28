<?php

namespace App\Filament\Widgets;

use App\Enums\KraStatus;
use App\Filament\Resources\ClientResource;
use App\Filament\Resources\ComplaintResource;
use App\Filament\Resources\PaymentResource;
use App\Models\Complaint;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    // No auto-refresh: polling would keep idle admin sessions alive (see LogoutIdleSessions).
    protected static ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $monthStart = now()->startOfMonth();

        $activeSubscribers = Subscription::currentlyActive()->distinct('user_id')->count('user_id');
        $pendingPayments = Payment::pending()->count();
        $monthRevenue = (float) Payment::verified()->where('verified_at', '>=', $monthStart)->sum('total');
        $newClients = User::clients()->where('created_at', '>=', $monthStart)->count();
        $openComplaints = Complaint::open()->count();
        $kycPending = User::clients()->where('kra_status', KraStatus::Pending)->whereNotNull('pan_hash')->count();

        return [
            Stat::make('Active subscribers', $activeSubscribers)->icon('heroicon-o-user-group'),
            Stat::make('Pending payments', $pendingPayments)->icon('heroicon-o-clock')
                ->color($pendingPayments ? 'warning' : 'success')
                ->url(PaymentResource::getUrl('index')),
            Stat::make('Payments verified this month', inr($monthRevenue, 0))->icon('heroicon-o-banknotes')
                ->description(now()->format('F Y')),
            Stat::make('New registrations this month', $newClients)->icon('heroicon-o-user-plus')
                ->url(ClientResource::getUrl('index')),
            Stat::make('Open complaints', $openComplaints)->icon('heroicon-o-exclamation-triangle')
                ->color($openComplaints ? 'danger' : 'success')
                ->url(ComplaintResource::getUrl('index')),
            Stat::make('KYC awaiting review', $kycPending)->icon('heroicon-o-identification')
                ->color($kycPending ? 'warning' : 'success'),
        ];
    }
}
