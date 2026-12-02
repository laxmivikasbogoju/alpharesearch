<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RecommendationAction: string implements HasColor, HasLabel
{
    case Buy = 'buy';
    case Sell = 'sell';
    case Hold = 'hold';
    case Exit = 'exit';

    public function getLabel(): string
    {
        return match ($this) {
            self::Buy => 'BUY',
            self::Sell => 'SELL',
            self::Hold => 'HOLD',
            self::Exit => 'EXIT',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Buy => 'success',
            self::Sell => 'danger',
            self::Hold => 'info',
            self::Exit => 'warning',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->getLabel()])->all();
    }
}
