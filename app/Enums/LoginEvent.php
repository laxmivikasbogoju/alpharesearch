<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LoginEvent: string implements HasColor, HasLabel
{
    case Success = 'success';
    case Failed = 'failed';
    case Locked = 'locked';
    case Logout = 'logout';

    public function getLabel(): string
    {
        return match ($this) {
            self::Success => 'Success',
            self::Failed => 'Failed',
            self::Locked => 'Locked out',
            self::Logout => 'Logout',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Success => 'success',
            self::Failed => 'warning',
            self::Locked => 'danger',
            self::Logout => 'gray',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->getLabel()])->all();
    }
}
