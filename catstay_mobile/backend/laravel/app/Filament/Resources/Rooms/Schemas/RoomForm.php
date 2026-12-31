<?php

namespace App\Filament\Resources\Rooms\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class RoomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Kamar')
                    ->required()
                    ->maxLength(100),

                TextInput::make('price_per_day')
                    ->label('Harga per Hari')
                    ->prefix('Rp')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(100000000)
                    ->required(),

                TextInput::make('capacity')
                    ->label('Kapasitas')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(1000)
                    ->suffix('Kucing')
                    ->required(),

                Toggle::make('is_active')
                    ->label('Kamar Aktif')
                    ->default(true)
                    ->helperText(
                        'Nonaktifkan jika kamar tidak tersedia untuk pemesanan.'
                    ),

                Textarea::make('description')
                    ->label('Deskripsi Kamar')
                    ->required()
                    ->maxLength(2000)
                    ->rows(4)
                    ->columnSpanFull(),

                TagsInput::make('facilities')
                    ->label('Fasilitas Kamar')
                    ->placeholder('Tambahkan fasilitas')
                    ->helperText(
                        'Ketik nama fasilitas, kemudian tekan Enter.'
                    )
                    ->columnSpanFull(),
            ]);
    }
}
