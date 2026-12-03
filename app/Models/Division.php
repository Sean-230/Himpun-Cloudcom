<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Division extends Model
{
    use HasFactory;

    protected $fillable = [
        'organisation_id',
        'term_id',
        'name',
    ];

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function jobdescs(): HasMany
    {
        return $this->hasMany(Jobdesc::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /** A new division needs titles, otherwise nobody can be placed in it. */
    public function addDefaultJobdescs(): void
    {
        foreach (['Koordinator' => 'koordinator', 'Anggota' => 'staff'] as $title => $level) {
            $this->jobdescs()->create([
                'organisation_id' => $this->organisation_id,
                'term_id' => $this->term_id,
                'title' => $title,
                'level' => $level,
            ]);
        }
    }
}
