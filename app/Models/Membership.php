<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Membership extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'organisation_id',
        'term_id',
        'division_id',
        'jobdesc_id',
        'status',
    ];

    public function user(): BelongsTo
    {
        // A safe-deleted student keeps their proker history, so pages must still be able to name them.
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function jobdesc(): BelongsTo
    {
        return $this->belongsTo(Jobdesc::class);
    }

    public function prokerAssignments(): HasMany
    {
        return $this->hasMany(ProkerAssignment::class);
    }
}
