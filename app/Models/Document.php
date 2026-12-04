<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A file kept for a proker. The file itself lives on the private disk of the server that received it. */
class Document extends Model
{
    public const TYPES = ['proposal' => 'Proposal', 'lpj' => 'LPJ', 'other' => 'Lainnya'];

    protected $fillable = ['proker_id', 'type', 'title', 'path', 'uploaded_by'];

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }
}
