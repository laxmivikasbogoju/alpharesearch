<?php

namespace App\Filament\Resources\PaymentResource\Pages;

use App\Enums\PaymentStatus;
use App\Filament\Resources\PaymentResource;
use App\Models\Payment;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('Pending')->badge(Payment::pending()->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PaymentStatus::Pending)),
            'all' => Tab::make('All'),
            'verified' => Tab::make('Verified')->modifyQueryUsing(fn (Builder $query) => $query->where('status', PaymentStatus::Verified)),
            'rejected' => Tab::make('Rejected')->modifyQueryUsing(fn (Builder $query) => $query->where('status', PaymentStatus::Rejected)),
        ];
    }
}
