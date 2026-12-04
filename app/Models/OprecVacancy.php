<?php

namespace App\Models;

use App\Enums\ProkerStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OprecVacancy extends Model
{
    public const STATUSES = ['draft' => 'Draf', 'open' => 'Dibuka', 'closed' => 'Ditutup'];

    protected $fillable = ['proker_id', 'proker_division_id', 'title', 'quota', 'requirements', 'closes_at', 'status'];

    protected $casts = ['quota' => 'integer', 'closes_at' => 'datetime'];

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function prokerDivision(): BelongsTo
    {
        return $this->belongsTo(ProkerDivision::class);
    }

    public function applicants(): HasMany
    {
        return $this->hasMany(OprecApplicant::class);
    }

    public function acceptsApplications(): bool
    {
        // A finished proker takes no new people.
        return $this->status === 'open' && (! $this->closes_at || $this->closes_at->isFuture()) && $this->proker->status !== ProkerStatus::Selesai;
    }
}
