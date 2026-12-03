<?php

namespace App\Reports;

use App\Models\Aid;
use App\Models\Beneficiary;
use App\Models\Family;
use Illuminate\Database\Eloquent\Builder;

enum CampaignSource: string
{
    case Beneficiaries = 'beneficiaries';
    case Families = 'families';
    case Aids = 'aids';

    public function label(): string
    {
        return match ($this) {
            self::Beneficiaries => 'Beneficiarios',
            self::Families => 'Familiares / hijos',
            self::Aids => 'Ayudas',
        };
    }

    public function grainLabel(): string
    {
        return match ($this) {
            self::Beneficiaries => 'una fila por beneficiario',
            self::Families => 'una fila por familiar (hijo)',
            self::Aids => 'una fila por ayuda',
        };
    }

    public function optionLabel(): string
    {
        return $this->label().' — '.$this->grainLabel();
    }

    public function description(): string
    {
        return match ($this) {
            self::Beneficiaries => 'Datos del beneficiario. Las ayudas y los familiares se usan como filtros y totales.',
            self::Families => 'Datos del familiar combinados con los del titular: nombre, teléfono, DNI, dirección…',
            self::Aids => 'Datos de la ayuda combinados con los del beneficiario y sus tarjetas.',
        };
    }

    /**
     * Tablas que ya se combinan en cada tipo de fila.
     *
     * @return array<int, string>
     */
    public function combinedTables(): array
    {
        return match ($this) {
            self::Beneficiaries => ['Beneficiarios'],
            self::Families => ['Familiares', 'Titulares'],
            self::Aids => ['Ayudas', 'Beneficiarios', 'Tarjetas'],
        };
    }

    public function paletteHint(): ?string
    {
        return match ($this) {
            self::Beneficiaries => 'Para listar familiares o ayudas como filas, cambia la base a «Familiares / hijos» o «Ayudas».',
            self::Families => 'El bloque «Titular» trae los datos del beneficiario principal.',
            self::Aids => null,
        };
    }

    public function modelClass(): string
    {
        return match ($this) {
            self::Beneficiaries => Beneficiary::class,
            self::Families => Family::class,
            self::Aids => Aid::class,
        };
    }

    public function query(): Builder
    {
        return $this->modelClass()::query();
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function defaultOrder(): array
    {
        return match ($this) {
            self::Beneficiaries, self::Families => ['name', 'asc'],
            self::Aids => ['start_date', 'desc'],
        };
    }

    /**
     * @return array<string, CampaignField>
     */
    public function fields(): array
    {
        return CampaignFieldCatalog::fields($this);
    }

    public function field(string $key): ?CampaignField
    {
        return CampaignFieldCatalog::field($this, $key);
    }

    /**
     * @return array<string, array<string, CampaignField>>
     */
    public function groupedFields(?string $search = null): array
    {
        return CampaignFieldCatalog::groupedFields($this, $search);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->optionLabel();
        }

        return $options;
    }
}
