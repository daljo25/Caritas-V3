<?php

namespace App\Reports;

use App\Models\Aid;
use App\Models\Beneficiary;
use App\Models\Family;
use App\Models\Record;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

final class JobPlanData
{
    /**
     * Acciones de promoción del punto 1 (E.1).
     *
     * @return array<string, string>
     */
    public static function firstActions(): array
    {
        return [
            'documentation' => 'DOCUMENTACIÓN: gestionar documentación administrativa pertinente para el acceso a recursos y prestaciones (empadronamiento, documentación, gestiones…).',
            'financialManagement' => 'GESTIÓN ECONÓMICA FAMILIAR: Acompañamiento en la gestión adecuada de ingresos y gastos, de la economía doméstica, estableciendo prioridades.',
            'publicServices' => 'ACCESO A OTROS SERVICIOS PÚBLICOS: Solicitar y/o acudir a citas de servicios sociales comunitarios del Ayuntamiento y a servicios de salud, empleo, vivienda, discapacidad…',
            'training' => 'FORMACIÓN Y EMPLEO: Búsqueda y realización de formación, educación para adultos, y/o búsqueda activa de empleo para miembros en situación de desempleo.',
        ];
    }

    /**
     * Acciones de promoción del punto 2 (E.2).
     *
     * @return array<string, string>
     */
    public static function secondActions(): array
    {
        return [
            'coordination' => 'COORDINACIÓN/DERIVACIÓN A OTROS RECURSOS',
            'basicNeeds' => 'ATENCIÓN A LAS NECESIDADES BÁSICAS: desde la Cáritas parroquial (alimentación, ropa…).',
            'documentationAid' => 'DOCUMENTACIÓN: gestionar documentación administrativa pertinente para el acceso a recursos y prestaciones (empadronamiento, documentación, IMV, gestiones...).',
            'employmentSupport' => 'FORMACIÓN/ACCESO AL EMPLEO: búsqueda y/o apoyo en la formación o en el empleo.',
        ];
    }

    /**
     * Texto del punto 3: la ayuda concedida cuando la paga la Cáritas
     * Diocesana. En el resto de casos queda vacío.
     */
    public static function followUpText(Aid $aid): string
    {
        if ($aid->paid_by !== 'Diocesana' || blank($aid->type)) {
            return '';
        }

        $type = filled($aid->type_detail)
            ? $aid->type.' ('.$aid->type_detail.')'
            : $aid->type;

        return 'Se le concede ayuda de '.$type.'.';
    }

    /**
     * Calcula las variables que consume resources/views/pdf/job-plan.blade.php.
     *
     * @param  array{
     *     records?: array<int, int|string>|null,
     *     actions?: array<int, string>,
     *     coordination?: string|null,
     *     followUp?: string|null
     * }  $options  records: null = todos los registros, [] = ninguno
     * @return array<string, mixed>
     */
    public static function make(Aid $aid, array $options = []): array
    {
        $beneficiary = $aid->Beneficiary;
        $family = $beneficiary->Family()->get();
        $dni = trim((string) $beneficiary->dni);
        $isSpanish = self::isSpanishNational($beneficiary);
        $isRegular = ! $isSpanish && self::isNie($dni);
        $actions = $options['actions'] ?? [];

        $totalIncome = (float) ($beneficiary->incomes ?? 0);
        $totalExpenses = (float) ($beneficiary->light ?? 0)
            + (float) ($beneficiary->water ?? 0)
            + (float) ($beneficiary->rent ?? 0)
            + (float) ($beneficiary->community ?? 0)
            + (float) ($beneficiary->others ?? 0);

        return [
            'name' => $beneficiary->name,
            'dni' => $beneficiary->dni,
            'adults' => 1 + $family->filter(fn (Family $member): bool => self::isAdult($member->birth_date))->count(),
            'minors' => $family->filter(fn (Family $member): bool => self::isMinor($member->birth_date))->count(),
            'incomeAdults' => self::incomeAdults($beneficiary, $family),
            // Las casillas de situación administrativa son solo para personas
            // extranjeras: los españoles no marcan ninguna.
            'regular' => $isRegular,
            'irregular' => ! $isSpanish && ! $isRegular,
            'totalIncome' => self::money($totalIncome),
            'totalExpenses' => self::money($totalExpenses),
            'balance' => self::money($totalIncome - $totalExpenses),
            'socialServices' => filled($beneficiary->social_assistance_name),
            'benefits' => self::benefits($beneficiary),

            'actionDocumentation' => in_array('documentation', $actions, true),
            'actionFinancialManagement' => in_array('financialManagement', $actions, true),
            'actionPublicServices' => in_array('publicServices', $actions, true),
            'actionTraining' => in_array('training', $actions, true),
            'actionCoordination' => in_array('coordination', $actions, true),
            'actionBasicNeeds' => in_array('basicNeeds', $actions, true),
            'actionDocumentationAid' => in_array('documentationAid', $actions, true),
            'actionEmploymentSupport' => in_array('employmentSupport', $actions, true),
            'coordination' => (string) ($options['coordination'] ?? ''),
            'followUp' => $options['followUp'] ?? self::followUpText($aid),

            'observations' => self::recordsText($beneficiary, $options['records'] ?? null),
        ];
    }

    private static function isAdult(mixed $birthDate): bool
    {
        return filled($birthDate) && Carbon::parse($birthDate)->age >= 18;
    }

    private static function isMinor(mixed $birthDate): bool
    {
        return filled($birthDate) && Carbon::parse($birthDate)->age < 18;
    }

    /**
     * Personas adultas (titular + familiares) con alta de vida laboral y sin baja.
     *
     * @param  Collection<int, Family>  $family
     */
    private static function incomeAdults(Beneficiary $beneficiary, Collection $family): int
    {
        $people = $family
            ->filter(fn (Family $member): bool => self::isAdult($member->birth_date))
            ->values();

        if (self::isAdult($beneficiary->birth_date)) {
            $people->push($beneficiary);
        }

        return $people
            ->filter(fn (Beneficiary|Family $person): bool => filled($person->ivl_alta_date) && blank($person->ivl_baja_date))
            ->count();
    }

    private static function isSpanishNational(Beneficiary $beneficiary): bool
    {
        return strtoupper(trim((string) $beneficiary->nationality)) === 'ES';
    }

    private static function isNie(string $dni): bool
    {
        return $dni !== '' && preg_match('/^[XYZ]\d{7}[A-Z]$/i', $dni) === 1;
    }

    /**
     * Nombre de cada prestación activa. Si el usuario guardó un nombre propio
     * se usa ese; si no, el nombre genérico de la entidad.
     */
    private static function benefits(Beneficiary $beneficiary): string
    {
        $benefits = [
            'rmv' => 'I.M.V.',
            'remisa' => 'R.A.I.',
            'sepe' => 'Desempleo',
            'cdp' => 'Pensión',
        ];

        return collect($benefits)
            ->filter(fn (string $default, string $prefix): bool => (bool) $beneficiary->{$prefix.'_state'})
            ->map(fn (string $default, string $prefix): string => filled($beneficiary->{$prefix.'_benefit_name'})
                ? $beneficiary->{$prefix.'_benefit_name'}
                : $default)
            ->values()
            ->implode(', ');
    }

    /**
     * @param  array<int, int|string>|null  $recordIds
     */
    private static function recordsText(Beneficiary $beneficiary, ?array $recordIds): string
    {
        $query = $beneficiary->Record()->orderBy('date');

        if ($recordIds !== null) {
            $query->whereIn('id', $recordIds);
        }

        return $query->get()
            ->map(function (Record $record): string {
                $date = filled($record->date) ? Carbon::parse($record->date)->format('d-m-Y') : '';
                $incident = self::plainText($record->incident);

                return trim($date.($date !== '' && $incident !== '' ? ': ' : '').$incident);
            })
            ->filter()
            ->implode("\n\n");
    }

    private static function plainText(?string $html): string
    {
        $text = (string) $html;
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text);
        $text = preg_replace('/<\/(p|div|li|h[1-6])>/i', "\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text);
    }

    private static function money(float $amount): string
    {
        return number_format($amount, 2, ',', '.');
    }
}
