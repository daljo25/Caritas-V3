<?php

use App\Filament\Resources\BeneficiaryResource\Pages\EditBeneficiary;
use App\Filament\Resources\FamilyResource\Pages\EditFamily;
use App\Models\Beneficiary;
use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;

uses(DatabaseTransactions::class);

it('muestra el nombre de la prestación al activar el toggle del titular', function () {
    $this->actingAs(new User);

    $beneficiary = Beneficiary::query()->create([
        'name' => 'Titular de prueba',
        'nationality' => 'ES',
        'dni' => '12345678Z',
        'birth_date' => now()->subYears(40)->toDateString(),
    ]);

    Livewire::test(EditBeneficiary::class, ['record' => $beneficiary->getKey()])
        ->fillForm(['sepe_state' => true])
        ->assertFormFieldVisible('sepe_benefit_name')
        ->fillForm(['sepe_state' => false])
        ->assertFormFieldHidden('sepe_benefit_name');
});

it('muestra el nombre de la prestación al activar el toggle del familiar', function () {
    $this->actingAs(new User);

    $beneficiary = Beneficiary::query()->create([
        'name' => 'Titular de prueba',
        'nationality' => 'ES',
        'dni' => '12345678Z',
        'birth_date' => now()->subYears(40)->toDateString(),
    ]);

    $family = Family::query()->create([
        'name' => 'Familiar de prueba',
        'birth_date' => now()->subYears(15)->toDateString(),
        'beneficiary_id' => $beneficiary->getKey(),
    ]);

    Livewire::test(EditFamily::class, ['record' => $family->getKey()])
        ->fillForm(['sepe_state' => true])
        ->assertFormFieldVisible('sepe_benefit_name')
        ->fillForm(['sepe_state' => false])
        ->assertFormFieldHidden('sepe_benefit_name');
});
