<?php

use App\Filament\Pages\CampaignBuilder;
use App\Filament\Resources\CampaignResource\Pages\ListCampaigns;
use App\Models\Aid;
use App\Models\Beneficiary;
use App\Models\Campaign;
use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(DatabaseTransactions::class);

function makeCampaign(array $attributes = []): Campaign
{
    return Campaign::query()->create(array_merge([
        'name' => 'Campaña de prueba',
        'source' => 'beneficiaries',
        'columns' => ['name'],
        'filters' => [],
        'filters_match' => 'all',
    ], $attributes));
}

it('crea una campaña y abre el constructor', function () {
    $this->actingAs(new User);

    Livewire::test(ListCampaigns::class)
        ->callAction('create', [
            'name' => 'Campaña de Reyes 2026',
            'description' => 'Niños menores de 14 años',
            'source' => 'families',
        ])
        ->assertHasNoActionErrors();

    $campaign = Campaign::query()->where('name', 'Campaña de Reyes 2026')->firstOrFail();

    expect($campaign->source)->toBe('families')
        ->and($campaign->columns)->toBe([])
        ->and($campaign->filters)->toBe([]);
});

it('abre el constructor desde la ruta de la campaña', function () {
    $this->actingAs(User::factory()->create());

    $campaign = makeCampaign();

    $this->get(CampaignBuilder::getUrl(['campaign' => $campaign]))
        ->assertOk()
        ->assertSee('Campos disponibles')
        ->assertSee('Vista previa');
});

it('guarda las columnas y condiciones del constructor', function () {
    $this->actingAs(new User);

    $campaign = makeCampaign();

    Livewire::test(CampaignBuilder::class, ['campaign' => $campaign])
        ->assertOk()
        ->call('addColumn', 'name')
        ->call('addColumn', 'age')
        ->call('addRule')
        ->set('filters.0.field', 'family.age')
        ->set('filters.0.operator', 'lt')
        ->set('filters.0.value', 14)
        ->call('save')
        ->assertHasNoErrors();

    $campaign->refresh();

    expect($campaign->columns)->toBe(['name', 'age'])
        ->and($campaign->filters)->toHaveCount(1)
        ->and($campaign->filters[0]['field'])->toBe('family.age')
        ->and($campaign->filters[0]['operator'])->toBe('lt')
        ->and((int) $campaign->filters[0]['value'])->toBe(14);
});

it('guarda un grupo de condiciones con Y/O', function () {
    $this->actingAs(new User);

    $campaign = makeCampaign([
        'source' => 'families',
        'columns' => ['name', 'age'],
    ]);

    Livewire::test(CampaignBuilder::class, ['campaign' => $campaign])
        ->call('addGroup')
        ->set('filters.0.rules.0.field', 'age')
        ->set('filters.0.rules.0.operator', 'between')
        ->set('filters.0.rules.0.value.0', 6)
        ->set('filters.0.rules.0.value.1', 15)
        ->call('save')
        ->assertHasNoErrors();

    $campaign->refresh();

    expect($campaign->filters)->toHaveCount(1)
        ->and($campaign->filters[0]['type'])->toBe('group')
        ->and($campaign->filters[0]['rules'])->toHaveCount(1)
        ->and($campaign->filters[0]['rules'][0]['field'])->toBe('age')
        ->and($campaign->filters[0]['rules'][0]['operator'])->toBe('between')
        ->and((int) $campaign->filters[0]['rules'][0]['value'][0])->toBe(6)
        ->and((int) $campaign->filters[0]['rules'][0]['value'][1])->toBe(15);
});

it('muestra los operadores al añadir una condición', function () {
    $this->actingAs(new User);

    $campaign = makeCampaign(['source' => 'families']);

    Livewire::test(CampaignBuilder::class, ['campaign' => $campaign])
        ->call('addRule')
        ->assertSee('contiene')
        ->assertSee('es igual a')
        ->assertSee('está vacío');
});

it('aplica una plantilla que combina titular y familiar', function () {
    $this->actingAs(new User);

    $campaign = makeCampaign();

    Livewire::test(CampaignBuilder::class, ['campaign' => $campaign])
        ->call('applyTemplate', 'titular_hijo')
        ->assertSet('source', 'families')
        ->assertSet('columnKeys', ['beneficiary.name', 'beneficiary.phone', 'name', 'age'])
        ->assertSet('filters', []);
});

it('aplica la plantilla de menores de 14 con su condición', function () {
    $this->actingAs(new User);

    $campaign = makeCampaign();

    Livewire::test(CampaignBuilder::class, ['campaign' => $campaign])
        ->call('applyTemplate', 'menores_14')
        ->assertSet('source', 'families')
        ->assertSet('filters.0.field', 'age')
        ->assertSet('filters.0.operator', 'lt')
        ->assertSet('filters.0.value', 14);
});

it('combina el titular y el familiar en la vista previa', function () {
    $this->actingAs(new User);

    $titular = Beneficiary::query()->create([
        'name' => 'Titular Combinado',
        'phone' => '600111222',
    ]);

    Family::query()->create([
        'name' => 'Hijo Combinado',
        'birth_date' => now()->subYears(10)->toDateString(),
        'beneficiary_id' => $titular->getKey(),
    ]);

    $campaign = makeCampaign([
        'source' => 'families',
        'columns' => ['beneficiary.name', 'beneficiary.phone', 'name', 'age'],
        'filters' => [
            ['type' => 'rule', 'field' => 'name', 'operator' => 'equals', 'value' => 'Hijo Combinado'],
        ],
    ]);

    Livewire::test(CampaignBuilder::class, ['campaign' => $campaign])
        ->assertSee('Titular Combinado')
        ->assertSee('600111222')
        ->assertSee('Hijo Combinado');
});

it('filtra la vista previa por la edad de los familiares', function () {
    $this->actingAs(new User);

    $conHijoPequeno = Beneficiary::query()->create(['name' => 'Familia con hijo pequeño']);
    Family::query()->create([
        'name' => 'Hijo Pequeño',
        'birth_date' => now()->subYears(10)->toDateString(),
        'beneficiary_id' => $conHijoPequeno->getKey(),
    ]);

    $conHijoMayor = Beneficiary::query()->create(['name' => 'Familia con hijo mayor']);
    Family::query()->create([
        'name' => 'Hijo Mayor',
        'birth_date' => now()->subYears(20)->toDateString(),
        'beneficiary_id' => $conHijoMayor->getKey(),
    ]);

    $campaign = makeCampaign([
        'columns' => ['name'],
        'filters' => [
            ['type' => 'rule', 'field' => 'family.age', 'operator' => 'lt', 'value' => 14],
            ['type' => 'rule', 'field' => 'name', 'operator' => 'equals', 'value' => 'Familia con hijo pequeño'],
        ],
    ]);

    Livewire::test(CampaignBuilder::class, ['campaign' => $campaign])
        ->assertSee('Familia con hijo pequeño')
        ->assertDontSee('Familia con hijo mayor');
});

it('exporta la campaña a excel y guarda el histórico', function () {
    Storage::fake('local');
    $this->actingAs(new User);

    $beneficiary = Beneficiary::query()->create(['name' => 'Beneficiario Excel']);
    Aid::query()->create([
        'type' => 'Alimentación',
        'start_date' => '2026-01-15',
        'beneficiary_id' => $beneficiary->getKey(),
    ]);

    $campaign = makeCampaign([
        'columns' => ['name', 'aids_count'],
        'filters' => [
            ['type' => 'rule', 'field' => 'name', 'operator' => 'equals', 'value' => 'Beneficiario Excel'],
        ],
    ]);

    Livewire::test(CampaignBuilder::class, ['campaign' => $campaign])
        ->call('exportExcel')
        ->assertHasNoErrors();

    $run = $campaign->runs()->firstOrFail();

    expect($run->format)->toBe('excel')
        ->and($run->row_count)->toBe(1)
        ->and($run->file_path)->toStartWith('campaigns/');

    Storage::disk('local')->assertExists($run->file_path);
});

it('exporta los importes como números en excel', function () {
    Storage::fake('local');
    $this->actingAs(new User);

    $beneficiary = Beneficiary::query()->create(['name' => 'Beneficiario Importe']);
    Aid::query()->create([
        'type' => 'Alimentación',
        'start_date' => '2026-01-15',
        'approved_amount' => 123.45,
        'beneficiary_id' => $beneficiary->getKey(),
    ]);

    $campaign = makeCampaign([
        'source' => 'aids',
        'columns' => ['type', 'approved_amount'],
        'filters' => [
            ['type' => 'rule', 'field' => 'beneficiary.name', 'operator' => 'equals', 'value' => 'Beneficiario Importe'],
        ],
    ]);

    Livewire::test(CampaignBuilder::class, ['campaign' => $campaign])
        ->call('exportExcel')
        ->assertHasNoErrors();

    $run = $campaign->runs()->firstOrFail();
    $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load(Storage::disk('local')->path($run->file_path))->getActiveSheet();
    $rows = $sheet->toArray();

    expect($rows[0])->toBe(['Tipo de ayuda', 'Importe aprobado'])
        ->and($rows[1][0])->toBe('Alimentación')
        ->and($rows[1][1])->toEqual(123.45);
});

it('exporta la campaña a pdf y guarda el histórico', function () {
    Storage::fake('local');
    $this->actingAs(new User);

    Beneficiary::query()->create(['name' => 'Beneficiario PDF']);

    $campaign = makeCampaign([
        'columns' => ['name'],
        'filters' => [
            ['type' => 'rule', 'field' => 'name', 'operator' => 'equals', 'value' => 'Beneficiario PDF'],
        ],
    ]);

    Livewire::test(CampaignBuilder::class, ['campaign' => $campaign])
        ->call('exportPdf')
        ->assertHasNoErrors();

    $run = $campaign->runs()->firstOrFail();

    expect($run->format)->toBe('pdf')
        ->and($run->row_count)->toBe(1)
        ->and($run->file_path)->toStartWith('campaigns/');

    Storage::disk('local')->assertExists($run->file_path);
});

it('edita el nombre de una campaña desde el listado', function () {
    $this->actingAs(new User);

    $campaign = makeCampaign();

    Livewire::test(ListCampaigns::class)
        ->callTableAction('edit', $campaign, [
            'name' => 'Campaña renombrada',
            'description' => 'Nueva descripción',
        ])
        ->assertHasNoActionErrors();

    $campaign->refresh();

    expect($campaign->name)->toBe('Campaña renombrada')
        ->and($campaign->description)->toBe('Nueva descripción');
});

it('muestra el histórico de exportaciones', function () {
    $this->actingAs(new User);

    $campaign = makeCampaign();
    $campaign->runs()->create([
        'columns' => ['name'],
        'filters' => [],
        'filters_match' => 'all',
        'row_count' => 3,
        'format' => 'excel',
        'created_by' => auth()->id(),
    ]);

    Livewire::test(CampaignBuilder::class, ['campaign' => $campaign])
        ->set('showHistory', true)
        ->assertSee('Histórico de exportaciones')
        ->assertSee('3');
});

it('duplica una campaña con sus columnas y condiciones', function () {
    $this->actingAs(new User);

    $campaign = makeCampaign([
        'columns' => ['name', 'age'],
        'filters' => [
            ['type' => 'rule', 'field' => 'family.age', 'operator' => 'lt', 'value' => 14],
        ],
    ]);

    Livewire::test(ListCampaigns::class)
        ->callTableAction('duplicate', $campaign)
        ->assertHasNoActionErrors();

    $copy = Campaign::query()->where('name', 'Campaña de prueba (copia)')->firstOrFail();

    expect($copy->source)->toBe($campaign->source)
        ->and($copy->columns)->toBe($campaign->columns)
        ->and($copy->filters)->toBe($campaign->filters);
});
