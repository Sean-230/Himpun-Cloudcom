<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimelineItem extends Model
{
    protected $fillable = ['proker_id', 'title', 'starts_on', 'ends_on', 'detail'];

    protected function casts(): array
    {
        return ['starts_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d'];
    }

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }
}
