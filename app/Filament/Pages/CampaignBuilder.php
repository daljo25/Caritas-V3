<?php

namespace App\Filament\Pages;

use AmjadIqbal\FilamentRecordPdf\RecordPdf;
use AmjadIqbal\FilamentRecordPdf\Support\PdfRenderOptions;
use App\Exports\CampaignExport;
use App\Filament\Resources\CampaignResource;
use App\Models\Campaign;
use App\Models\CampaignRun;
use App\Reports\CampaignField;
use App\Reports\CampaignFieldCatalog;
use App\Reports\CampaignQuery;
use App\Reports\CampaignSource;
use App\Reports\CampaignTemplateCatalog;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class CampaignBuilder extends Page
{
    protected static ?string $slug = 'campaigns/{campaign}/builder';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.campaign-builder';

    public Campaign $campaign;

    public string $name = '';

    public string $description = '';

    public string $source = 'beneficiaries';

    /** @var array<int, string> */
    public array $columnKeys = [];

    /** @var array<int, array<string, mixed>> */
    public array $filters = [];

    public string $filtersMatch = 'all';

    public string $fieldSearch = '';

    public ?string $sortField = null;

    public string $sortDirection = 'asc';

    public bool $showHistory = false;

    public function mount(Campaign $campaign): void
    {
        $this->campaign = $campaign;
        $this->name = $campaign->name;
        $this->description = $campaign->description ?? '';
        $this->source = $campaign->source;
        $this->columnKeys = array_values(array_filter((array) $campaign->columns));
        $this->filters = array_values(array_filter((array) $campaign->filters, 'is_array'));
        $this->filtersMatch = $campaign->filters_match === 'any' ? 'any' : 'all';
    }

    public function getTitle(): string
    {
        return $this->name !== '' ? $this->name : $this->campaign->name;
    }

    public function getSubheading(): ?string
    {
        return $this->campaignSource()->label().' · '.$this->campaignSource()->description();
    }

    public function getBreadcrumbs(): array
    {
        return [
            CampaignResource::getUrl('index') => 'Campañas',
            $this->campaign->name => '',
        ];
    }

    public function campaignSource(): CampaignSource
    {
        return CampaignSource::tryFrom($this->source) ?? CampaignSource::Beneficiaries;
    }

    /**
     * @return array<string, array<string, CampaignField>>
     */
    public function palette(): array
    {
        return $this->campaignSource()->groupedFields($this->fieldSearch);
    }

    /**
     * @return array<string, CampaignField>
     */
    public function filterFields(): array
    {
        return array_filter(
            $this->campaignSource()->fields(),
            fn (CampaignField $field): bool => $field->filterable,
        );
    }

    /**
     * @return array<string, array<string, CampaignField>>
     */
    public function groupedFilterFields(): array
    {
        $grouped = [];

        foreach ($this->filterFields() as $key => $field) {
            $grouped[$field->group][$key] = $field;
        }

        return $grouped;
    }

    /**
     * @return array<int, CampaignField>
     */
    public function selectedFields(): array
    {
        $fields = [];

        foreach ($this->columnKeys as $key) {
            $field = $this->campaignSource()->field($key);

            if ($field && $field->displayable) {
                $fields[] = $field;
            }
        }

        return $fields;
    }

    public function previewRows(): Collection
    {
        if ($this->columnKeys === []) {
            return collect();
        }

        return $this->previewQuery()
            ->limit(25)
            ->get();
    }

    public function totalRows(): int
    {
        if ($this->columnKeys === []) {
            return 0;
        }

        return $this->previewQuery()->count();
    }

    private function previewQuery(): Builder
    {
        try {
            return CampaignQuery::build(
                $this->campaignSource(),
                $this->columnKeys,
                $this->filters,
                $this->filtersMatch,
                $this->sortField,
                $this->sortDirection,
            );
        } catch (\InvalidArgumentException) {
            // Un árbol de filtros fuera de límite no debe ampliar la consulta:
            // se muestra vacío y save() informa del error de validación.
            return $this->campaignSource()->query()->whereRaw('1 = 0');
        }
    }

    public function updatedSource(): void
    {
        $this->columnKeys = [];
        $this->filters = [];
        $this->sortField = null;

        Notification::make()
            ->title('Base cambiada')
            ->body('Las columnas y condiciones se han vaciado porque pertenecían a la base anterior.')
            ->warning()
            ->send();
    }

    public function applyTemplate(string $key): void
    {
        $template = CampaignTemplateCatalog::get($key);

        if (! $template) {
            return;
        }

        $this->source = $template['source']->value;

        $validKeys = array_keys(array_filter(
            $this->campaignSource()->fields(),
            fn (CampaignField $field): bool => $field->displayable,
        ));

        $this->columnKeys = array_values(array_filter(
            $template['columns'],
            fn (string $column): bool => in_array($column, $validKeys, true),
        ));
        $this->filters = array_values($template['filters']);
        $this->filtersMatch = $template['filters_match'] === 'any' ? 'any' : 'all';
        $this->sortField = null;
        $this->sortDirection = 'asc';
        $this->fieldSearch = '';
        $this->resetValidation();

        Notification::make()
            ->success()
            ->title('Plantilla aplicada')
            ->body($template['description'])
            ->send();
    }

    public function addColumn(string $key): void
    {
        $field = $this->campaignSource()->field($key);

        if (! $field || ! $field->displayable) {
            return;
        }

        if (! in_array($key, $this->columnKeys, true)) {
            $this->columnKeys[] = $key;
        }
    }

    public function removeColumn(string $key): void
    {
        $this->columnKeys = array_values(array_filter(
            $this->columnKeys,
            fn (string $column): bool => $column !== $key,
        ));
    }

    /**
     * @param  array<int, string>  $keys
     */
    public function setColumnKeys(array $keys): void
    {
        $validKeys = array_keys(array_filter(
            $this->campaignSource()->fields(),
            fn (CampaignField $field): bool => $field->displayable,
        ));

        $this->columnKeys = array_values(array_unique(array_filter(
            $keys,
            fn (mixed $key): bool => is_string($key) && in_array($key, $validKeys, true),
        )));
    }

    public function sortBy(string $key): void
    {
        $field = $this->campaignSource()->field($key);

        if (! $field || ! $field->isSortable()) {
            return;
        }

        if ($this->sortField === $key) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';

            return;
        }

        $this->sortField = $key;
        $this->sortDirection = 'asc';
    }

    public function addRule(): void
    {
        $field = $this->firstFilterField();

        if (! $field) {
            return;
        }

        $this->filters[] = $this->newRule($field);
    }

    public function addGroup(): void
    {
        $field = $this->firstFilterField();

        $this->filters[] = [
            'type' => 'group',
            'match' => 'any',
            'rules' => $field ? [$this->newRule($field)] : [],
        ];
    }

    public function removeFilter(int $index): void
    {
        unset($this->filters[$index]);
        $this->filters = array_values($this->filters);
    }

    public function addRuleToGroup(int $groupIndex): void
    {
        $field = $this->firstFilterField();

        if (! $field || ! isset($this->filters[$groupIndex]['rules'])) {
            return;
        }

        $this->filters[$groupIndex]['rules'][] = $this->newRule($field);
    }

    public function removeRuleFromGroup(int $groupIndex, int $ruleIndex): void
    {
        if (! isset($this->filters[$groupIndex]['rules'][$ruleIndex])) {
            return;
        }

        unset($this->filters[$groupIndex]['rules'][$ruleIndex]);
        $this->filters[$groupIndex]['rules'] = array_values($this->filters[$groupIndex]['rules']);
    }

    public function updated(string $property, mixed $value): void
    {
        if (preg_match('/^filters\.(\d+)\.field$/', $property, $matches)) {
            $this->resetRuleOperator((int) $matches[1]);

            return;
        }

        if (preg_match('/^filters\.(\d+)\.rules\.(\d+)\.field$/', $property, $matches)) {
            $this->resetRuleOperator((int) $matches[1], (int) $matches[2]);

            return;
        }

        if (preg_match('/^filters\.(\d+)\.operator$/', $property, $matches)) {
            $this->normalizeRuleValue((int) $matches[1]);

            return;
        }

        if (preg_match('/^filters\.(\d+)\.rules\.(\d+)\.operator$/', $property, $matches)) {
            $this->normalizeRuleValue((int) $matches[1], (int) $matches[2]);
        }
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'columnKeys' => ['array'],
            'filters' => ['array', 'max:50'],
        ]);

        $this->validateFilterDepth($this->filters);

        $this->campaign->update([
            'name' => $this->name,
            'description' => $this->description,
            'source' => $this->source,
            'columns' => array_values($this->columnKeys),
            'filters' => array_values($this->filters),
            'filters_match' => $this->filtersMatch === 'any' ? 'any' : 'all',
        ]);

        $this->campaign->refresh();

        Notification::make()
            ->success()
            ->title('Campaña guardada')
            ->send();
    }

    public function exportExcel()
    {
        if ($this->columnKeys === []) {
            $this->notifyMissingColumns();

            return null;
        }

        $source = $this->campaignSource();
        $query = CampaignQuery::build($source, $this->columnKeys, $this->filters, $this->filtersMatch, $this->sortField, $this->sortDirection);
        $count = (clone $query)->count();

        $filename = $this->exportFilename('xlsx');
        $path = 'campaigns/'.$filename;

        Excel::store(
            new CampaignExport($source, $this->columnKeys, $this->filters, $this->filtersMatch, $this->name),
            $path,
            'local',
        );

        $fullPath = Storage::disk('local')->path($path);

        if (! file_exists($fullPath)) {
            Notification::make()
                ->danger()
                ->title('No se pudo generar el Excel')
                ->send();

            return null;
        }

        $this->campaign->runs()->create([
            'columns' => array_values($this->columnKeys),
            'filters' => array_values($this->filters),
            'filters_match' => $this->filtersMatch === 'any' ? 'any' : 'all',
            'row_count' => $count,
            'format' => 'excel',
            'file_path' => $path,
            'created_by' => auth()->id(),
        ]);

        Notification::make()
            ->success()
            ->title('Excel generado')
            ->body($count.' filas exportadas.')
            ->send();

        return response()->download($fullPath, $filename);
    }

    public function exportPdf()
    {
        if ($this->columnKeys === []) {
            $this->notifyMissingColumns();

            return null;
        }

        $source = $this->campaignSource();
        $query = CampaignQuery::build($source, $this->columnKeys, $this->filters, $this->filtersMatch, $this->sortField, $this->sortDirection);
        $count = (clone $query)->count();
        $maxRows = 2000;
        $rows = $query->limit($maxRows)->get();

        $html = view('pdf.campaign', [
            'campaign' => $this->campaign,
            'name' => $this->name,
            'fields' => $this->selectedFields(),
            'rows' => $rows,
            'total' => $count,
            'truncated' => $count > $maxRows,
            'generatedAt' => now(),
        ])->render();

        $pdf = RecordPdf::render($html, new PdfRenderOptions(
            driver: (string) config('filament-record-pdf.driver', 'dompdf'),
            format: 'a4',
            landscape: true,
        ));

        $filename = $this->exportFilename('pdf');
        $path = 'campaigns/'.$filename;

        Storage::disk('local')->put($path, $pdf);

        $fullPath = Storage::disk('local')->path($path);

        if (! file_exists($fullPath)) {
            Notification::make()
                ->danger()
                ->title('No se pudo generar el PDF')
                ->send();

            return null;
        }

        $this->campaign->runs()->create([
            'columns' => array_values($this->columnKeys),
            'filters' => array_values($this->filters),
            'filters_match' => $this->filtersMatch === 'any' ? 'any' : 'all',
            'row_count' => $count,
            'format' => 'pdf',
            'file_path' => $path,
            'created_by' => auth()->id(),
        ]);

        Notification::make()
            ->success()
            ->title('PDF generado')
            ->body($count.' filas encontradas.'.($count > $maxRows ? ' El PDF incluye las primeras '.$maxRows.'.' : ''))
            ->send();

        return response()->download($fullPath, $filename);
    }

    public function downloadRun(int $runId)
    {
        $run = $this->campaign->runs()->find($runId);

        if (! $run || ! $run->file_path || ! Storage::disk('local')->exists($run->file_path)) {
            Notification::make()
                ->warning()
                ->title('Archivo no disponible')
                ->body('Este histórico no tiene un archivo descargable.')
                ->send();

            return null;
        }

        return response()->download(Storage::disk('local')->path($run->file_path), basename($run->file_path));
    }

    public function deleteRun(int $runId): void
    {
        $run = $this->campaign->runs()->find($runId);

        if (! $run) {
            return;
        }

        if ($run->file_path
            && CampaignRun::where('file_path', $run->file_path)->whereKeyNot($run->getKey())->doesntExist()
            && Storage::disk('local')->exists($run->file_path)) {
            Storage::disk('local')->delete($run->file_path);
        }

        $run->delete();
    }

    public function history(): Collection
    {
        return $this->campaign->runs()->with('creator')->limit(25)->get();
    }

    private function newRule(CampaignField $field): array
    {
        $operator = CampaignFieldCatalog::defaultOperator($field);

        return [
            'type' => 'rule',
            'field' => $field->key,
            'operator' => $operator,
            'value' => CampaignFieldCatalog::defaultValue($field, $operator),
        ];
    }

    private function firstFilterField(): ?CampaignField
    {
        foreach ($this->campaignSource()->fields() as $field) {
            if ($field->filterable) {
                return $field;
            }
        }

        return null;
    }

    private function resetRuleOperator(int $index, ?int $ruleIndex = null): void
    {
        $path = $ruleIndex === null ? (string) $index : $index.'.rules.'.$ruleIndex;
        $field = $this->campaignSource()->field((string) data_get($this->filters, $path.'.field'));

        if (! $field) {
            return;
        }

        $operator = CampaignFieldCatalog::defaultOperator($field);

        data_set($this->filters, $path.'.operator', $operator);
        data_set($this->filters, $path.'.value', CampaignFieldCatalog::defaultValue($field, $operator));
    }

    private function normalizeRuleValue(int $index, ?int $ruleIndex = null): void
    {
        $path = $ruleIndex === null ? (string) $index : $index.'.rules.'.$ruleIndex;
        $field = $this->campaignSource()->field((string) data_get($this->filters, $path.'.field'));

        if (! $field) {
            return;
        }

        $operator = (string) data_get($this->filters, $path.'.operator', CampaignFieldCatalog::defaultOperator($field));

        data_set($this->filters, $path.'.value', CampaignFieldCatalog::defaultValue($field, $operator));
    }

    private function exportFilename(string $extension): string
    {
        $base = Str::slug($this->name !== '' ? $this->name : $this->campaign->name);

        // Cada campaña y cada exportación necesitan su propia clave de
        // artefacto: el nombre visible puede repetirse y el slug por segundo
        // colisionaba, haciendo que un histórico descargara o borrara el
        // archivo de otra campaña.
        return $this->campaign->getKey()
            .'-'.($base !== '' ? $base : 'campana')
            .'-'.now()->format('Ymd-His')
            .'-'.Str::random(12)
            .'.'.$extension;
    }

    private function validateFilterDepth(array $rules, int $depth = 0): void
    {
        if ($depth > 3 || count($rules) > 50) {
            throw ValidationException::withMessages([
                'filters' => 'El conjunto de condiciones es demasiado grande o está demasiado anidado.',
            ]);
        }

        foreach ($rules as $rule) {
            if (is_array($rule) && ($rule['type'] ?? 'rule') === 'group') {
                $this->validateFilterDepth(is_array($rule['rules'] ?? null) ? $rule['rules'] : [], $depth + 1);
            }
        }
    }

    private function notifyMissingColumns(): void
    {
        Notification::make()
            ->warning()
            ->title('Añade al menos una columna')
            ->body('Arrastra campos a la tabla antes de exportar.')
            ->send();
    }
}
