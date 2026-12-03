<?php

namespace App\Exports;

use App\Reports\CampaignField;
use App\Reports\CampaignQuery;
use App\Reports\CampaignSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class CampaignExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithTitle
{
    /**
     * @param  array<int, string>  $columnKeys
     * @param  array<int, array<string, mixed>>  $filters
     */
    public function __construct(
        protected CampaignSource $source,
        protected array $columnKeys,
        protected array $filters,
        protected string $match,
        protected string $title,
    ) {}

    public function query(): Builder
    {
        return CampaignQuery::build($this->source, $this->columnKeys, $this->filters, $this->match);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return array_map(fn (CampaignField $field): string => $field->label, $this->fields());
    }

    /**
     * @param  mixed  $row
     * @return array<int, mixed>
     */
    public function map($row): array
    {
        return array_map(fn (CampaignField $field): mixed => $field->excelValue($row), $this->fields());
    }

    public function title(): string
    {
        $title = Str::limit($this->title, 31, '');

        return str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $title) ?: 'Campaña';
    }

    /**
     * @return array<int, CampaignField>
     */
    private function fields(): array
    {
        $fields = [];

        foreach ($this->columnKeys as $key) {
            $field = $this->source->field($key);

            if ($field && $field->displayable) {
                $fields[] = $field;
            }
        }

        return $fields;
    }
}
