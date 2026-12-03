<?php

namespace App\Reports;

final class CampaignTemplateCatalog
{
    /**
     * Plantillas de arranque. No son más que una base, unas columnas y unas
     * condiciones iniciales que el usuario puede cambiar después.
     *
     * @return array<string, array{
     *     label: string,
     *     description: string,
     *     source: CampaignSource,
     *     columns: array<int, string>,
     *     filters: array<int, array<string, mixed>>,
     *     filters_match: string
     * }>
     */
    public static function all(): array
    {
        return [
            'titular_hijo' => [
                'label' => 'Titular + hijo/a',
                'description' => 'Una fila por familiar con el nombre y teléfono del titular.',
                'source' => CampaignSource::Families,
                'columns' => ['beneficiary.name', 'beneficiary.phone', 'name', 'age'],
                'filters' => [],
                'filters_match' => 'all',
            ],
            'menores_14' => [
                'label' => 'Niños menores de 14 años',
                'description' => 'Familiares con edad inferior a 14 años, con los datos del titular.',
                'source' => CampaignSource::Families,
                'columns' => ['beneficiary.name', 'beneficiary.phone', 'name', 'age'],
                'filters' => [
                    ['type' => 'rule', 'field' => 'age', 'operator' => 'lt', 'value' => 14],
                ],
                'filters_match' => 'all',
            ],
            'ingles_6_15' => [
                'label' => 'Campaña de inglés (6 a 15 años)',
                'description' => 'Familiares entre 6 y 15 años, con los datos del titular.',
                'source' => CampaignSource::Families,
                'columns' => ['beneficiary.name', 'beneficiary.phone', 'name', 'age'],
                'filters' => [
                    ['type' => 'rule', 'field' => 'age', 'operator' => 'between', 'value' => [6, 15]],
                ],
                'filters_match' => 'all',
            ],
            'beneficiarios_ayudas' => [
                'label' => 'Beneficiarios con sus ayudas',
                'description' => 'Una fila por beneficiario con nº de ayudas, familiares y última ayuda.',
                'source' => CampaignSource::Beneficiaries,
                'columns' => ['name', 'dni', 'phone', 'families_count', 'aids_count', 'last_aid_date'],
                'filters' => [],
                'filters_match' => 'all',
            ],
            'ayudas_beneficiario' => [
                'label' => 'Ayudas con beneficiario',
                'description' => 'Una fila por ayuda con los datos del beneficiario.',
                'source' => CampaignSource::Aids,
                'columns' => ['type', 'start_date', 'approved_amount', 'beneficiary.name', 'beneficiary.phone'],
                'filters' => [],
                'filters_match' => 'all',
            ],
        ];
    }

    /**
     * @return array{
     *     label: string,
     *     description: string,
     *     source: CampaignSource,
     *     columns: array<int, string>,
     *     filters: array<int, array<string, mixed>>,
     *     filters_match: string
     * }|null
     */
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::all() as $key => $template) {
            $options[$key] = $template['label'];
        }

        return $options;
    }
}
