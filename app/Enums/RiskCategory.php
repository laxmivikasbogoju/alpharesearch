<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RiskCategory: string implements HasColor, HasLabel
{
    case Conservative = 'conservative';
    case Moderate = 'moderate';
    case Aggressive = 'aggressive';

    public function getLabel(): string
    {
        return match ($this) {
            self::Conservative => 'Conservative',
            self::Moderate => 'Moderate',
            self::Aggressive => 'Aggressive',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Conservative => 'info',
            self::Moderate => 'warning',
            self::Aggressive => 'danger',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->getLabel()])->all();
    }
}
