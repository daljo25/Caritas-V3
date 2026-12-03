<?php

namespace App\Filament\Resources\CampaignResource\Pages;

use App\Filament\Pages\CampaignBuilder;
use App\Filament\Resources\CampaignResource;
use App\Models\Campaign;
use App\Reports\CampaignSource;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;

class ListCampaigns extends ListRecords
{
    protected static string $resource = CampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label('Nueva campaña')
                ->icon('tabler-plus')
                ->modalHeading('Nueva campaña')
                ->modalSubmitActionLabel('Crear y abrir')
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre de la campaña')
                        ->placeholder('Campaña de Reyes 2026')
                        ->required()
                        ->maxLength(255),
                    Textarea::make('description')
                        ->label('Descripción')
                        ->rows(2),
                    Select::make('source')
                        ->label('¿Qué quieres listar?')
                        ->options(CampaignSource::options())
                        ->default(CampaignSource::Beneficiaries->value)
                        ->required()
                        ->helperText('Cada opción combina varias tablas relacionadas. Podrás cambiar columnas y condiciones en el constructor.'),
                ])
                ->action(function (array $data) {
                    $campaign = Campaign::query()->create([
                        'name' => $data['name'],
                        'description' => $data['description'] ?? null,
                        'source' => $data['source'],
                        'columns' => [],
                        'filters' => [],
                        'filters_match' => 'all',
                        'created_by' => auth()->id(),
                    ]);

                    return redirect(CampaignBuilder::getUrl(['campaign' => $campaign]));
                }),
        ];
    }
}
