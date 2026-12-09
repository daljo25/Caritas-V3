<?php

use App\Filament\Resources\AidResource\Pages\EditAid;
use App\Models\Aid;
use App\Models\Beneficiary;
use App\Models\Family;
use App\Models\Record;
use App\Models\User;
use App\Reports\JobPlanData;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;

uses(DatabaseTransactions::class);

/**
 * @return array<string, mixed>
 */
function planBeneficiary(array $attributes = []): Beneficiary
{
    return Beneficiary::query()->create(array_merge([
        'name' => 'Titular de prueba',
        'nationality' => 'ES',
        'dni' => '12345678Z',
        'birth_date' => now()->subYears(40)->toDateString(),
        'incomes' => 1000,
        'light' => 100,
        'water' => 50,
        'rent' => 400,
        'community' => 50,
        'others' => 50,
        'social_assistance_name' => 'Servicios Sociales',
        'ivl_alta_date' => '2026-01-01',
        'ivl_baja_date' => null,
    ], $attributes));
}

/**
 * @return array<string, mixed>
 */
function planAid(Beneficiary $beneficiary, array $attributes = []): Aid
{
    return Aid::query()->create(array_merge([
        'type' => 'Alimentación e higiene',
        'paid_by' => 'Diocesana',
        'start_date' => '2026-01-15',
        'beneficiary_id' => $beneficiary->getKey(),
    ], $attributes));
}

it('calcula los datos familiares, económicos y de prestaciones', function () {
    $titular = planBeneficiary(['sepe_state' => true, 'cdp_state' => true]);

    Family::query()->create([
        'name' => 'Familiar adulto que trabaja',
        'birth_date' => now()->subYears(20)->toDateString(),
        'ivl_alta_date' => '2026-01-01',
        'ivl_baja_date' => null,
        'beneficiary_id' => $titular->getKey(),
    ]);

    Family::query()->create([
        'name' => 'Familiar adulto que ya no trabaja',
        'birth_date' => now()->subYears(30)->toDateString(),
        'ivl_alta_date' => '2025-01-01',
        'ivl_baja_date' => '2025-12-31',
        'beneficiary_id' => $titular->getKey(),
    ]);

    Family::query()->create([
        'name' => 'Familiar menor',
        'birth_date' => now()->subYears(10)->toDateString(),
        'beneficiary_id' => $titular->getKey(),
    ]);

    $record = Record::query()->create([
        'date' => '2026-01-15',
        'incident' => '<p>Entrega de alimentos</p>',
        'beneficiary_id' => $titular->getKey(),
    ]);

    Record::query()->create([
        'date' => '2026-02-20',
        'incident' => '<p>Seguimiento que no debe salir</p>',
        'beneficiary_id' => $titular->getKey(),
    ]);

    $data = JobPlanData::make(planAid($titular), [
        'records' => [$record->getKey()],
        'actions' => ['documentation', 'basicNeeds'],
        'coordination' => 'Servicios Sociales',
        'followUp' => 'Texto manual',
    ]);

    expect($data['adults'])->toBe(3)
        ->and($data['minors'])->toBe(1)
        ->and($data['incomeAdults'])->toBe(2)
        ->and($data['regular'])->toBeFalse()
        ->and($data['irregular'])->toBeFalse()
        ->and($data['totalIncome'])->toBe('1.000,00')
        ->and($data['totalExpenses'])->toBe('650,00')
        ->and($data['balance'])->toBe('350,00')
        ->and($data['socialServices'])->toBeTrue()
        ->and($data['benefits'])->toBe('Desempleo, Pensión')
        ->and($data['observations'])->toContain('15-01-2026: Entrega de alimentos')
        ->and($data['observations'])->not->toContain('Seguimiento que no debe salir')
        ->and($data['actionDocumentation'])->toBeTrue()
        ->and($data['actionBasicNeeds'])->toBeTrue()
        ->and($data['actionTraining'])->toBeFalse()
        ->and($data['coordination'])->toBe('Servicios Sociales')
        ->and($data['followUp'])->toBe('Texto manual');
});

it('usa el nombre guardado de cada prestación', function () {
    $titular = planBeneficiary([
        'rmv_state' => true,
        'sepe_state' => true,
        'sepe_benefit_name' => 'Subsidio por desempleo',
        'cdp_state' => true,
        'cdp_benefit_name' => 'Pensión de viudedad',
    ]);

    expect(JobPlanData::make(planAid($titular))['benefits'])
        ->toBe('I.M.V., Subsidio por desempleo, Pensión de viudedad');
});

it('no marca la situación administrativa a los españoles y distingue NIE de irregular', function () {
    $espanol = planBeneficiary(['nationality' => 'ES', 'dni' => '12345678Z']);
    $nie = planBeneficiary(['nationality' => 'MA', 'dni' => 'Z1234567A']);
    $sinNie = planBeneficiary(['nationality' => 'MA', 'dni' => '87654321X']);

    $espanolData = JobPlanData::make(planAid($espanol));
    $nieData = JobPlanData::make(planAid($nie));
    $sinNieData = JobPlanData::make(planAid($sinNie));

    expect($espanolData['regular'])->toBeFalse()
        ->and($espanolData['irregular'])->toBeFalse()
        ->and($nieData['regular'])->toBeTrue()
        ->and($nieData['irregular'])->toBeFalse()
        ->and($sinNieData['regular'])->toBeFalse()
        ->and($sinNieData['irregular'])->toBeTrue();
});

it('escribe la ayuda concedida solo cuando la paga la diócesis', function () {
    $titular = planBeneficiary();

    expect(JobPlanData::make(planAid($titular))['followUp'])
        ->toBe('Se le concede ayuda de Alimentación e higiene.')
        ->and(JobPlanData::make(planAid($titular, ['paid_by' => 'Parroquial']))['followUp'])
        ->toBe('')
        ->and(JobPlanData::make(planAid($titular, [
            'type' => 'Otras Necesidades Básicas',
            'type_detail' => 'Alquiler',
        ]))['followUp'])
        ->toBe('Se le concede ayuda de Otras Necesidades Básicas (Alquiler).');
});

it('incluye todos los registros si no se filtra y ninguno si la lista está vacía', function () {
    $titular = planBeneficiary();

    Record::query()->create([
        'date' => '2026-01-15',
        'incident' => '<p>Primero</p>',
        'beneficiary_id' => $titular->getKey(),
    ]);

    Record::query()->create([
        'date' => '2026-02-20',
        'incident' => '<p>Segundo</p>',
        'beneficiary_id' => $titular->getKey(),
    ]);

    expect(JobPlanData::make(planAid($titular))['observations'])
        ->toContain('Primero')
        ->toContain('Segundo')
        ->and(JobPlanData::make(planAid($titular), ['records' => []])['observations'])
        ->toBe('');
});

it('muestra las acciones y el historial en el modal', function () {
    $this->actingAs(new User);

    $titular = planBeneficiary();

    Record::query()->create([
        'date' => '2026-01-15',
        'incident' => '<p>Entrega de alimentos</p>',
        'beneficiary_id' => $titular->getKey(),
    ]);

    $aid = planAid($titular);

    Livewire::test(EditAid::class, ['record' => $aid->getRouteKey()])
        ->mountAction('jobPlan')
        ->assertActionMounted('jobPlan')
        ->assertSchemaStateSet([
            'followUp' => 'Se le concede ayuda de Alimentación e higiene.',
        ]);
});

it('genera el plan de trabajo desde la edición de la ayuda', function () {
    $this->actingAs(new User);

    $titular = planBeneficiary();
    $aid = planAid($titular);

    $component = Livewire::test(EditAid::class, ['record' => $aid->getRouteKey()]);
    $component->callAction('jobPlan', [
        'records' => [],
        'actionsOne' => ['documentation'],
        'actionsTwo' => ['coordination'],
        'coordination' => 'Servicios Sociales',
    ]);

    expect($component->instance()->getMountedAction()?->getName())->toBe('jobPlanPreview')
        ->and($component->instance()->jobPlanActions)->toBe(['documentation', 'coordination'])
        ->and($component->instance()->jobPlanCoordination)->toBe('Servicios Sociales');
});
