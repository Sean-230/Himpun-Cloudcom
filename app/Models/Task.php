<?php

namespace App\Models;

use App\Enums\ProkerStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A to-do of one proker division. Its Koordinator keeps the list; HOD may add to it. */
class Task extends Model
{
    public const STATUSES = ['todo' => 'Belum', 'doing' => 'Dikerjakan', 'done' => 'Selesai'];

    protected $attributes = ['status' => 'todo'];

    protected $fillable = ['proker_id', 'proker_division_id', 'created_by', 'title', 'description', 'due_on', 'status', 'from_hod'];

    protected function casts(): array
    {
        return ['due_on' => 'date:Y-m-d', 'from_hod' => 'boolean'];
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function prokerDivision(): BelongsTo
    {
        return $this->belongsTo(ProkerDivision::class);
    }

    /** HOD sees the active period; others see their own divisions, and a PJ or HOD Proker the whole proker. */
    public static function visibleTo(array $me): Builder
    {
        if ($me['role'] === 'hod') {
            return self::whereHas('proker.term', fn ($q) => $q->where('is_active', true));
        }

        $mine = ProkerAssignment::whereHas('membership', fn ($q) => $q->where('user_id', $me['id']))->get();

        // Finished prokers are archived: their to-dos stay out of everyone's list but HOD's.
        return self::whereHas('proker', fn ($q) => $q->where('status', '!=', ProkerStatus::Selesai->value))->where(fn ($q) => $q
            ->whereIn('proker_division_id', $mine->pluck('proker_division_id')->filter())
            ->orWhereIn('proker_id', $mine->whereIn('role', [ProkerAssignment::ROLE_KETUPEL, ProkerAssignment::ROLE_HOD])->pluck('proker_id')));
    }
}
