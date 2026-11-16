<?php

namespace App\Filament\Auth\Pages;

use App\Models\User;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Auth\Authenticatable;

class LoginWithNikOrEmail extends BaseLogin
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('email')
                    ->label('NIK atau Email')
                    ->placeholder('Masukkan NIK atau email')
                    ->required()
                    ->autocomplete()
                    ->autofocus(),

                $this->getPasswordFormComponent()
                    ->minLength(8),

                $this->getRememberFormComponent(),
            ]);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        $identifier = trim($data['email']);

        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'nik';

        return [
            $field => $identifier,
            'password' => $data['password'],
        ];
    }

    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        if ($user instanceof User && ! $user->status_akun) {
            Notification::make()
                ->title('Akun tidak aktif')
                ->body('Akun anda belum aktif, silahkan hubungi admin')
                ->danger()
                ->send();

            return false;
        }

        return parent::isUserAllowedToAccessPanel($user);
    }
}
