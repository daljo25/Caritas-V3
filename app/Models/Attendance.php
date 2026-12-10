<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Attendance extends Model
{
    protected $fillable = [
        'certificate_number',
        'beneficiary_id',
        'attendance_date',
        'attendance_time',
        'purpose',
    ];

    public function Beneficiary(): BelongsTo
    {
        return $this->belongsTo(Beneficiary::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function (Attendance $model): void {
            if (filled($model->certificate_number)) {
                return;
            }

            $model->certificate_number = static::nextCertificateNumber();
        });
    }

    /**
     * Reserva el siguiente número del año de forma atómica.
     *
     * El contador vive en su propia tabla y solo avanza, así que dos altas
     * simultáneas no comparten número y borrar la última asistencia no libera
     * su certificado para otro beneficiario.
     */
    public static function nextCertificateNumber(): string
    {
        return DB::transaction(function (): string {
            $year = (int) now()->year;

            DB::table('attendance_certificate_counters')->insertOrIgnore([
                'year' => $year,
                'last_number' => static::highestExistingSequence($year),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $counter = DB::table('attendance_certificate_counters')
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            $next = ((int) $counter->last_number) + 1;

            DB::table('attendance_certificate_counters')
                ->where('year', $year)
                ->update(['last_number' => $next, 'updated_at' => now()]);

            return sprintf('CERT-%d-%04d', $year, $next);
        }, 3);
    }

    private static function highestExistingSequence(int $year): int
    {
        return static::query()
            ->whereYear('created_at', $year)
            ->whereNotNull('certificate_number')
            ->pluck('certificate_number')
            ->map(fn (string $number): int => (int) Str::afterLast($number, '-'))
            ->max() ?? 0;
    }
}
