<?php

namespace App\Filament\Resources\Revisions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RevisionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('lead_id'),

                Section::make('Auto a revisar')
                    ->columns(['default' => 2, 'md' => 3])
                    ->schema([
                        TextInput::make('brand')->label('Marca')->required()->maxLength(60),
                        TextInput::make('model')->label('Modelo')->required()->maxLength(60),
                        TextInput::make('year')->label('Año')->numeric()->minValue(1950)->maxValue(date('Y') + 1),
                        TextInput::make('plate')->label('Patente')->maxLength(12)
                            ->extraInputAttributes(['style' => 'text-transform:uppercase']),
                        TextInput::make('mileage_km')->label('Kilometraje')->numeric()->suffix('km'),
                        TextInput::make('location')->label('Comuna o dirección'),
                    ]),

                Section::make('Cliente')
                    ->columns(['default' => 1, 'md' => 3])
                    ->schema([
                        TextInput::make('client_name')->label('Nombre'),
                        TextInput::make('client_phone')->label('Teléfono')->tel()
                            ->helperText('Por acá se le envía el informe por WhatsApp.'),
                        TextInput::make('client_email')->label('Correo')->email(),
                    ]),

                Section::make('Visita')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        DateTimePicker::make('inspected_at')->label('Fecha y hora')->seconds(false)->default(now()),
                        TextInput::make('inspector_name')->label('Inspector')->default(fn () => auth()->user()?->name),
                    ]),
            ]);
    }
}
