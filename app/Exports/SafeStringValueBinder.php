<?php

namespace App\Exports;

use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

/**
 * Binds free-text database values as inert strings.
 *
 * PhpSpreadsheet's default binder turns a value starting with "=" into a
 * formula cell, so operator-entered text could execute in the spreadsheet of
 * whoever opens the export. Values that start with a formula trigger are
 * written explicitly as text instead.
 */
class SafeStringValueBinder extends DefaultValueBinder
{
    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value) && $value !== '' && str_contains('=+-@', $value[0])) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
