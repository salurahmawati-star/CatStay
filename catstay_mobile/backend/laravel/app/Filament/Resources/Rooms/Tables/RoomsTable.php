<?php

namespace App\Filament\Resources\Rooms\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class RoomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Kamar')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('price_per_day')
                    ->label('Harga per Hari')
                    ->formatStateUsing(
                        fn ($state): string =>
                            'Rp ' . number_format(
                                $state, 0, ',', '.'
                            )
                    )
                    ->sortable(),

                TextColumn::make('capacity')
                    ->label('Kapasitas')
                    ->suffix(' Kucing')
                    ->sortable(),

                TextColumn::make('facilities')
                    ->label('Fasilitas')
                    ->badge()
                    ->separator(','),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                TextColumn::make('updated_at')
                    ->label('Terakhir Diperbarui')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Kamar')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Edit'),
            ])
            ->toolbarActions([])
            ->defaultSort('id', 'asc');
    }
}
