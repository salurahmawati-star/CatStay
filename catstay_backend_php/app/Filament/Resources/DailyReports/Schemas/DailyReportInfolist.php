<?php

namespace App\Filament\Resources\DailyReports\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;

class DailyReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Penitipan')
                    ->schema([
                        TextEntry::make('booking.booking_code')
                            ->label('Kode Pemesanan')
                            ->copyable(),

                        TextEntry::make('booking.cat.name')
                            ->label('Nama Kucing'),

                        TextEntry::make('booking.user.name')
                            ->label('Nama Pemilik'),

                        TextEntry::make('booking.room.name')
                            ->label('Jenis Kamar'),

                        TextEntry::make('report_date')
                            ->label('Tanggal Laporan')
                            ->date('d/m/Y'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Kondisi Harian Kucing')
                    ->schema([
                        TextEntry::make('health')
                            ->label('Kesehatan'),

                        TextEntry::make('food')
                            ->label('Makanan'),

                        TextEntry::make('drink')
                            ->label('Minuman'),

                        TextEntry::make('activity')
                            ->label('Aktivitas'),

                        TextEntry::make('cleanliness')
                            ->label('Kebersihan'),

                        TextEntry::make('notes')
                            ->label('Catatan Petugas')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Dokumentasi Foto')
                    ->schema([
                        ImageEntry::make('report_image')
                            ->label('Foto Kondisi Kucing')
                            ->state(
                                fn ($record): ?string =>
                                    $record->photo
                                    && Storage::disk('local')
                                        ->exists($record->photo)
                                        ? route(
                                            'catstay.admin.report-photo',
                                            [
                                                'bookingId' =>
                                                    $record->booking_id,
                                                'reportId' =>
                                                    $record->id,
                                            ]
                                        )
                                        : null
                            )
                            ->imageHeight(300)
                            ->columnSpanFull(),

                        TextEntry::make('photo_status')
                            ->label('Status Dokumentasi')
                            ->state(
                                fn ($record): string =>
                                    $record->photo
                                    && Storage::disk('local')
                                        ->exists($record->photo)
                                        ? 'Foto tersedia'
                                        : 'Belum ada foto'
                            )
                            ->badge()
                            ->color(
                                fn ($state): string =>
                                    $state === 'Foto tersedia'
                                        ? 'success'
                                        : 'warning'
                            ),
                    ])
                    ->columnSpanFull(),

                Section::make('Informasi Pencatatan')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Dibuat Pada')
                            ->dateTime('d/m/Y H:i'),

                        TextEntry::make('updated_at')
                            ->label('Terakhir Diperbarui')
                            ->dateTime('d/m/Y H:i'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
