<?php

namespace App\Reports;

final class CampaignFieldCatalog
{
    /**
     * @var array<string, array<string, CampaignField>>
     */
    private static array $cache = [];

    /**
     * @return array<string, CampaignField>
     */
    public static function fields(CampaignSource $source): array
    {
        return self::$cache[$source->value] ??= match ($source) {
            CampaignSource::Beneficiaries => self::beneficiaryFields(),
            CampaignSource::Families => self::familyFields(),
            CampaignSource::Aids => self::aidFields(),
        };
    }

    public static function field(CampaignSource $source, string $key): ?CampaignField
    {
        return self::fields($source)[$key] ?? null;
    }

    /**
     * @return array<string, array<string, CampaignField>>
     */
    public static function groupedFields(CampaignSource $source, ?string $search = null): array
    {
        $search = trim((string) $search);
        $grouped = [];

        foreach (self::fields($source) as $field) {
            if (! $field->displayable) {
                continue;
            }

            if ($search !== '' && ! str_contains(mb_strtolower($field->label.' '.$field->group.' '.$field->key), mb_strtolower($search))) {
                continue;
            }

            $grouped[$field->group][$field->key] = $field;
        }

        return $grouped;
    }

    /**
     * @return array<string, string>
     */
    public static function operators(string $type): array
    {
        return match ($type) {
            'number', 'age', 'money' => [
                'equals' => 'es igual a',
                'not_equals' => 'no es igual a',
                'gte' => 'es mayor o igual que',
                'lte' => 'es menor o igual que',
                'gt' => 'es mayor que',
                'lt' => 'es menor que',
                'between' => 'está entre',
                'is_empty' => 'está vacío',
                'is_not_empty' => 'no está vacío',
            ],
            'date' => [
                'equals' => 'es el día',
                'before' => 'es anterior a',
                'after' => 'es posterior a',
                'between' => 'está entre',
                'is_empty' => 'está vacío',
                'is_not_empty' => 'no está vacío',
            ],
            'boolean' => [
                'is_true' => 'es sí',
                'is_false' => 'es no',
            ],
            'select' => [
                'equals' => 'es',
                'not_equals' => 'no es',
                'is_empty' => 'está vacío',
                'is_not_empty' => 'no está vacío',
            ],
            default => [
                'contains' => 'contiene',
                'equals' => 'es igual a',
                'not_equals' => 'no es igual a',
                'starts_with' => 'empieza por',
                'ends_with' => 'termina por',
                'is_empty' => 'está vacío',
                'is_not_empty' => 'no está vacío',
            ],
        };
    }

    public static function defaultOperator(CampaignField $field): string
    {
        return match ($field->type) {
            'number', 'age', 'money' => 'gte',
            'date' => 'after',
            'boolean' => 'is_true',
            'select' => 'equals',
            default => 'contains',
        };
    }

    public static function defaultValue(CampaignField $field, string $operator): mixed
    {
        if (in_array($operator, ['is_empty', 'is_not_empty', 'is_true', 'is_false'], true)) {
            return null;
        }

        if ($operator === 'between') {
            return ['', ''];
        }

        return '';
    }

    /**
     * @return array<string, CampaignField>
     */
    private static function beneficiaryFields(): array
    {
        return [
            'name' => new CampaignField('name', 'Nombre', 'Beneficiario', 'text', column: 'name'),
            'expedient' => new CampaignField('expedient', 'Nº de expediente', 'Beneficiario', 'text', column: 'expedient'),
            'dni' => new CampaignField('dni', 'DNI / NIE / PAS', 'Beneficiario', 'text', column: 'dni'),
            'birth_date' => new CampaignField('birth_date', 'Fecha de nacimiento', 'Beneficiario', 'date', column: 'birth_date'),
            'age' => new CampaignField('age', 'Edad', 'Calculado', 'age', ageFrom: 'birth_date'),
            'nationality' => new CampaignField('nationality', 'Nacionalidad', 'Beneficiario', 'text', column: 'nationality'),
            'address' => new CampaignField('address', 'Dirección', 'Beneficiario', 'text', column: 'address'),
            'phone' => new CampaignField('phone', 'Teléfono', 'Beneficiario', 'text', column: 'phone'),
            'email' => new CampaignField('email', 'Correo electrónico', 'Beneficiario', 'text', column: 'email'),
            'education' => new CampaignField('education', 'Nivel de educación', 'Beneficiario', 'text', column: 'education'),
            'housing_type' => new CampaignField('housing_type', 'Tipo de vivienda', 'Beneficiario', 'text', column: 'housing_type'),
            'incomes' => new CampaignField('incomes', 'Ingresos', 'Beneficiario', 'money', column: 'incomes'),
            'state' => new CampaignField('state', 'Estado', 'Beneficiario', 'select', options: ['Activo' => 'Activo', 'Pasivo' => 'Pasivo', 'Archivado' => 'Archivado'], column: 'state'),
            'families_count' => new CampaignField('families_count', 'Nº de familiares', 'Calculado', 'number', countRelation: 'Family', sortable: false),
            'aids_count' => new CampaignField('aids_count', 'Nº de ayudas', 'Calculado', 'number', countRelation: 'Aids', sortable: false),
            'last_aid_date' => new CampaignField('last_aid_date', 'Fecha de la última ayuda', 'Calculado', 'date', relation: 'Aids', aggregate: 'max:start_date', filterable: false, sortable: false),
            'aid.type' => new CampaignField('aid.type', 'Tipo de ayuda', 'Ayuda', 'text', relation: 'Aids', column: 'type', displayable: false),
            'aid.type_detail' => new CampaignField('aid.type_detail', 'Detalle del tipo', 'Ayuda', 'text', relation: 'Aids', column: 'type_detail', displayable: false),
            'aid.status' => new CampaignField('aid.status', 'Estado de la ayuda', 'Ayuda', 'text', relation: 'Aids', column: 'status', displayable: false),
            'aid.start_date' => new CampaignField('aid.start_date', 'Fecha de inicio', 'Ayuda', 'date', relation: 'Aids', column: 'start_date', displayable: false),
            'aid.end_date' => new CampaignField('aid.end_date', 'Fecha de fin', 'Ayuda', 'date', relation: 'Aids', column: 'end_date', displayable: false),
            'aid.approved_amount' => new CampaignField('aid.approved_amount', 'Importe aprobado', 'Ayuda', 'money', relation: 'Aids', column: 'approved_amount', displayable: false),
            'aid.total_amount' => new CampaignField('aid.total_amount', 'Importe total', 'Ayuda', 'money', relation: 'Aids', column: 'total_amount', displayable: false),
            'aid.paid_by' => new CampaignField('aid.paid_by', 'Pagado por', 'Ayuda', 'text', relation: 'Aids', column: 'paid_by', displayable: false),
            'family.name' => new CampaignField('family.name', 'Nombre del familiar', 'Familiar', 'text', relation: 'Family', column: 'name', displayable: false),
            'family.relationship' => new CampaignField('family.relationship', 'Parentesco', 'Familiar', 'text', relation: 'Family', column: 'relationship', displayable: false),
            'family.birth_date' => new CampaignField('family.birth_date', 'Fecha de nacimiento del familiar', 'Familiar', 'date', relation: 'Family', column: 'birth_date', displayable: false),
            'family.age' => new CampaignField('family.age', 'Edad del familiar', 'Familiar', 'age', relation: 'Family', ageFrom: 'birth_date', displayable: false),
            'family.dni' => new CampaignField('family.dni', 'DNI del familiar', 'Familiar', 'text', relation: 'Family', column: 'dni', displayable: false),
            'family.phone' => new CampaignField('family.phone', 'Teléfono del familiar', 'Familiar', 'text', relation: 'Family', column: 'phone', displayable: false),
            'gift_card.amount' => new CampaignField('gift_card.amount', 'Importe de la tarjeta', 'Tarjeta', 'money', relation: 'Aids.giftCards', column: 'amount', displayable: false),
            'gift_card.delivery_date' => new CampaignField('gift_card.delivery_date', 'Fecha de entrega de la tarjeta', 'Tarjeta', 'date', relation: 'Aids.giftCards', column: 'delivery_date', displayable: false),
            'record.date' => new CampaignField('record.date', 'Fecha de la atención', 'Atención', 'date', relation: 'Record', column: 'date', displayable: false),
            'record.incident' => new CampaignField('record.incident', 'Motivo de la atención', 'Atención', 'text', relation: 'Record', column: 'incident', displayable: false),
        ];
    }

    /**
     * @return array<string, CampaignField>
     */
    private static function familyFields(): array
    {
        return [
            'name' => new CampaignField('name', 'Nombre del familiar', 'Familiar', 'text', column: 'name'),
            'dni' => new CampaignField('dni', 'DNI / NIE / PAS', 'Familiar', 'text', column: 'dni'),
            'birth_date' => new CampaignField('birth_date', 'Fecha de nacimiento', 'Familiar', 'date', column: 'birth_date'),
            'age' => new CampaignField('age', 'Edad', 'Calculado', 'age', ageFrom: 'birth_date'),
            'relationship' => new CampaignField('relationship', 'Parentesco', 'Familiar', 'text', column: 'relationship'),
            'nationality' => new CampaignField('nationality', 'Nacionalidad', 'Familiar', 'text', column: 'nationality'),
            'phone' => new CampaignField('phone', 'Teléfono', 'Familiar', 'text', column: 'phone'),
            'email' => new CampaignField('email', 'Correo electrónico', 'Familiar', 'text', column: 'email'),
            'education' => new CampaignField('education', 'Nivel de educación', 'Familiar', 'text', column: 'education'),
            'beneficiary.name' => new CampaignField('beneficiary.name', 'Titular', 'Titular', 'text', relation: 'Beneficiary', column: 'name'),
            'beneficiary.dni' => new CampaignField('beneficiary.dni', 'DNI del titular', 'Titular', 'text', relation: 'Beneficiary', column: 'dni'),
            'beneficiary.phone' => new CampaignField('beneficiary.phone', 'Teléfono del titular', 'Titular', 'text', relation: 'Beneficiary', column: 'phone'),
            'beneficiary.address' => new CampaignField('beneficiary.address', 'Dirección del titular', 'Titular', 'text', relation: 'Beneficiary', column: 'address'),
            'beneficiary.expedient' => new CampaignField('beneficiary.expedient', 'Expediente del titular', 'Titular', 'text', relation: 'Beneficiary', column: 'expedient'),
            'beneficiary.state' => new CampaignField('beneficiary.state', 'Estado del titular', 'Titular', 'select', options: ['Activo' => 'Activo', 'Pasivo' => 'Pasivo', 'Archivado' => 'Archivado'], relation: 'Beneficiary', column: 'state'),
            'beneficiary.birth_date' => new CampaignField('beneficiary.birth_date', 'Fecha de nacimiento del titular', 'Titular', 'date', relation: 'Beneficiary', column: 'birth_date', displayable: false),
            'beneficiary.age' => new CampaignField('beneficiary.age', 'Edad del titular', 'Titular', 'age', relation: 'Beneficiary', ageFrom: 'birth_date', displayable: false),
            'beneficiary.aid.type' => new CampaignField('beneficiary.aid.type', 'Tipo de ayuda del titular', 'Titular', 'text', relation: 'Beneficiary.Aids', column: 'type', displayable: false),
            'beneficiary.aid.status' => new CampaignField('beneficiary.aid.status', 'Estado de la ayuda del titular', 'Titular', 'text', relation: 'Beneficiary.Aids', column: 'status', displayable: false),
            'beneficiary.aid.start_date' => new CampaignField('beneficiary.aid.start_date', 'Fecha de la ayuda del titular', 'Titular', 'date', relation: 'Beneficiary.Aids', column: 'start_date', displayable: false),
        ];
    }

    /**
     * @return array<string, CampaignField>
     */
    private static function aidFields(): array
    {
        return [
            'type' => new CampaignField('type', 'Tipo de ayuda', 'Ayuda', 'text', column: 'type'),
            'type_detail' => new CampaignField('type_detail', 'Detalle del tipo', 'Ayuda', 'text', column: 'type_detail'),
            'status' => new CampaignField('status', 'Estado', 'Ayuda', 'text', column: 'status'),
            'start_date' => new CampaignField('start_date', 'Fecha de inicio', 'Ayuda', 'date', column: 'start_date'),
            'end_date' => new CampaignField('end_date', 'Fecha de fin', 'Ayuda', 'date', column: 'end_date'),
            'approved_amount' => new CampaignField('approved_amount', 'Importe aprobado', 'Ayuda', 'money', column: 'approved_amount'),
            'total_amount' => new CampaignField('total_amount', 'Importe total', 'Ayuda', 'money', column: 'total_amount'),
            'paid_by' => new CampaignField('paid_by', 'Pagado por', 'Ayuda', 'text', column: 'paid_by'),
            'notes' => new CampaignField('notes', 'Notas', 'Ayuda', 'text', column: 'notes'),
            'beneficiary.name' => new CampaignField('beneficiary.name', 'Beneficiario', 'Beneficiario', 'text', relation: 'Beneficiary', column: 'name'),
            'beneficiary.dni' => new CampaignField('beneficiary.dni', 'DNI del beneficiario', 'Beneficiario', 'text', relation: 'Beneficiary', column: 'dni'),
            'beneficiary.phone' => new CampaignField('beneficiary.phone', 'Teléfono del beneficiario', 'Beneficiario', 'text', relation: 'Beneficiary', column: 'phone'),
            'beneficiary.address' => new CampaignField('beneficiary.address', 'Dirección del beneficiario', 'Beneficiario', 'text', relation: 'Beneficiary', column: 'address'),
            'beneficiary.expedient' => new CampaignField('beneficiary.expedient', 'Expediente del beneficiario', 'Beneficiario', 'text', relation: 'Beneficiary', column: 'expedient'),
            'gift_cards_count' => new CampaignField('gift_cards_count', 'Nº de tarjetas', 'Calculado', 'number', countRelation: 'giftCards', sortable: false),
            'gift_cards_sum_amount' => new CampaignField('gift_cards_sum_amount', 'Importe de tarjetas', 'Calculado', 'money', relation: 'giftCards', aggregate: 'sum:amount', filterable: false, sortable: false),
            'gift_cards_max_delivery_date' => new CampaignField('gift_cards_max_delivery_date', 'Última entrega de tarjeta', 'Calculado', 'date', relation: 'giftCards', aggregate: 'max:delivery_date', filterable: false, sortable: false),
            'beneficiary.birth_date' => new CampaignField('beneficiary.birth_date', 'Fecha de nacimiento del beneficiario', 'Beneficiario', 'date', relation: 'Beneficiary', column: 'birth_date', displayable: false),
            'beneficiary.age' => new CampaignField('beneficiary.age', 'Edad del beneficiario', 'Beneficiario', 'age', relation: 'Beneficiary', ageFrom: 'birth_date', displayable: false),
            'beneficiary.state' => new CampaignField('beneficiary.state', 'Estado del beneficiario', 'Beneficiario', 'select', options: ['Activo' => 'Activo', 'Pasivo' => 'Pasivo', 'Archivado' => 'Archivado'], relation: 'Beneficiary', column: 'state', displayable: false),
            'gift_card.serie' => new CampaignField('gift_card.serie', 'Serie de la tarjeta', 'Tarjeta', 'text', relation: 'giftCards', column: 'serie', displayable: false),
            'gift_card.amount' => new CampaignField('gift_card.amount', 'Importe de la tarjeta', 'Tarjeta', 'money', relation: 'giftCards', column: 'amount', displayable: false),
            'gift_card.delivery_date' => new CampaignField('gift_card.delivery_date', 'Fecha de entrega de la tarjeta', 'Tarjeta', 'date', relation: 'giftCards', column: 'delivery_date', displayable: false),
        ];
    }
}
