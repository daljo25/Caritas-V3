<?php

use App\Filament\Resources\GiftCardResource\Pages\ListGiftCards;
use App\Models\Aid;
use App\Models\Beneficiary;
use App\Models\GiftCard;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;

uses(DatabaseTransactions::class);

it('filtra tarjetas de regalo por monto', function () {
    $this->actingAs(new User);

    $cheap = GiftCard::query()->create([
        'serie' => 'A', 'number' => 'BARATA-'.random_int(100000, 999999), 'pin' => '1', 'amount' => 1111.10,
    ]);
    $expensive = GiftCard::query()->create([
        'serie' => 'B', 'number' => 'CARO-'.random_int(100000, 999999), 'pin' => '2', 'amount' => 5432.10,
    ]);

    Livewire::test(ListGiftCards::class)
        ->filterTable('amount', ['5432.10'])
        ->assertCanSeeTableRecords([$expensive])
        ->assertCanNotSeeTableRecords([$cheap]);
});

it('filtra tarjetas de regalo por nombre del usuario que las recibe', function () {
    $this->actingAs(new User);

    $ana = Beneficiary::query()->create(['name' => 'Ana Filter']);
    $luis = Beneficiary::query()->create(['name' => 'Luis Filter']);

    $aidAna = Aid::query()->create([
        'type' => 'Alimentación',
        'status' => 'Aceptada',
        'beneficiary_id' => $ana->getKey(),
    ]);
    $aidLuis = Aid::query()->create([
        'type' => 'Alimentación',
        'status' => 'Aceptada',
        'beneficiary_id' => $luis->getKey(),
    ]);

    $cardAna = GiftCard::query()->create([
        'serie' => 'A', 'number' => 'ANA-'.random_int(100000, 999999), 'pin' => '1', 'amount' => 10, 'aid_id' => $aidAna->getKey(),
    ]);
    $cardLuis = GiftCard::query()->create([
        'serie' => 'B', 'number' => 'LUIS-'.random_int(100000, 999999), 'pin' => '2', 'amount' => 10, 'aid_id' => $aidLuis->getKey(),
    ]);

    Livewire::test(ListGiftCards::class)
        ->filterTable('beneficiary', [$ana->getKey()])
        ->assertCanSeeTableRecords([$cardAna])
        ->assertCanNotSeeTableRecords([$cardLuis]);
});

it('filtra tarjetas de regalo según si están entregadas', function () {
    $this->actingAs(new User);

    $beneficiary = Beneficiary::query()->create(['name' => 'Beneficiario Entregada']);
    $aid = Aid::query()->create([
        'type' => 'Alimentación',
        'status' => 'Aceptada',
        'beneficiary_id' => $beneficiary->getKey(),
    ]);

    $delivered = GiftCard::query()->create([
        'serie' => 'A', 'number' => 'ENTREGADA-'.random_int(100000, 999999), 'pin' => '1', 'amount' => 10, 'aid_id' => $aid->getKey(),
    ]);
    $pending = GiftCard::query()->create([
        'serie' => 'B', 'number' => 'PENDIENTE-'.random_int(100000, 999999), 'pin' => '2', 'amount' => 10,
    ]);

    $deliveredQuery = Livewire::test(ListGiftCards::class)
        ->filterTable('delivered', 'delivered')
        ->instance()
        ->getFilteredTableQuery();

    expect((clone $deliveredQuery)->whereKey($delivered->getKey())->exists())->toBeTrue()
        ->and((clone $deliveredQuery)->whereKey($pending->getKey())->exists())->toBeFalse();

    $pendingQuery = Livewire::test(ListGiftCards::class)
        ->filterTable('delivered', 'pending')
        ->instance()
        ->getFilteredTableQuery();

    expect((clone $pendingQuery)->whereKey($pending->getKey())->exists())->toBeTrue()
        ->and((clone $pendingQuery)->whereKey($delivered->getKey())->exists())->toBeFalse();
});
