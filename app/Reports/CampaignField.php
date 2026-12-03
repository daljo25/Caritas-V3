<?php

namespace App\Reports;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

final class CampaignField
{
    /**
     * @param  array<string, string>  $options
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $group,
        public string $type = 'text',
        public array $options = [],
        public ?string $relation = null,
        public ?string $column = null,
        public ?string $ageFrom = null,
        public ?string $countRelation = null,
        public ?string $aggregate = null,
        public bool $displayable = true,
        public bool $filterable = true,
        public bool $sortable = true,
    ) {}

    public function isAge(): bool
    {
        return $this->type === 'age';
    }

    public function isCount(): bool
    {
        return $this->countRelation !== null;
    }

    public function isAggregate(): bool
    {
        return $this->aggregate !== null;
    }

    public function attribute(): string
    {
        if ($this->isCount()) {
            return (string) str($this->countRelation)->replace('.', '_')->snake()->append('_count');
        }

        if ($this->isAggregate()) {
            [$function, $column] = explode(':', $this->aggregate, 2);

            return (string) str($this->relation)->replace('.', '_')->snake()->append('_'.$function.'_'.$column);
        }

        return $this->column ?? $this->key;
    }

    public function value(Model $row): mixed
    {
        if ($this->isCount() || $this->isAggregate()) {
            return $row->getAttribute($this->attribute());
        }

        $target = $row;

        if ($this->relation !== null) {
            $target = data_get($row, $this->relation);

            if (! $target instanceof Model) {
                return null;
            }
        }

        $attribute = $this->ageFrom ?? $this->column ?? $this->key;
        $value = $target->getAttribute($attribute);

        if ($this->isAge()) {
            return $value ? Carbon::parse($value)->age : null;
        }

        return $value;
    }

    public function display(Model $row): string
    {
        return $this->format($this->value($row));
    }

    /**
     * Valor pensado para una hoja de cálculo: los importes y números se
     * mantienen numéricos para que se puedan sumar en Excel.
     */
    public function excelValue(Model $row): mixed
    {
        $value = $this->value($row);

        if ($value === null || $value === '') {
            return null;
        }

        return match ($this->type) {
            'date' => Carbon::parse($value)->format('d-m-Y'),
            'money', 'number' => is_numeric($value) ? $value + 0 : (string) $value,
            'age' => is_numeric($value) ? (int) $value : null,
            'boolean' => $value ? 'Sí' : 'No',
            'select' => $this->options[$value] ?? (string) $value,
            default => (string) $value,
        };
    }

    public function format(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return match ($this->type) {
            'date' => Carbon::parse($value)->format('d-m-Y'),
            'money' => number_format((float) $value, 2, ',', '.').' €',
            'number', 'age' => (string) $value,
            'boolean' => $value ? 'Sí' : 'No',
            'select' => $this->options[$value] ?? (string) $value,
            default => (string) $value,
        };
    }

    public function isSortable(): bool
    {
        return $this->sortable && ! $this->isAge() && ! $this->isCount() && ! $this->isAggregate() && $this->relation === null;
    }
}
