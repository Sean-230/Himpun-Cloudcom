<?php

namespace App\Models;

use App\Enums\ProkerStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Proker extends Model
{
    use HasFactory;

    protected $attributes = [
        'status' => ProkerStatus::Usulan->value,
    ];

    protected $fillable = [
        'organisation_id',
        'term_id',
        'previous_proker_id',
        'name',
        'type',
        'status',
        'description',
        'starts_on',
        'ends_on',
        'location',
        'budget_limit',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProkerStatus::class,
            // Plain dates: a timestamp would be serialised in UTC and show one day early in WIB.
            'starts_on' => 'date:Y-m-d',
            'ends_on' => 'date:Y-m-d',
            'budget_limit' => 'integer',
        ];
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function previousProker(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_proker_id');
    }

    public function followUpProkers(): HasMany
    {
        return $this->hasMany(self::class, 'previous_proker_id');
    }

    public function divisions(): HasMany
    {
        return $this->hasMany(ProkerDivision::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ProkerAssignment::class);
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(ProkerMeeting::class);
    }

    public function jobdescs(): HasManyThrough
    {
        return $this->hasManyThrough(ProkerDivisionJobdesc::class, ProkerDivision::class);
    }

    public function timelineItems(): HasMany
    {
        return $this->hasMany(TimelineItem::class);
    }

    /** Reporting chain: Anggota -> Koordinator -> HOD Proker -> PJ. An empty level is skipped. */
    public function relinkReports(): void
    {
        $all = $this->assignments()->get();
        $pj = $all->firstWhere('role', ProkerAssignment::ROLE_KETUPEL)?->id;
        $hod = $all->firstWhere('role', ProkerAssignment::ROLE_HOD)?->id;

        foreach ($all as $row) {
            $koors = $all->where('role', ProkerAssignment::ROLE_KOORDINATOR)->where('proker_division_id', $row->proker_division_id)->pluck('id');
            $boss = match ($row->role) {
                ProkerAssignment::ROLE_HOD => $pj,
                ProkerAssignment::ROLE_KOORDINATOR => $hod ?? $pj,
                ProkerAssignment::ROLE_MEMBER => $koors->contains($row->reports_to_id) ? $row->reports_to_id : ($koors->first() ?? $hod ?? $pj),
                default => null,
            };
            if ($row->reports_to_id !== $boss) {
                $row->update(['reports_to_id' => $boss]);
            }
        }
    }

    public function budgetEntries(): HasMany
    {
        return $this->hasMany(BudgetEntry::class);
    }

    /**
     * HOD's spending cap against approved realisasi. A limit of 0 is a real cap; null means none.
     *
     * @return array{limit: ?int, realisasi: int, remaining: ?int, percent: ?int, over: bool}
     */
    public function budgetStatus(?array $totals = null): array
    {
        $realisasi = ($totals ?? BudgetEntry::totals($this->budgetEntries))['realisasi'];
        $limit = $this->budget_limit;

        return [
            'limit' => $limit,
            'realisasi' => $realisasi,
            'remaining' => $limit === null ? null : $limit - $realisasi,
            'percent' => $limit === null ? null : ($limit > 0 ? (int) round($realisasi / $limit * 100) : ($realisasi > 0 ? 100 : 0)),
            'over' => $limit !== null && $realisasi > $limit,
        ];
    }
}
