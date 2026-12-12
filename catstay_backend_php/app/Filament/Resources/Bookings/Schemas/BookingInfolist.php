<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Filament\Resources\Bookings\BookingResource;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pemesanan')
                    ->schema([
                        TextEntry::make('booking_code')
                            ->label('Kode Pemesanan')
                            ->copyable(),

                        TextEntry::make('status')
                            ->label('Status')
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

                        TextEntry::make('created_at')
                            ->label('Tanggal Pemesanan')
                            ->dateTime('d/m/Y H:i'),

                        TextEntry::make('notes')
                            ->label('Catatan Pelanggan')
                            ->placeholder('-'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Informasi Pelanggan')
                    ->schema([
                        TextEntry::make('user.name')
                            ->label('Nama Pelanggan'),

                        TextEntry::make('user.email')
                            ->label('Email'),

                        TextEntry::make('user.phone')
                            ->label('Nomor Telepon')
                            ->placeholder('-'),

                        TextEntry::make('user.address')
                            ->label('Alamat')
                            ->placeholder('-'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Informasi Kucing')
                    ->schema([
                        TextEntry::make('cat.name')
                            ->label('Nama Kucing'),

                        TextEntry::make('cat.breed')
                            ->label('Ras Kucing'),

                        TextEntry::make('cat.age')
                            ->label('Usia'),

                        TextEntry::make('cat.gender')
                            ->label('Jenis Kelamin'),

                        TextEntry::make('cat.notes')
                            ->label('Catatan Kucing')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Jadwal Penitipan')
                    ->schema([
                        TextEntry::make('room.name')
                            ->label('Jenis Kamar'),

                        TextEntry::make('duration')
                            ->label('Durasi Penitipan')
                            ->suffix(' Hari'),

                        TextEntry::make('check_in')
                            ->label('Tanggal Check-in')
                            ->date('d/m/Y'),

                        TextEntry::make('check_out')
                            ->label('Tanggal Check-out')
                            ->date('d/m/Y'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Rincian Biaya')
                    ->schema([
                        TextEntry::make('room_price')
                            ->label('Harga Kamar per Hari')
                            ->formatStateUsing(
                                fn ($state): string =>
                                    BookingResource::rupiah($state)
                            ),

                        TextEntry::make('room_total')
                            ->label('Subtotal Kamar')
                            ->formatStateUsing(
                                fn ($state): string =>
                                    BookingResource::rupiah($state)
                            ),

                        TextEntry::make('additionalServices.name')
                            ->label('Layanan Tambahan')
                            ->badge()
                            ->placeholder('Tidak ada'),

                        TextEntry::make('additional_total')
                            ->label('Subtotal Layanan')
                            ->formatStateUsing(
                                fn ($state): string =>
                                    BookingResource::rupiah($state)
                            ),

                        TextEntry::make('total_price')
                            ->label('Total Pembayaran')
                            ->formatStateUsing(
                                fn ($state): string =>
                                    BookingResource::rupiah($state)
                            )
                            ->weight('bold')
                            ->color('primary'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Informasi Pembayaran')
                    ->schema([
                        TextEntry::make('payment.payment_method')
                            ->label('Metode Pembayaran')
                            ->formatStateUsing(
                                fn ($state): string =>
                                    match ($state) {
                                        'bank_transfer' => 'Transfer Bank',
                                        'e_wallet' => 'E-Wallet',
                                        'cash' => 'Tunai',
                                        default => '-',
                                    }
                            )
                            ->placeholder('Belum tersedia'),

                        TextEntry::make('payment.status')
                            ->label('Status Pembayaran')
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

                        TextEntry::make('payment.amount')
                            ->label('Nominal Pembayaran')
                            ->formatStateUsing(
                                fn ($state): string =>
                                    BookingResource::rupiah($state)
                            )
                            ->placeholder('-'),

                        TextEntry::make('payment.verified_at')
                            ->label('Waktu Verifikasi')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('-'),

                        TextEntry::make('payment.notes')
                            ->label('Catatan Pembayaran')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
