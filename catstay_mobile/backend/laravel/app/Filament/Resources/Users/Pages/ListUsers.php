<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Petugas'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua Pengguna'),

            'customer' => Tab::make('Pelanggan')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->where('role', 'customer')
                ),

            'staff' => Tab::make('Petugas')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder =>
                        $query->where('role', 'staff')
                ),
        ];
    }
}
