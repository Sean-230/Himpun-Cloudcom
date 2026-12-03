<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class BudgetEntry extends Model
{
    /** planned = the proposal (rencana), actual = the accountability report (LPJ). */
    public const KINDS = ['planned' => 'Rencana', 'actual' => 'Realisasi'];

    public const TYPES = ['expense' => 'Pengeluaran', 'income' => 'Pemasukan'];

    /** HOD decides; only approved entries count in totals. */
    public const STATUSES = ['pending' => 'Menunggu ACC', 'approved' => 'Di-ACC', 'rejected' => 'Ditolak'];

    protected $fillable = [
        'proker_id',
        'proker_division_id',
        'kind',
        'type',
        'category',
        'description',
        'amount',
        'entry_date',
        'recorded_by',
        'status',
        'decided_by',
    ];

    protected $casts = [
        'amount' => 'integer',
        'entry_date' => 'date',
    ];

    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class);
    }

    public function prokerDivision(): BelongsTo
    {
        return $this->belongsTo(ProkerDivision::class);
    }

    public function recorder(): BelongsTo
    {
        // A removed student stays named on what they recorded.
        return $this->belongsTo(User::class, 'recorded_by')->withTrashed();
    }

    /**
     * The figures shown for a set of entries, approved ones only. Rencana and Realisasi are expenses; Sisa is cash actually left.
     *
     * @return array{rencana: int, realisasi: int, pemasukan: int, sisa: int, persen: ?int}
     */
    public static function totals(Collection $entries): array
    {
        $entries = $entries->where('status', 'approved');
        $sum = fn (string $kind, string $type): int => (int) $entries->where('kind', $kind)->where('type', $type)->sum('amount');
        $rencana = $sum('planned', 'expense');
        $realisasi = $sum('actual', 'expense');
        $pemasukan = $sum('actual', 'income');

        return [
            'rencana' => $rencana,
            'realisasi' => $realisasi,
            'pemasukan' => $pemasukan,
            'sisa' => $pemasukan - $realisasi,
            'persen' => $rencana > 0 ? (int) round($realisasi / $rencana * 100) : null,
        ];
    }

    public static function rupiah(int $amount): string
    {
        return ($amount < 0 ? '−' : '').'Rp '.number_format(abs($amount), 0, ',', '.');
    }
}
