<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),

            'pending' => Tab::make('Menunggu')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->where('status', 'pending')
                ),

            'confirmed' => Tab::make('Dikonfirmasi')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->where('status', 'confirmed')
                ),

            'checked_in' => Tab::make('Dititipkan')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->where('status', 'checked_in')
                ),

            'completed' => Tab::make('Selesai')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->where('status', 'completed')
                ),

            'cancelled' => Tab::make('Dibatalkan')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->where('status', 'cancelled')
                ),
        ];
    }
}
