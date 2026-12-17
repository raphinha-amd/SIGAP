<?php

namespace App\Filament\Masyarakat\Pages\Auth;

use App\Models\User;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class Register extends BaseRegister
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent(),
                TextInput::make('nik')
                    ->label('NIK')
                    ->required()
                    ->numeric()
                    ->maxLength(16)
                    ->unique(table: User::class, column: 'nik'),
                TextInput::make('no_telp')
                    ->label('Nomor telepon')
                    ->tel()
                    ->required()
                    ->maxLength(20)
                    ->unique(table: User::class, column: 'no_telp'),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    protected function mutateFormDataBeforeRegister(array $data): array
    {
        $data['role'] = 'masyarakat';
        $data['status_akun'] = true;

        return $data;
    }
}
