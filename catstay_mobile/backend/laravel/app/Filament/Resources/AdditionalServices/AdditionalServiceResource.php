<?php

namespace App\Filament\Resources\AdditionalServices;

use App\Filament\Resources\AdditionalServices\Pages\CreateAdditionalService;
use App\Filament\Resources\AdditionalServices\Pages\EditAdditionalService;
use App\Filament\Resources\AdditionalServices\Pages\ListAdditionalServices;
use App\Filament\Resources\AdditionalServices\Schemas\AdditionalServiceForm;
use App\Filament\Resources\AdditionalServices\Tables\AdditionalServicesTable;
use App\Models\AdditionalService;
use App\Models\User;
use BackedEnum;
use UnitEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AdditionalServiceResource extends Resource
{
    protected static ?string $model = AdditionalService::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup =
        'Master Data';

    protected static ?string $navigationLabel =
        'Layanan Tambahan';

    protected static ?string $modelLabel =
        'Layanan Tambahan';

    protected static ?string $pluralModelLabel =
        'Layanan Tambahan';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return AdditionalServiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AdditionalServicesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdditionalServices::route('/'),
            'create' => CreateAdditionalService::route('/create'),
            'edit' => EditAdditionalService::route('/{record}/edit'),
        ];
    }
}
