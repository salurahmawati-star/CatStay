<?php

namespace App\Filament\Resources\DailyReports\Schemas;

use App\Models\Booking;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DailyReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Penitipan')
                    ->schema([
                        Select::make('booking_id')
                            ->label('Pemesanan Kucing')
                            ->options(
                                fn (): array =>
                                    Booking::with('cat')
                                        ->where(
                                            'status',
                                            'checked_in'
                                        )
                                        ->latest('id')
                                        ->get()
                                        ->mapWithKeys(
                                            fn (Booking $booking) => [
                                                $booking->id =>
                                                    $booking->booking_code
                                                    . ' - '
                                                    . $booking->cat->name,
                                            ]
                                        )
                                        ->all()
                            )
                            ->searchable()
                            ->required()
                            ->disabledOn('edit')
                            ->helperText(
                                'Hanya pemesanan yang sedang dititipkan.'
                            ),

                        DatePicker::make('report_date')
                            ->label('Tanggal Laporan')
                            ->default(today())
                            ->format('Y-m-d')
                            ->displayFormat('d/m/Y')
                            ->native(false)
                            ->maxDate(today())
                            ->required(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Kondisi Harian Kucing')
                    ->description(
                        'Isi berdasarkan hasil pemantauan petugas.'
                    )
                    ->schema([
                        TextInput::make('health')
                            ->label('Kondisi Kesehatan')
                            ->placeholder(
                                'Contoh: Sehat dan tidak ada keluhan'
                            )
                            ->required()
                            ->maxLength(255),

                        TextInput::make('food')
                            ->label('Kondisi Makanan')
                            ->placeholder(
                                'Contoh: Makan dengan lahap'
                            )
                            ->required()
                            ->maxLength(255),

                        TextInput::make('drink')
                            ->label('Kondisi Minuman')
                            ->placeholder(
                                'Contoh: Minum dengan cukup'
                            )
                            ->required()
                            ->maxLength(255),

                        TextInput::make('activity')
                            ->label('Aktivitas Kucing')
                            ->placeholder(
                                'Contoh: Aktif bermain'
                            )
                            ->required()
                            ->maxLength(255),

                        TextInput::make('cleanliness')
                            ->label('Kondisi Kebersihan')
                            ->placeholder(
                                'Contoh: Tubuh dan kandang bersih'
                            )
                            ->required()
                            ->maxLength(255),

                        Textarea::make('notes')
                            ->label('Catatan Tambahan')
                            ->placeholder(
                                'Informasi tambahan untuk pemilik kucing'
                            )
                            ->maxLength(1000)
                            ->rows(4)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
