<?php

namespace App\Support\Logging;

use Monolog\Formatter\LineFormatter;
use Monolog\LogRecord;

/**
 * Formatter for operator-visible logs (Boost browser console capture).
 *
 * Laravel's default LineFormatter keeps inline line breaks, so one caller
 * string containing "\n" can forge extra log records. This formatter escapes
 * CR/LF instead, so one record always stays on one physical line.
 */
class SingleLineFormatter extends LineFormatter
{
    public function __construct(?string $format = null, ?string $dateFormat = null)
    {
        parent::__construct($format, $dateFormat, false, true, true);
    }

    public function format(LogRecord $record): string
    {
        $message = str_replace(["\r\n", "\r", "\n"], '\\n', (string) $record->message);

        return parent::format($record->with(message: $message));
    }
}
