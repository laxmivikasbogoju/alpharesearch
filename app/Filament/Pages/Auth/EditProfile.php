<?php

namespace App\Filament\Pages\Auth;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Auth\EditProfile as BaseEditProfile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Admin profile, plus "Log out other devices" (AuthenticateSession invalidates the other admin sessions). */
class EditProfile extends BaseEditProfile
{
    protected function getHeaderActions(): array
    {
        return [
            Action::make('logoutOtherDevices')
                ->label('Log out other devices')
                ->icon('heroicon-o-arrow-right-start-on-rectangle')
                ->color('gray')
                ->modalDescription('Signs this account out everywhere except this browser.')
                ->form([
                    TextInput::make('password')->label('Your password')->password()->required(),
                ])
                ->action(function (array $data) {
                    $user = Filament::auth()->user();

                    if (! Hash::check($data['password'], $user->getAuthPassword())) {
                        throw ValidationException::withMessages(['mountedActionsData.0.password' => __('auth.password')]);
                    }

                    Filament::auth()->logoutOtherDevices($data['password']);
                    // Keep this session valid with the re-hashed password.
                    session()->put('password_hash_'.Filament::getAuthGuard(), Filament::auth()->user()->getAuthPassword());

                    activity('auth')->causedBy($user)->performedOn($user)->log('Logged out other devices');

                    Notification::make()->title('Other devices logged out')->success()->send();
                }),
        ];
    }
}
