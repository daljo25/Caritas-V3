<?php

namespace App\Models;

use App\Reports\CampaignSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Campaign extends Model
{
    protected $fillable = [
        'name',
        'description',
        'source',
        'columns',
        'filters',
        'filters_match',
        'created_by',
    ];

    protected $casts = [
        'columns' => 'array',
        'filters' => 'array',
    ];

    public function runs(): HasMany
    {
        return $this->hasMany(CampaignRun::class)->latest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function campaignSource(): CampaignSource
    {
        return CampaignSource::from($this->source);
    }

    protected static function booted(): void
    {
        static::deleting(function (Campaign $campaign): void {
            foreach ($campaign->runs as $run) {
                if (! $run->file_path) {
                    continue;
                }

                // Solo se borra el artefacto si ningún otro histórico lo usa.
                if (CampaignRun::query()
                    ->where('file_path', $run->file_path)
                    ->whereKeyNot($run->getKey())
                    ->exists()) {
                    continue;
                }

                Storage::disk('local')->delete($run->file_path);
            }
        });
    }
}
