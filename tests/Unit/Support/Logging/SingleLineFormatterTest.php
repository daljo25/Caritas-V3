<?php

use App\Support\Logging\SingleLineFormatter;
use Monolog\Level;
use Monolog\LogRecord;

it('formatea un registro con saltos de línea en una sola línea física', function () {
    $record = new LogRecord(
        datetime: new DateTimeImmutable('2026-12-10 00:00:00'),
        channel: 'browser',
        level: Level::Error,
        message: "ok\n[2026-12-10 00:00:00] local.ERROR: FORGED entry",
        context: [],
    );

    $line = (new SingleLineFormatter)->format($record);

    expect(substr_count($line, "\n"))->toBe(1)
        ->and($line)->toEndWith("\n")
        ->and($line)->toContain('\\n');
});
