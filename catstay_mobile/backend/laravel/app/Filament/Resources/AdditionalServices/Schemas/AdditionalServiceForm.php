<?php

namespace App\Filament\Resources\AdditionalServices\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AdditionalServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Layanan')
                    ->required()
                    ->maxLength(100),

                TextInput::make('price')
                    ->label('Harga Layanan')
                    ->prefix('Rp')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(100000000)
                    ->required(),

                Textarea::make('description')
                    ->label('Deskripsi Layanan')
                    ->maxLength(2000)
                    ->rows(4)
                    ->columnSpanFull(),

                Toggle::make('is_active')
                    ->label('Layanan Aktif')
                    ->default(true)
                    ->helperText(
                        'Layanan aktif dapat dipilih saat pemesanan.'
                    ),
            ]);
    }
}
