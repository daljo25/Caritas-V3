<x-filament-panels::page>
    <div
        class="space-y-6"
        x-data
        x-init="$nextTick(() => {
            if (typeof Sortable === 'undefined') {
                return;
            }

            // Las secciones de Filament crean su propio scope de Alpine, así que
            // $refs no ve estos elementos: los localizamos por id.
            const paletteEl = document.getElementById('campaign-palette');
            const columnsEl = document.getElementById('campaign-columns');

            if (! paletteEl || ! columnsEl) {
                return;
            }

            if (paletteEl._sortable) {
                paletteEl._sortable.destroy();
            }

            if (columnsEl._sortable) {
                columnsEl._sortable.destroy();
            }

            paletteEl._sortable = new Sortable(paletteEl, {
                group: { name: 'campaign-columns', pull: 'clone', put: false },
                draggable: '[data-field]',
                filter: 'button',
                preventOnFilter: false,
                sort: false,
                animation: 150,
            });

            columnsEl._sortable = new Sortable(columnsEl, {
                group: { name: 'campaign-columns', pull: false, put: true },
                draggable: '[data-field]',
                filter: 'button',
                preventOnFilter: false,
                animation: 150,
                onAdd(event) {
                    const key = event.item.dataset.field;
                    event.item.remove();
                    $wire.addColumn(key);
                },
                onUpdate() {
                    const keys = Array.from(columnsEl.querySelectorAll('[data-field]'))
                        .map((element) => element.dataset.field);
                    $wire.setColumnKeys(keys);
                },
            });
        })"
    >
        <x-filament::section>
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <div class="space-y-2 lg:col-span-2">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-200" for="campaign-name">
                        Nombre de la campaña
                    </label>
                    <input
                        id="campaign-name"
                        type="text"
                        wire:model.blur="name"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 dark:border-white/10 dark:bg-white/5 dark:text-white"
                    >
                    @error('name')
                        <p class="text-sm text-danger-600">{{ $message }}</p>
                    @enderror

                    <label class="pt-2 text-sm font-medium text-gray-700 dark:text-gray-200" for="campaign-description">
                        Descripción
                    </label>
                    <textarea
                        id="campaign-description"
                        rows="2"
                        wire:model.blur="description"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 dark:border-white/10 dark:bg-white/5 dark:text-white"
                    ></textarea>
                </div>

                <div class="space-y-2">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-200" for="campaign-source">
                        ¿Qué quieres listar?
                    </label>
                    <select
                        id="campaign-source"
                        wire:model.live="source"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 dark:border-white/10 dark:bg-white/5 dark:text-white"
                    >
                        @foreach (\App\Reports\CampaignSource::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $this->campaignSource()->description() }}
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        <span class="font-semibold text-gray-700 dark:text-gray-300">Combina:</span>
                        {{ implode(' + ', $this->campaignSource()->combinedTables()) }}
                    </p>
                </div>
            </div>

            <div class="mt-4 rounded-lg border border-dashed border-gray-300 p-3 dark:border-white/15">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-200" for="campaign-template">
                        Empezar con una plantilla
                    </label>
                    <select
                        id="campaign-template"
                        x-on:change="$wire.applyTemplate($event.target.value); $event.target.value = ''"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 sm:max-w-md dark:border-white/10 dark:bg-white/5 dark:text-white"
                    >
                        <option value="">Elegir plantilla…</option>
                        @foreach (\App\Reports\CampaignTemplateCatalog::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                    La plantilla rellena la base, las columnas y las condiciones. Después puedes cambiarlas.
                </p>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <x-filament::button wire:click="save" icon="tabler-device-floppy" wire:loading.attr="disabled" wire:target="save">
                    Guardar
                </x-filament::button>

                <x-filament::button
                    wire:click="exportExcel"
                    color="success"
                    icon="tabler-file-type-xls"
                    wire:loading.attr="disabled"
                    wire:target="exportExcel"
                >
                    Exportar Excel
                </x-filament::button>

                <x-filament::button
                    wire:click="exportPdf"
                    color="danger"
                    icon="tabler-file-type-pdf"
                    wire:loading.attr="disabled"
                    wire:target="exportPdf"
                >
                    Exportar PDF
                </x-filament::button>

                <x-filament::button wire:click="$toggle('showHistory')" color="gray" icon="tabler-history">
                    Histórico
                </x-filament::button>
            </div>
        </x-filament::section>

        @if ($showHistory)
            <x-filament::section>
                <x-slot name="heading">Histórico de exportaciones</x-slot>

                @php
                    $runs = $this->history();
                @endphp

                @if ($runs->isEmpty())
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Todavía no se ha exportado esta campaña.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-white/10">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                    <th class="px-3 py-2">Fecha</th>
                                    <th class="px-3 py-2">Formato</th>
                                    <th class="px-3 py-2">Filas</th>
                                    <th class="px-3 py-2">Usuario</th>
                                    <th class="px-3 py-2 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                @foreach ($runs as $run)
                                    <tr wire:key="run-{{ $run->id }}">
                                        <td class="px-3 py-2">{{ $run->created_at->format('d-m-Y H:i') }}</td>
                                        <td class="px-3 py-2">
                                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium uppercase text-gray-700 dark:bg-white/10 dark:text-gray-200">
                                                {{ $run->format }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2">{{ $run->row_count }}</td>
                                        <td class="px-3 py-2">{{ $run->creator?->name ?? '—' }}</td>
                                        <td class="px-3 py-2 text-right">
                                            @if ($run->file_path)
                                                <button
                                                    type="button"
                                                    wire:click="downloadRun({{ $run->id }})"
                                                    class="text-primary-600 hover:underline dark:text-primary-400"
                                                >
                                                    Descargar
                                                </button>
                                            @endif
                                            <button
                                                type="button"
                                                wire:click="deleteRun({{ $run->id }})"
                                                wire:confirm="¿Eliminar esta entrada del histórico?"
                                                class="ml-3 text-danger-600 hover:underline dark:text-danger-400"
                                            >
                                                Eliminar
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        @endif

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[320px_minmax(0,1fr)]">
            <x-filament::section>
                <x-slot name="heading">Campos disponibles</x-slot>

                <input
                    type="search"
                    wire:model.live.debounce.300ms="fieldSearch"
                    placeholder="Buscar campo..."
                    class="mb-3 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 dark:border-white/10 dark:bg-white/5 dark:text-white"
                >

                @if ($this->campaignSource()->paletteHint() !== null)
                    <p class="mb-3 rounded-lg bg-primary-50 px-3 py-2 text-xs text-primary-700 dark:bg-primary-500/10 dark:text-primary-300">
                        {{ $this->campaignSource()->paletteHint() }}
                    </p>
                @endif

                <div id="campaign-palette" class="max-h-[560px] space-y-1 overflow-y-auto pr-1">
                    @forelse ($this->palette() as $group => $fields)
                        <div class="px-2 pb-1 pt-3 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ $group }}
                        </div>

                        @foreach ($fields as $field)
                            <div
                                data-field="{{ $field->key }}"
                                wire:key="palette-{{ $field->key }}"
                                class="flex cursor-grab items-center justify-between rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700 shadow-sm transition hover:border-primary-300 hover:bg-primary-50 dark:border-white/10 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10"
                            >
                                <span>{{ $field->label }}</span>
                                <span class="flex items-center gap-1">
                                    <span class="text-gray-300">⠿</span>
                                    <button
                                        type="button"
                                        wire:click.stop="addColumn('{{ $field->key }}')"
                                        class="rounded p-0.5 text-gray-400 transition hover:bg-primary-100 hover:text-primary-700 dark:hover:bg-primary-500/20 dark:hover:text-primary-300"
                                        title="Añadir columna"
                                    >
                                        +
                                    </button>
                                </span>
                            </div>
                        @endforeach
                    @empty
                        <p class="px-2 py-4 text-sm text-gray-500 dark:text-gray-400">
                            No hay campos que coincidan con la búsqueda.
                        </p>
                    @endforelse
                </div>

                <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                    Arrastra un campo a la tabla de la derecha o pulsa «+» para añadirlo como columna.
                </p>
            </x-filament::section>

            <div class="space-y-6">
                <x-filament::section>
                    <x-slot name="heading">Columnas de la tabla</x-slot>

                    <div
                        id="campaign-columns"
                        class="flex min-h-[72px] flex-wrap content-start gap-2 rounded-xl border-2 border-dashed border-gray-300 p-3 dark:border-white/15"
                    >
                        @forelse ($this->selectedFields() as $field)
                            <div
                                data-field="{{ $field->key }}"
                                wire:key="column-{{ $field->key }}"
                                class="flex cursor-grab items-center gap-2 rounded-lg bg-primary-50 px-3 py-2 text-sm font-medium text-primary-700 shadow-sm dark:bg-primary-500/10 dark:text-primary-300"
                            >
                                <span class="text-primary-400">⠿</span>
                                <span>{{ $field->label }}</span>
                                <button
                                    type="button"
                                    wire:click="removeColumn('{{ $field->key }}')"
                                    class="rounded p-0.5 text-primary-400 transition hover:bg-primary-100 hover:text-danger-600 dark:hover:bg-primary-500/20"
                                    title="Quitar columna"
                                >
                                    &times;
                                </button>
                            </div>
                        @empty
                            <p class="self-center px-2 text-sm text-gray-500 dark:text-gray-400">
                                Arrastra campos aquí para construir la tabla.
                            </p>
                        @endforelse
                    </div>
                </x-filament::section>

                <x-filament::section>
                    <x-slot name="heading">Condiciones</x-slot>

                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="text-sm text-gray-600 dark:text-gray-300">Coincidir</span>
                            <select
                                wire:model.live="filtersMatch"
                                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 dark:border-white/10 dark:bg-white/5 dark:text-white"
                            >
                                <option value="all">Todas las condiciones (Y)</option>
                                <option value="any">Cualquiera de las condiciones (O)</option>
                            </select>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <x-filament::button wire:click="addRule" size="sm" color="gray" icon="tabler-plus">
                                Condición
                            </x-filament::button>
                            <x-filament::button wire:click="addGroup" size="sm" color="gray" icon="tabler-plus">
                                Grupo O
                            </x-filament::button>
                        </div>
                    </div>

                    @php
                        $filterFields = $this->groupedFilterFields();
                    @endphp

                    <div class="space-y-3">
                        @forelse ($filters as $index => $filter)
                            @if (($filter['type'] ?? 'rule') === 'group')
                                <div wire:key="group-{{ $index }}" class="rounded-xl border border-amber-200 bg-amber-50/50 p-3 dark:border-amber-500/20 dark:bg-amber-500/5">
                                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold uppercase tracking-wide text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                                Grupo
                                            </span>
                                            <select
                                                wire:model.live="filters.{{ $index }}.match"
                                                class="rounded-lg border border-gray-300 bg-white px-2 py-1 text-sm text-gray-900 shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-white"
                                            >
                                                <option value="any">Cualquiera (O)</option>
                                                <option value="all">Todas (Y)</option>
                                            </select>
                                        </div>

                                        <button
                                            type="button"
                                            wire:click="removeFilter({{ $index }})"
                                            class="text-sm text-gray-500 hover:text-danger-600"
                                        >
                                            Quitar grupo
                                        </button>
                                    </div>

                                    <div class="space-y-2">
                                        @foreach ($filter['rules'] ?? [] as $ruleIndex => $rule)
                                            @include('filament.pages.partials.campaign-rule', [
                                                'index' => $index,
                                                'ruleIndex' => $ruleIndex,
                                                'rule' => $rule,
                                                'fields' => $filterFields,
                                            ])
                                        @endforeach

                                        <button
                                            type="button"
                                            wire:click="addRuleToGroup({{ $index }})"
                                            class="text-sm font-medium text-primary-600 hover:underline dark:text-primary-400"
                                        >
                                            + Añadir condición al grupo
                                        </button>
                                    </div>
                                </div>
                            @else
                                @include('filament.pages.partials.campaign-rule', [
                                    'index' => $index,
                                    'ruleIndex' => null,
                                    'rule' => $filter,
                                    'fields' => $filterFields,
                                ])
                            @endif
                        @empty
                            <p class="rounded-lg border border-dashed border-gray-300 p-4 text-sm text-gray-500 dark:border-white/15 dark:text-gray-400">
                                Sin condiciones: se muestran todos los registros de la base elegida.
                            </p>
                        @endforelse
                    </div>
                </x-filament::section>

                <x-filament::section>
                    <x-slot name="heading">Vista previa</x-slot>

                    @php
                        $fields = $this->selectedFields();
                        $rows = $this->previewRows();
                    @endphp

                    @if ($fields === [])
                        <p class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500 dark:border-white/15 dark:text-gray-400">
                            Añade al menos una columna para ver la vista previa.
                        </p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-white/10">
                                <thead>
                                    <tr>
                                        @foreach ($fields as $field)
                                            <th class="whitespace-nowrap px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                                <button
                                                    type="button"
                                                    @if ($field->isSortable()) wire:click="sortBy('{{ $field->key }}')" @endif
                                                    class="inline-flex items-center gap-1 {{ $field->isSortable() ? 'hover:text-primary-600 dark:hover:text-primary-400' : 'cursor-default' }}"
                                                >
                                                    {{ $field->label }}
                                                    @if ($sortField === $field->key)
                                                        <span>{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                                    @endif
                                                </button>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                    @forelse ($rows as $row)
                                        <tr wire:key="preview-row-{{ $row->getKey() }}" class="hover:bg-gray-50 dark:hover:bg-white/5">
                                            @foreach ($fields as $field)
                                                <td class="max-w-xs truncate px-3 py-2 text-gray-700 dark:text-gray-200" title="{{ $field->display($row) }}">
                                                    {{ $field->display($row) }}
                                                </td>
                                            @endforeach
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ count($fields) }}" class="px-3 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                                No hay resultados con estas condiciones.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                            Mostrando {{ $rows->count() }} de {{ $this->totalRows() }} filas. La exportación incluye todas las filas que cumplen las condiciones.
                        </p>
                    @endif
                </x-filament::section>
            </div>
        </div>
    </div>
</x-filament-panels::page>
