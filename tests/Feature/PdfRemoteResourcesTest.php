<?php

use App\Models\Beneficiary;
use App\Models\MonthlyReport;
use App\Models\Record;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

it('deshabilita la carga de recursos remotos en dompdf por defecto', function () {
    expect(config('laravel-pdf.dompdf.is_remote_enabled'))->toBeFalse();
});

it('sanea el HTML del comunicado mensual antes de imprimirlo', function () {
    $record = MonthlyReport::query()->create([
        'month' => 1,
        'year' => 2026,
        'message' => '<p>Texto</p><script>alert(1)</script><img src="x" onerror="alert(2)">',
    ]);

    $html = view('pdf.monthly-report', ['record' => $record])->render();

    expect($html)->not->toContain('<script>')
        ->and($html)->not->toContain('onerror');
});

it('sanea la incidencia del historial antes de imprimirla', function () {
    $volunteer = \App\Models\Volunteer::query()->create(['name' => 'Voluntario incidencia']);

    $beneficiary = Beneficiary::query()->create([
        'name' => 'Beneficiaria incidencia',
        'dni' => 'DOC-'.uniqid(),
        'state' => 'Activo',
        'volunteer_id' => $volunteer->getKey(),
    ]);

    Record::query()->create([
        'date' => now()->toDateString(),
        'beneficiary_id' => $beneficiary->getKey(),
        'incident' => '<p>Incidencia</p><script>alert(1)</script><img src="x" onerror="alert(2)">',
    ]);

    $html = view('pdf.intervention', ['record' => $beneficiary->fresh()])->render();

    expect($html)->not->toContain('<script>')
        ->and($html)->not->toContain('onerror')
        ->and($html)->toContain('Incidencia');
});
