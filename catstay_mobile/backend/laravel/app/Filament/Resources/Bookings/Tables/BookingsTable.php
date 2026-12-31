<?php

namespace App\Filament\Resources\Bookings\Tables;

use App\Filament\Resources\Bookings\BookingResource;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking_code')
                    ->label('Kode Pemesanan')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('user.name')
                    ->label('Pelanggan')
                    ->searchable(),

                TextColumn::make('cat.name')
                    ->label('Nama Kucing')
                    ->searchable(),

                TextColumn::make('room.name')
                    ->label('Kamar')
                    ->searchable(),

                TextColumn::make('check_in')
                    ->label('Check-in')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('check_out')
                    ->label('Check-out')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('duration')
                    ->label('Durasi')
                    ->suffix(' Hari')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('total_price')
                    ->label('Total Biaya')
                    ->formatStateUsing(
                        fn ($state): string =>
                            BookingResource::rupiah($state)
                    )
                    ->sortable(),

                TextColumn::make('payment.status')
                    ->label('Pembayaran')
                    ->badge()
                    ->formatStateUsing(
                        fn ($state): string =>
                            BookingResource::paymentLabel($state)
                    )
                    ->color(
                        fn ($state): string =>
                            BookingResource::paymentColor($state)
                    )
                    ->placeholder('Belum Bayar'),

                TextColumn::make('status')
                    ->label('Status Pemesanan')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string =>
                            BookingResource::statusOptions()[$state]
                            ?? $state
                    )
                    ->color(
                        fn (string $state): string =>
                            BookingResource::statusColor($state)
                    ),

                TextColumn::make('created_at')
                    ->label('Tanggal Pemesanan')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Pemesanan')
                    ->options(
                        BookingResource::statusOptions()
                    ),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Detail'),
            ])
            ->toolbarActions([])
            ->defaultSort('id', 'desc');
    }
}
