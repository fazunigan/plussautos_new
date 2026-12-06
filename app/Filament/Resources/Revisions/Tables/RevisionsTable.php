<?php

namespace App\Filament\Resources\Revisions\Tables;

use App\Enums\CheckResult;
use App\Enums\RevisionStatus;
use App\Enums\RevisionVerdict;
use App\Filament\Resources\Revisions\RevisionResource;
use App\Models\Revision;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RevisionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'checks',
                'checks as evaluated_count' => fn (Builder $q) => $q->where('result', '!=', CheckResult::Pendiente->value),
                'checks as findings_count' => fn (Builder $q) => $q->whereIn('result', [
                    CheckResult::Observacion->value,
                    CheckResult::Incorrecto->value,
                ]),
            ]))
            ->recordUrl(fn (Revision $record) => RevisionResource::getUrl('take', ['record' => $record]))
            ->columns([
                TextColumn::make('id')
                    ->label('Folio')
                    ->formatStateUsing(fn (Revision $record) => $record->folio())
                    ->fontFamily('mono')
                    ->sortable(),

                TextColumn::make('brand')
                    ->label('Auto')
                    ->state(fn (Revision $record) => $record->vehicleTitle())
                    ->description(fn (Revision $record) => $record->plate)
                    ->searchable(['brand', 'model', 'plate'])
                    ->wrap(),

                TextColumn::make('client_name')
                    ->label('Cliente')
                    ->description(fn (Revision $record) => $record->client_phone)
                    ->searchable(['client_name', 'client_phone'])
                    ->placeholder('—'),

                TextColumn::make('inspected_at')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->description(fn (Revision $record) => $record->isCompleted()
                        ? null
                        : ($record->checks_count ? floor($record->evaluated_count * 100 / $record->checks_count).' % revisado' : null)),

                TextColumn::make('verdict')
                    ->label('Recomendación')
                    ->badge()
                    ->placeholder('—')
                    ->description(fn (Revision $record) => $record->findings_count
                        ? $record->findings_count.' hallazgos'
                        : null),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(RevisionStatus::class),
                SelectFilter::make('verdict')->label('Recomendación')->options(RevisionVerdict::class),
            ])
            ->recordActions([
                Action::make('tomar')
                    ->label(fn (Revision $record) => $record->isCompleted() ? 'Abrir' : 'Continuar')
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn (Revision $record) => RevisionResource::getUrl('take', ['record' => $record])),

                ActionGroup::make([
                    Action::make('informe')
                        ->label('Ver informe')
                        ->icon('heroicon-o-document-text')
                        ->url(fn (Revision $record) => $record->publicUrl(), shouldOpenInNewTab: true),

                    Action::make('pdf')
                        ->label('Descargar PDF')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->url(fn (Revision $record) => $record->pdfUrl(), shouldOpenInNewTab: true),

                    Action::make('whatsapp')
                        ->label('Enviar por WhatsApp')
                        ->icon('heroicon-o-chat-bubble-left-right')
                        ->visible(fn (Revision $record) => $record->isCompleted() && $record->whatsappUrl() !== null)
                        ->url(fn (Revision $record) => $record->whatsappUrl(), shouldOpenInNewTab: true),

                    DeleteAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-clipboard-document-check')
            ->emptyStateHeading('Sin revisiones todavía')
            ->emptyStateDescription('Crea una nueva o ábrela desde un lead de revisión precompra.');
    }
}
