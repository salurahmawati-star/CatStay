<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Lengkap')
                    ->required()
                    ->maxLength(255)
                    ->disabledOn('edit'),

                TextInput::make('email')
                    ->label('Alamat Email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->disabledOn('edit'),

                TextInput::make('phone')
                    ->label('Nomor Telepon')
                    ->tel()
                    ->required()
                    ->regex('/^\+?[0-9]{10,15}$/')
                    ->disabledOn('edit'),

                Textarea::make('address')
                    ->label('Alamat')
                    ->visibleOn('edit')
                    ->disabled()
                    ->columnSpanFull(),

                Select::make('role')
                    ->label('Role Pengguna')
                    ->options([
                        'customer' => 'Pelanggan',
                        'staff' => 'Petugas',
                    ])
                    ->required()
                    ->visibleOn('edit')
                    ->helperText(
                        'Perubahan role akan mencabut token API pengguna.'
                    ),

                TextInput::make('password')
                    ->label('Kata Sandi')
                    ->password()
                    ->revealable()
                    ->required()
                    ->minLength(12)
                    ->maxLength(72)
                    ->visibleOn('create')
                    ->dehydrated(
                        fn (string $operation): bool =>
                            $operation === 'create'
                    )
                    ->helperText('Minimal 12 karakter.'),

                TextInput::make('password_confirmation')
                    ->label('Konfirmasi Kata Sandi')
                    ->password()
                    ->revealable()
                    ->required()
                    ->same('password')
                    ->visibleOn('create')
                    ->dehydrated(
                        fn (string $operation): bool =>
                            $operation === 'create'
                    ),
            ]);
    }
}
