<?php

use App\Filament\Pages\CampaignBuilder;
use App\Models\Campaign;
use App\Models\CampaignRun;
use App\Models\User;
use App\Reports\CampaignQuery;
use App\Reports\CampaignSource;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(DatabaseTransactions::class);

function campaignForScope(array $attributes = []): Campaign
{
    return Campaign::query()->create(array_merge([
        'name' => 'Campaña de Reyes',
        'source' => 'beneficiaries',
        'columns' => ['name'],
        'filters' => [],
        'filters_match' => 'all',
    ], $attributes));
}

it('da a cada campaña con el mismo nombre su propio archivo de exportación', function () {
    Storage::fake('local');
    $this->actingAs(new User);

    $first = campaignForScope();
    $second = campaignForScope();

    Livewire::test(CampaignBuilder::class, ['campaign' => $first])
        ->call('exportExcel')
        ->assertHasNoErrors();

    Livewire::test(CampaignBuilder::class, ['campaign' => $second])
        ->call('exportExcel')
        ->assertHasNoErrors();

    $firstPath = $first->runs()->firstOrFail()->file_path;
    $secondPath = $second->runs()->firstOrFail()->file_path;

    expect($firstPath)->not->toBe($secondPath)
        ->and($firstPath)->toStartWith('campaigns/')
        ->and($secondPath)->toStartWith('campaigns/');

    Storage::disk('local')->assertExists($firstPath);
    Storage::disk('local')->assertExists($secondPath);
});

it('no borra el archivo de otro histórico que comparte ruta', function () {
    Storage::fake('local');
    $this->actingAs(new User);

    $campaign = campaignForScope();
    Storage::disk('local')->put('campaigns/compartido.xlsx', 'contenido');

    $shared = CampaignRun::query()->create([
        'campaign_id' => $campaign->getKey(),
        'columns' => ['name'],
        'filters' => [],
        'filters_match' => 'all',
        'row_count' => 0,
        'format' => 'excel',
        'file_path' => 'campaigns/compartido.xlsx',
    ]);

    $other = CampaignRun::query()->create([
        'campaign_id' => $campaign->getKey(),
        'columns' => ['name'],
        'filters' => [],
        'filters_match' => 'all',
        'row_count' => 0,
        'format' => 'excel',
        'file_path' => 'campaigns/compartido.xlsx',
    ]);

    Livewire::test(CampaignBuilder::class, ['campaign' => $campaign])
        ->call('deleteRun', $shared->getKey());

    Storage::disk('local')->assertExists('campaigns/compartido.xlsx');
    expect(CampaignRun::query()->find($other->getKey()))->not->toBeNull();
});

it('rechaza guardar una campaña con más de 50 condiciones', function () {
    $this->actingAs(new User);

    $campaign = campaignForScope();

    $rules = array_fill(0, 51, [
        'type' => 'rule',
        'field' => 'name',
        'operator' => 'equals',
        'value' => 'nadie',
    ]);

    Livewire::test(CampaignBuilder::class, ['campaign' => $campaign])
        ->set('filters', $rules)
        ->call('save')
        ->assertHasErrors('filters');

    expect($campaign->fresh()->filters)->toBe([]);
});

it('falla en cerrado cuando una consulta recibe más de 50 condiciones', function () {
    $rules = array_fill(0, 51, [
        'type' => 'rule',
        'field' => 'name',
        'operator' => 'equals',
        'value' => 'nadie',
    ]);

    expect(fn () => CampaignQuery::build(CampaignSource::Beneficiaries, ['name'], $rules, 'all'))
        ->toThrow(InvalidArgumentException::class);
});
