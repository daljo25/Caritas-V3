<?php

use App\Models\Attendance;
use App\Models\Beneficiary;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

it('asigna un número de certificado distinto a cada asistencia', function () {
    $beneficiary = Beneficiary::query()->create(['name' => 'Beneficiaria certificados']);

    $first = Attendance::query()->create([
        'beneficiary_id' => $beneficiary->getKey(),
        'attendance_date' => now()->toDateString(),
        'attendance_time' => '10:00',
    ]);

    $second = Attendance::query()->create([
        'beneficiary_id' => $beneficiary->getKey(),
        'attendance_date' => now()->toDateString(),
        'attendance_time' => '11:00',
    ]);

    expect($second->certificate_number)->not->toBe($first->certificate_number);
});

it('no reutiliza el número de un certificado borrado', function () {
    $beneficiary = Beneficiary::query()->create(['name' => 'Beneficiaria borrado']);

    $first = Attendance::query()->create([
        'beneficiary_id' => $beneficiary->getKey(),
        'attendance_date' => now()->toDateString(),
        'attendance_time' => '10:00',
    ]);

    $issued = $first->certificate_number;
    $first->delete();

    $second = Attendance::query()->create([
        'beneficiary_id' => $beneficiary->getKey(),
        'attendance_date' => now()->toDateString(),
        'attendance_time' => '11:00',
    ]);

    expect($second->certificate_number)->not->toBe($issued);
});

it('rechaza un número de certificado duplicado a nivel de base de datos', function () {
    $beneficiary = Beneficiary::query()->create(['name' => 'Beneficiaria duplicado']);

    $attendance = Attendance::query()->create([
        'beneficiary_id' => $beneficiary->getKey(),
        'attendance_date' => now()->toDateString(),
        'attendance_time' => '10:00',
    ]);

    expect(fn () => Attendance::query()->create([
        'certificate_number' => $attendance->certificate_number,
        'beneficiary_id' => $beneficiary->getKey(),
        'attendance_date' => now()->toDateString(),
        'attendance_time' => '11:00',
    ]))->toThrow(QueryException::class);
});
