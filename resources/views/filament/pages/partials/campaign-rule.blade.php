@php
    $path = $ruleIndex === null ? (string) $index : $index.'.rules.'.$ruleIndex;
    $flatFields = [];

    foreach ($fields as $groupFields) {
        $flatFields += $groupFields;
    }

    $field = $flatFields[$rule['field'] ?? ''] ?? null;
    $operator = $rule['operator'] ?? null;
    $value = $rule['value'] ?? null;
    $operators = $field ? \App\Reports\CampaignFieldCatalog::operators($field->type) : [];
    $inputClass = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 dark:border-white/10 dark:bg-white/5 dark:text-white';
@endphp

<div wire:key="rule-{{ $path }}" class="grid grid-cols-1 gap-2 rounded-lg border border-gray-200 bg-gray-50 p-3 md:grid-cols-[minmax(0,2fr)_minmax(0,1.4fr)_minmax(0,2fr)_auto] dark:border-white/10 dark:bg-white/5">
    <select wire:model.live="filters.{{ $path }}.field" class="{{ $inputClass }}">
        @foreach ($fields as $group => $groupFields)
            <optgroup label="{{ $group }}">
                @foreach ($groupFields as $key => $option)
                    <option value="{{ $key }}">{{ $option->label }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>

    <select wire:model.live="filters.{{ $path }}.operator" class="{{ $inputClass }}">
        @foreach ($operators as $operatorKey => $operatorLabel)
            <option value="{{ $operatorKey }}">{{ $operatorLabel }}</option>
        @endforeach
    </select>

    <div>
        @if (in_array($operator, ['is_empty', 'is_not_empty', 'is_true', 'is_false'], true))
            <span class="block px-1 py-2 text-sm text-gray-500">—</span>
        @elseif ($operator === 'between')
            <div class="flex gap-2">
                <input
                    type="{{ $field?->type === 'date' ? 'date' : 'number' }}"
                    @if ($field?->type !== 'date') step="any" @endif
                    wire:model.live="filters.{{ $path }}.value.0"
                    class="{{ $inputClass }}"
                    placeholder="Desde"
                >
                <input
                    type="{{ $field?->type === 'date' ? 'date' : 'number' }}"
                    @if ($field?->type !== 'date') step="any" @endif
                    wire:model.live="filters.{{ $path }}.value.1"
                    class="{{ $inputClass }}"
                    placeholder="Hasta"
                >
            </div>
        @elseif ($field?->type === 'date')
            <input type="date" wire:model.live="filters.{{ $path }}.value" class="{{ $inputClass }}">
        @elseif (in_array($field?->type, ['number', 'age', 'money'], true))
            <input type="number" step="any" wire:model.live="filters.{{ $path }}.value" class="{{ $inputClass }}">
        @elseif ($field?->type === 'select')
            <select wire:model.live="filters.{{ $path }}.value" class="{{ $inputClass }}">
                <option value="">—</option>
                @foreach ($field->options as $optionKey => $optionLabel)
                    <option value="{{ $optionKey }}">{{ $optionLabel }}</option>
                @endforeach
            </select>
        @else
            <input type="text" wire:model.live.debounce.500ms="filters.{{ $path }}.value" class="{{ $inputClass }}">
        @endif
    </div>

    <button
        type="button"
        @if ($ruleIndex === null)
            wire:click="removeFilter({{ $index }})"
        @else
            wire:click="removeRuleFromGroup({{ $index }}, {{ $ruleIndex }})"
        @endif
        class="self-center rounded-lg p-2 text-gray-400 transition hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10"
        title="Quitar condición"
    >
        &times;
    </button>
</div>
