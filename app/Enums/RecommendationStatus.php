<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RecommendationStatus: string implements HasColor, HasLabel
{
    case Open = 'open';
    case TargetHit = 'target_hit';
    case SlHit = 'sl_hit';
    case Exited = 'exited';
    case Closed = 'closed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::TargetHit => 'Target hit',
            self::SlHit => 'SL hit',
            self::Exited => 'Exited',
            self::Closed => 'Closed',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'info',
            self::TargetHit => 'success',
            self::SlHit => 'danger',
            self::Exited => 'warning',
            self::Closed => 'gray',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->getLabel()])->all();
    }
}
