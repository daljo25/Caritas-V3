<?php

namespace App\Reports;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

final class CampaignQuery
{
    /**
     * @param  array<int, string>  $columnKeys
     * @param  array<int, array<string, mixed>>  $filters
     */
    public static function build(
        CampaignSource $source,
        array $columnKeys,
        array $filters = [],
        string $match = 'all',
        ?string $sortField = null,
        string $sortDirection = 'asc',
    ): Builder {
        $query = $source->query();

        self::applyEagerLoads($query, $source, $columnKeys);
        self::applyRules($query, $filters, $match, $source);
        self::applyOrder($query, $source, $sortField, $sortDirection);

        return $query;
    }

    /**
     * @param  array<int, string>  $columnKeys
     */
    private static function applyEagerLoads(Builder $query, CampaignSource $source, array $columnKeys): void
    {
        $relations = [];
        $counts = [];
        $aggregates = [];

        foreach ($columnKeys as $key) {
            $field = $source->field($key);

            if (! $field) {
                continue;
            }

            if ($field->isCount()) {
                $counts[] = $field->countRelation;

                continue;
            }

            if ($field->isAggregate()) {
                $aggregates[] = [$field->aggregate, $field->relation];

                continue;
            }

            if ($field->relation !== null) {
                $relations[] = $field->relation;
            }
        }

        if ($relations !== []) {
            $query->with(array_values(array_unique($relations)));
        }

        foreach (array_unique($counts) as $relation) {
            $query->withCount($relation);
        }

        foreach ($aggregates as [$aggregate, $relation]) {
            [$function, $column] = explode(':', $aggregate, 2);

            match ($function) {
                'max' => $query->withMax($relation, $column),
                'min' => $query->withMin($relation, $column),
                'sum' => $query->withSum($relation, $column),
                'avg' => $query->withAvg($relation, $column),
                default => null,
            };
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rules
     */
    public static function applyRules(Builder $query, array $rules, string $match, CampaignSource $source, int $depth = 0): void
    {
        if ($depth > 3 || count($rules) > 50) {
            throw new \InvalidArgumentException('El conjunto de filtros de la campaña supera el tamaño o la profundidad permitidos.');
        }

        $match = $match === 'any' ? 'any' : 'all';
        $isFirst = true;

        foreach ($rules as $rule) {
            if (! is_array($rule)) {
                continue;
            }

            $callback = function (Builder $query) use ($rule, $source, $depth): void {
                if (($rule['type'] ?? 'rule') === 'group') {
                    self::applyRules($query, $rule['rules'] ?? [], $rule['match'] ?? 'all', $source, $depth + 1);

                    return;
                }

                self::applyRule($query, $rule, $source);
            };

            if ($isFirst) {
                $query->where($callback);
            } elseif ($match === 'any') {
                $query->orWhere($callback);
            } else {
                $query->where($callback);
            }

            $isFirst = false;
        }
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    private static function applyRule(Builder $query, array $rule, CampaignSource $source): void
    {
        $field = $source->field((string) ($rule['field'] ?? ''));

        if (! $field || ! $field->filterable) {
            return;
        }

        $operator = (string) ($rule['operator'] ?? CampaignFieldCatalog::defaultOperator($field));
        $value = $rule['value'] ?? null;

        if ($field->isAggregate()) {
            return;
        }

        if ($field->isCount()) {
            self::applyCountRule($query, $field, $operator, $value);

            return;
        }

        if ($field->relation !== null) {
            $query->whereHas($field->relation, function (Builder $query) use ($field, $operator, $value): void {
                self::applyColumnRule($query, $field, $operator, $value);
            });

            return;
        }

        self::applyColumnRule($query, $field, $operator, $value);
    }

    private static function applyColumnRule(Builder $query, CampaignField $field, string $operator, mixed $value): void
    {
        if ($field->isAge()) {
            self::applyAgeRule($query, $field, $operator, $value);

            return;
        }

        $column = $field->column ?? $field->key;
        $isDate = $field->type === 'date';
        $isNumeric = in_array($field->type, ['number', 'money'], true);

        if ($operator === 'between') {
            $values = is_array($value) ? array_values($value) : [$value, null];
            $from = $values[0] ?? null;
            $to = $values[1] ?? null;

            if ($isDate) {
                $from = self::dateValue($from);
                $to = self::dateValue($to);
            } elseif ($isNumeric) {
                $from = is_numeric($from) ? $from + 0 : null;
                $to = is_numeric($to) ? $to + 0 : null;
            }

            if ($from !== null && $to !== null) {
                $query->whereBetween($column, [$from, $to]);
            } elseif ($from !== null) {
                $query->where($column, '>=', $from);
            } elseif ($to !== null) {
                $query->where($column, '<=', $to);
            }

            return;
        }

        if ($isDate) {
            $value = self::dateValue($value);
        } elseif ($isNumeric) {
            $value = is_numeric($value) ? $value + 0 : null;
        } else {
            $value = is_scalar($value) ? (string) $value : $value;
        }

        if (in_array($operator, ['is_empty', 'is_not_empty'], true)) {
            $query->where(function (Builder $query) use ($column, $operator): void {
                if ($operator === 'is_empty') {
                    $query->whereNull($column)->orWhere($column, '');

                    return;
                }

                $query->whereNotNull($column)->where($column, '!=', '');
            });

            return;
        }

        if (in_array($operator, ['is_true', 'is_false'], true)) {
            $query->where($column, $operator === 'is_true');

            return;
        }

        if ($value === null || $value === '') {
            return;
        }

        match ($operator) {
            'equals' => $isDate ? $query->whereDate($column, $value) : $query->where($column, '=', $value),
            'not_equals' => $isDate ? $query->whereDate($column, '!=', $value) : $query->where($column, '!=', $value),
            'contains' => $query->where($column, 'like', '%'.$value.'%'),
            'starts_with' => $query->where($column, 'like', $value.'%'),
            'ends_with' => $query->where($column, 'like', '%'.$value),
            'gt' => $query->where($column, '>', $value),
            'gte' => $query->where($column, '>=', $value),
            'lt' => $query->where($column, '<', $value),
            'lte' => $query->where($column, '<=', $value),
            'before' => $query->whereDate($column, '<', $value),
            'after' => $query->whereDate($column, '>', $value),
            default => null,
        };
    }

    private static function applyAgeRule(Builder $query, CampaignField $field, string $operator, mixed $value): void
    {
        $column = $field->ageFrom;

        if (! $column) {
            return;
        }

        if ($operator === 'is_empty') {
            $query->whereNull($column);

            return;
        }

        if ($operator === 'is_not_empty') {
            $query->whereNotNull($column);

            return;
        }

        if ($operator === 'between') {
            $values = is_array($value) ? array_values($value) : [null, null];
            $min = is_numeric($values[0] ?? null) ? (int) $values[0] : null;
            $max = is_numeric($values[1] ?? null) ? (int) $values[1] : null;

            if ($min === null || $max === null) {
                return;
            }

            if ($min > $max) {
                [$min, $max] = [$max, $min];
            }

            $query
                ->whereDate($column, '<=', self::birthDateForAge($min))
                ->whereDate($column, '>', self::birthDateForAge($max + 1));

            return;
        }

        if (! is_numeric($value)) {
            return;
        }

        $age = (int) $value;

        match ($operator) {
            'equals' => $query
                ->whereDate($column, '<=', self::birthDateForAge($age))
                ->whereDate($column, '>', self::birthDateForAge($age + 1)),
            'lt' => $query->whereDate($column, '>', self::birthDateForAge($age)),
            'lte' => $query->whereDate($column, '>', self::birthDateForAge($age + 1)),
            'gt' => $query->whereDate($column, '<', self::birthDateForAge($age + 1)),
            'gte' => $query->whereDate($column, '<=', self::birthDateForAge($age)),
            default => null,
        };
    }

    private static function applyCountRule(Builder $query, CampaignField $field, string $operator, mixed $value): void
    {
        $relation = $field->countRelation;
        $count = is_numeric($value) ? (int) $value : null;

        if ($operator === 'is_empty') {
            $query->doesntHave($relation);

            return;
        }

        if ($operator === 'is_not_empty') {
            $query->has($relation);

            return;
        }

        if ($count === null) {
            return;
        }

        if ($operator === 'equals' && $count === 0) {
            $query->doesntHave($relation);

            return;
        }

        if ($operator === 'not_equals' && $count === 0) {
            $query->has($relation);

            return;
        }

        $sqlOperator = match ($operator) {
            'equals' => '=',
            'not_equals' => '!=',
            'gt' => '>',
            'gte' => '>=',
            'lt' => '<',
            'lte' => '<=',
            default => null,
        };

        if ($sqlOperator === null) {
            return;
        }

        $query->has($relation, $sqlOperator, $count);
    }

    private static function dateValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private static function birthDateForAge(int $age): string
    {
        return now()->startOfDay()->subYears($age)->toDateString();
    }

    private static function applyOrder(Builder $query, CampaignSource $source, ?string $sortField, string $sortDirection): void
    {
        $field = $sortField ? $source->field($sortField) : null;

        if ($field && $field->isSortable()) {
            $query->orderBy($field->column ?? $field->key, $sortDirection === 'desc' ? 'desc' : 'asc');
        } else {
            [$column, $direction] = $source->defaultOrder();
            $query->orderBy($column, $direction);
        }

        // Tie-breaker: chunked exports page with LIMIT/OFFSET and need a
        // deterministic, unique order or rows can repeat or be skipped.
        $query->orderBy($source->query()->getModel()->getQualifiedKeyName(), 'asc');
    }
}
