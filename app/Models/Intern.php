<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Intern extends Model
{
    public const STATUSES = ['active' => 'Aktif', 'passed' => 'Lulus', 'dropped' => 'Mundur'];

    protected $fillable = ['membership_id', 'mentor_membership_id', 'cohort', 'score', 'status'];

    protected $casts = ['score' => 'integer'];

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'mentor_membership_id');
    }
}
