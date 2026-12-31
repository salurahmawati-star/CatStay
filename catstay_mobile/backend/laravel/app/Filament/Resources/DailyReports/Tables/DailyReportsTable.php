<?php

namespace App\Filament\Resources\DailyReports\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DailyReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking.booking_code')
                    ->label('Kode Pemesanan')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('booking.cat.name')
                    ->label('Nama Kucing')
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('booking.user.name')
                    ->label('Pemilik')
                    ->searchable(),

                TextColumn::make('report_date')
                    ->label('Tanggal Laporan')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('health')
                    ->label('Kesehatan')
                    ->limit(40)
                    ->searchable(),

                TextColumn::make('food')
                    ->label('Makanan')
                    ->limit(40),

                TextColumn::make('activity')
                    ->label('Aktivitas')
                    ->limit(40),

                TextColumn::make('drink')
                    ->label('Minuman')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('cleanliness')
                    ->label('Kebersihan')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                IconColumn::make('has_photo')
                    ->label('Foto')
                    ->state(
                        fn ($record): bool =>
                            !empty($record->photo)
                    )
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Detail'),

                EditAction::make()
                    ->label('Edit'),
            ])
            ->toolbarActions([])
            ->defaultSort('report_date', 'desc');
    }
}
