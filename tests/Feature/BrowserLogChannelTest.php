<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

it('rota el log de la consola del navegador y fuerza una línea por registro', function () {
    $channel = config('logging.channels.browser');

    expect($channel['driver'])->toBe('daily')
        ->and($channel['formatter'])->toBe(\App\Support\Logging\SingleLineFormatter::class)
        ->and($channel['days'])->toBeInt();
});
