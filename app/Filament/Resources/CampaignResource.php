<?php

namespace App\Filament\Resources;

use App\Filament\Pages\CampaignBuilder;
use App\Filament\Resources\CampaignResource\Pages\ListCampaigns;
use App\Models\Campaign;
use App\Reports\CampaignSource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CampaignResource extends Resource
{
    protected static ?string $model = Campaign::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Registro de datos';

    protected static string|\BackedEnum|null $navigationIcon = 'tabler-layout-grid-add';

    protected static ?string $label = 'Campaña';

    protected static ?string $pluralLabel = 'Campañas';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nombre de la campaña')
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label('Descripción')
                    ->rows(2)
                    ->columnSpanFull(),
                Select::make('source')
                    ->label('¿Qué quieres listar?')
                    ->options(CampaignSource::options())
                    ->default(CampaignSource::Beneficiaries->value)
                    ->required()
                    ->helperText('Cada opción combina varias tablas relacionadas. Podrás cambiar columnas y condiciones en el constructor.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Campaña')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Campaign $record): ?string => $record->description),
                TextColumn::make('source')
                    ->label('Base')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => CampaignSource::tryFrom($state)?->label() ?? $state),
                TextColumn::make('columns')
                    ->label('Columnas')
                    ->getStateUsing(fn (Campaign $record): int => count((array) $record->columns))
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('runs_count')
                    ->label('Exportaciones')
                    ->counts('runs')
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('updated_at')
                    ->label('Actualizada')
                    ->dateTime('d-m-Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Abrir')
                    ->icon('tabler-layout-grid-add')
                    ->color('primary')
                    ->url(fn (Campaign $record): string => CampaignBuilder::getUrl(['campaign' => $record])),
                Action::make('edit')
                    ->label('Editar')
                    ->icon('tabler-pencil')
                    ->fillForm(fn (Campaign $record): array => [
                        'name' => $record->name,
                        'description' => $record->description,
                    ])
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label('Descripción')
                            ->rows(2),
                    ])
                    ->action(function (Campaign $record, array $data): void {
                        $record->update([
                            'name' => $data['name'],
                            'description' => $data['description'] ?? null,
                        ]);
                    }),
                Action::make('duplicate')
                    ->label('Duplicar')
                    ->icon('tabler-copy')
                    ->requiresConfirmation()
                    ->modalDescription('Se crea una copia con las mismas columnas y condiciones para que solo cambies lo necesario.')
                    ->action(function (Campaign $record) {
                        $copy = $record->replicate(['created_by', 'runs_count']);
                        $copy->name = $record->name.' (copia)';
                        $copy->created_by = auth()->id();
                        $copy->save();

                        return redirect(CampaignBuilder::getUrl(['campaign' => $copy]));
                    }),
                DeleteAction::make(),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCampaigns::route('/'),
        ];
    }
}
