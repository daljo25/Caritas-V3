<?php

namespace App\Filament\Resources\BeneficiaryResource\RelationManagers;

use App\Models\Family;
use App\Models\WorkExperience;
use Carbon\Carbon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Parfaitementweb\FilamentCountryField\Forms\Components\Country;

class FamilyRelationManager extends RelationManager
{
    protected static string $relationship = 'Family';

    protected static ?string $label = 'Familiares';

    protected static ?string $title = 'Familiares';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('Datos del Familiar')
                            ->icon('tabler-user')
                            ->schema([

                                Fieldset::make('Datos Personales')
                                    ->columnSpanFull()
                                    ->schema([
                                        // datos del familiar
                                        TextInput::make('name')
                                            ->label('Nombres y Apellidos')
                                            ->required()
                                            ->maxLength(255),
                                        TextInput::make('dni')
                                            ->label('DNI / NIE / PAS')
                                            ->maxLength(255),
                                        DatePicker::make('expiration_date')
                                            ->label('Fecha de Vencimiento'),
                                        Country::make('nationality')
                                            ->label('Nacionalidad')
                                            ->searchable(),
                                        DatePicker::make('birth_date')
                                            ->label('Fecha de Nacimiento'),
                                        Select::make('relationship')
                                            ->label('Parentesco')
                                            ->options([
                                                'Esposo/a' => 'Esposo/a',
                                                'Hijo' => 'Hijo',
                                                'Hija' => 'Hija',
                                                'Madre' => 'Madre',
                                                'Padre' => 'Padre',
                                                'Hermano/a' => 'Hermano/a',
                                                'Primo/a' => 'Primo/a',
                                                'Tio/a' => 'Tio/a',
                                                'Sobrino/a' => 'Sobrino/a',
                                                'Otro' => 'Otro',
                                            ]),
                                        TextInput::make('phone')
                                            ->label('Teléfono')
                                            ->tel()
                                            ->maxLength(255),
                                        TextInput::make('email')
                                            ->label('Correo Electrónico')
                                            ->email()
                                            ->maxLength(255),
                                        TextInput::make('education')
                                            ->label('Nivel de Educación')
                                            ->maxLength(255),
                                        Select::make('workExperiences')
                                            ->label('Experiencia Laboral')
                                            ->relationship('workExperiences', 'name')
                                            ->multiple()
                                            ->searchable()
                                            ->preload()
                                            ->createOptionForm([
                                                TextInput::make('name')
                                                    ->label('Experiencia')
                                                    ->required()
                                                    ->maxLength(255)
                                                    ->unique(WorkExperience::class, 'name'),
                                            ]),
                                    ]),
                            ])
                            ->columns(2),
                        Tab::make('Documentos')
                            ->icon('tabler-file-type-doc')
                            ->schema([
                                Fieldset::make('Informe de Vida Laboral')
                                    ->columnSpanFull()
                                    ->schema([
                                        // documentos ivl
                                        DatePicker::make('ivl_emission_date')
                                            ->label('Fecha de Emisión'),
                                        DatePicker::make('ivl_alta_date')
                                            ->label('Fecha de Alta'),
                                        DatePicker::make('ivl_baja_date')
                                            ->label('Fecha de Baja'),
                                    ])
                                    ->columns(3),
                                Fieldset::make('Certificado de Pensionista')
                                    ->columnSpanFull()
                                    ->schema([
                                        // documentos cdp
                                        DatePicker::make('cdp_emission_date')
                                            ->label('Fecha de Emisión'),
                                        Toggle::make('cdp_state')
                                            ->label('Negativo o Positivo')
                                            ->onColor('success')
                                            ->offColor('danger')
                                            ->inline(false)
                                            ->live(),
                                        TextInput::make('cdp_amount')
                                            ->label('Monto')
                                            ->numeric()
                                            ->inputMode('decimal')
                                            ->prefixIcon('heroicon-o-currency-euro')
                                            ->visible(fn (Get $get): bool => $get('cdp_state')),
                                        TextInput::make('cdp_benefit_name')
                                            ->label('Nombre de la prestación')
                                            ->maxLength(255)
                                            ->columnSpanFull()
                                            ->visible(fn (Get $get): bool => $get('cdp_state')),
                                    ])
                                    ->columns(3),
                                Fieldset::make('SEPE')
                                    ->columnSpanFull()
                                    ->schema([
                                        // documentos sepe
                                        DatePicker::make('sepe_emission_date')
                                            ->label('Fecha de Emisión'),
                                        Toggle::make('sepe_state')
                                            ->label('Negativo o Positivo')
                                            ->onColor('success')
                                            ->offColor('danger')
                                            ->inline(false)
                                            ->live(),
                                        TextInput::make('sepe_amount')
                                            ->label('Monto')
                                            ->numeric()
                                            ->inputMode('decimal')
                                            ->prefixIcon('heroicon-o-currency-euro')
                                            ->visible(fn (Get $get): bool => $get('sepe_state')),
                                        TextInput::make('sepe_benefit_name')
                                            ->label('Nombre de la prestación')
                                            ->maxLength(255)
                                            ->columnSpanFull()
                                            ->visible(fn (Get $get): bool => $get('sepe_state')),
                                    ])
                                    ->columns(3),
                                Fieldset::make('Renta Minima Vital')
                                    ->columnSpanFull()
                                    ->schema([
                                        // documentos rmv
                                        DatePicker::make('rmv_emission_date')
                                            ->label('Fecha de Emisión'),
                                        Toggle::make('rmv_state')
                                            ->label('Negativo o Positivo')
                                            ->onColor('success')
                                            ->offColor('danger')
                                            ->inline(false)
                                            ->live(),
                                        TextInput::make('rmv_amount')
                                            ->label('Monto')
                                            ->numeric()
                                            ->inputMode('decimal')
                                            ->prefixIcon('heroicon-o-currency-euro')
                                            ->visible(fn (Get $get): bool => $get('rmv_state')),
                                        TextInput::make('rmv_benefit_name')
                                            ->label('Nombre de la prestación')
                                            ->maxLength(255)
                                            ->columnSpanFull()
                                            ->visible(fn (Get $get): bool => $get('rmv_state')),
                                    ])
                                    ->columns(3),
                                Fieldset::make('REMISA')
                                    ->columnSpanFull()
                                    ->schema([
                                        // documentos remisa
                                        DatePicker::make('remisa_emission_date')
                                            ->label('Fecha de Emisión'),
                                        Toggle::make('remisa_state')
                                            ->label('Negativo o Positivo')
                                            ->onColor('success')
                                            ->offColor('danger')
                                            ->inline(false)
                                            ->live(),
                                        TextInput::make('remisa_amount')
                                            ->label('Monto')
                                            ->numeric()
                                            ->inputMode('decimal')
                                            ->prefixIcon('heroicon-o-currency-euro')
                                            ->visible(fn (Get $get): bool => $get('remisa_state')),
                                        TextInput::make('remisa_benefit_name')
                                            ->label('Nombre de la prestación')
                                            ->maxLength(255)
                                            ->columnSpanFull()
                                            ->visible(fn (Get $get): bool => $get('remisa_state')),
                                    ])
                                    ->columns(3),
                            ])
                            ->columns(2),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('name')
                    ->label('Nombres y Apellidos'),
                TextColumn::make('dni')
                    ->label('DNI / NIE / PAS'),
                TextColumn::make('birth_date')
                    ->label('Fecha de Nacimiento')
                    ->date()
                    ->sortable(),
                TextColumn::make('age')
                    ->label('Edad')
                    ->sortable()
                    ->state(function (Family $record): ?string {
                        return Carbon::parse($record->birth_date)->age;
                    })
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('relationship')
                    ->label('Parentesco'),
                TextColumn::make('phone')
                    ->label('Teléfono'),
                TextColumn::make('email')
                    ->label('Correo Electrónico'),
                TextColumn::make('education')
                    ->label('Nivel de Educación'),
                TextColumn::make('workExperiences.name')
                    ->label('Experiencia Laboral')
                    ->badge()
                    ->separator(',')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                // Cerrar al pulsar fuera del modal perdería todo lo escrito sin guardar.
                CreateAction::make()
                    ->closeModalByClickingAway(false),
            ])
            ->recordActions([
                EditAction::make()
                    ->closeModalByClickingAway(false),
                // Tables\Actions\DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
