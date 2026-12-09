<?php

namespace App\Filament\Resources\AidResource\Pages;

use AmjadIqbal\FilamentRecordPdf\Actions\PreviewPdfAction;
use App\Filament\Resources\AidResource;
use App\Models\Aid;
use App\Models\Record;
use App\Reports\JobPlanData;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EditAid extends EditRecord
{
    protected static string $resource = AidResource::class;

    /** @var array<int, int|string> */
    public array $jobPlanRecordIds = [];

    /** @var array<int, string> */
    public array $jobPlanActions = [];

    public string $jobPlanCoordination = '';

    public ?string $jobPlanFollowUp = null;

    protected function getHeaderActions(): array
    {
        return [
            PreviewPdfAction::make()
                ->label('Recibi')
                ->color('success')
                ->icon('tabler-eye')
                ->pdfView('pdf.receipt')
                ->pdfFilename(fn (Model $record): string => 'Ayuda de '.$record->type.' a '.$record->Beneficiary->name),
            Action::make('jobPlan')
                ->label('Plan de trabajo')
                ->color('warning')
                ->icon('tabler-clipboard-text')
                ->modalHeading('Plan de trabajo')
                ->modalDescription('Marca las acciones acordadas y el historial que se incluirán en el documento.')
                ->modalSubmitActionLabel('Generar PDF')
                ->schema([
                    Section::make('Acciones de promoción (1)')
                        ->description('Acciones que se compromete a realizar la familia participante.')
                        ->schema([
                            CheckboxList::make('actionsOne')
                                ->hiddenLabel()
                                ->options(JobPlanData::firstActions())
                                ->bulkToggleable()
                                ->columns(1),
                        ]),
                    Section::make('Acciones de promoción (2)')
                        ->description('Acciones que se compromete a realizar la familia participante.')
                        ->schema([
                            CheckboxList::make('actionsTwo')
                                ->hiddenLabel()
                                ->options(JobPlanData::secondActions())
                                ->bulkToggleable()
                                ->live()
                                ->columns(1),
                            TextInput::make('coordination')
                                ->label('Coordinación/derivación a otros recursos: determinar')
                                ->maxLength(255)
                                ->visible(fn (Get $get): bool => in_array('coordination', (array) $get('actionsTwo'), true)),
                        ]),
                    Section::make('Acciones acordadas (3)')
                        ->description('Acciones de promoción acordadas que serán revisadas para dar continuidad al apoyo.')
                        ->schema([
                            Textarea::make('followUp')
                                ->hiddenLabel()
                                ->rows(3)
                                ->default(fn (Aid $record): string => JobPlanData::followUpText($record)),
                        ]),
                    Section::make('Historial del beneficiario')
                        ->description('Los registros marcados aparecerán en el apartado de observaciones.')
                        ->schema([
                            CheckboxList::make('records')
                                ->hiddenLabel()
                                ->options(fn (Aid $record): array => $record->Beneficiary->Record()
                                    ->orderByDesc('date')
                                    ->get()
                                    ->mapWithKeys(fn (Record $item): array => [
                                        $item->id => Carbon::parse($item->date)->format('d-m-Y').' — '.Str::limit(
                                            trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($item->incident), ENT_QUOTES | ENT_HTML5, 'UTF-8'))),
                                            90,
                                        ),
                                    ])
                                    ->all())
                                ->default(fn (Aid $record): array => $record->Beneficiary->Record()->pluck('id')->all())
                                ->searchable()
                                ->bulkToggleable()
                                ->columns(1),
                        ]),
                ])
                ->action(function (array $data, EditAid $livewire): void {
                    $livewire->jobPlanRecordIds = $data['records'] ?? [];
                    $livewire->jobPlanActions = array_merge($data['actionsOne'] ?? [], $data['actionsTwo'] ?? []);
                    $livewire->jobPlanCoordination = $data['coordination'] ?? '';
                    $livewire->jobPlanFollowUp = $data['followUp'] ?? null;
                    $livewire->replaceMountedAction('jobPlanPreview');
                }),
            PreviewPdfAction::make('jobPlanPreview')
                ->extraAttributes(['style' => 'display: none;'])
                ->pdfView('pdf.job-plan')
                ->pdfData(fn (Aid $record): array => JobPlanData::make($record, [
                    'records' => $this->jobPlanRecordIds,
                    'actions' => $this->jobPlanActions,
                    'coordination' => $this->jobPlanCoordination,
                    'followUp' => $this->jobPlanFollowUp,
                ]))
                ->pdfFilename(fn (Aid $record): string => 'Plan de trabajo de '.$record->Beneficiary->name),
            DeleteAction::make(),
        ];
    }
}
