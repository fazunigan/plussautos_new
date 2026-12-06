<?php

namespace App\Filament\Resources\Revisions;

use App\Enums\RevisionStatus;
use App\Filament\Resources\Revisions\Pages\CreateRevision;
use App\Filament\Resources\Revisions\Pages\ListRevisions;
use App\Filament\Resources\Revisions\Pages\TakeRevision;
use App\Filament\Resources\Revisions\Schemas\RevisionForm;
use App\Filament\Resources\Revisions\Tables\RevisionsTable;
use App\Models\Revision;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RevisionResource extends Resource
{
    protected static ?string $model = Revision::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'Revisiones precompra';

    protected static ?string $modelLabel = 'revisión precompra';

    protected static ?string $pluralModelLabel = 'revisiones precompra';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'plate';

    public static function getNavigationBadge(): ?string
    {
        $abiertas = Revision::query()->where('status', RevisionStatus::EnCurso->value)->count();

        return $abiertas > 0 ? (string) $abiertas : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Revisiones en curso';
    }

    public static function form(Schema $schema): Schema
    {
        return RevisionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RevisionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRevisions::route('/'),
            'create' => CreateRevision::route('/nueva'),
            'take' => TakeRevision::route('/{record}/tomar'),
        ];
    }
}
