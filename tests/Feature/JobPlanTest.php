<?php

it('renderiza el plan de trabajo con los datos y las casillas', function () {
    $html = view('pdf.job-plan', [
        'name' => 'María García López',
        'dni' => '12345678Z',
        'adults' => '2',
        'minors' => '3',
        'regular' => true,
        'irregular' => false,
        'actionDocumentation' => true,
    ])->render();

    expect($html)
        ->toContain('PLAN DE TRABAJO')
        ->toContain('María García López')
        ->toContain('12345678Z')
        ->toContain('Datos de realidad familiar')
        ->toContain('square-x.webp')
        ->toContain('square.webp');
});
