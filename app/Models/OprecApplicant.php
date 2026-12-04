<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OprecApplicant extends Model
{
    public const STATUSES = [
        'applied' => 'Melamar',
        'screening' => 'Seleksi berkas',
        'interview' => 'Wawancara',
        'accepted' => 'Diterima',
        'rejected' => 'Ditolak',
    ];

    protected $fillable = ['oprec_vacancy_id', 'user_id', 'status', 'notes', 'proker_assignment_id'];

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(OprecVacancy::class, 'oprec_vacancy_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
