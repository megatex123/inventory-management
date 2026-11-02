<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceLog extends Model
{
    protected $table = 'finance_logs';

    protected $fillable = [
        'date',
        'type',
        'reference_type',
        'reference_id',
        'description',
        'direction',
        'amount',
        'previous_balance',
        'new_balance',
    ];

    protected $casts = [
        'date' => 'datetime',
        'reference_id' => 'integer',
        'amount' => 'decimal:2',
        'previous_balance' => 'decimal:2',
        'new_balance' => 'decimal:2',
    ];

    /**
     * Appends one ledger row, deriving previous_balance from the last
     * recorded row (0 if this is the first ever) and computing new_balance
     * as previous ± amount depending on direction. Not wrapped in a
     * transaction here -- callers that need atomicity with their own write
     * (e.g. toggling Order.is_paid) wrap both in one themselves.
     */
    public static function record(string $type, ?string $referenceType, ?int $referenceId, ?string $description, string $direction, float $amount): self
    {
        $previousBalance = (float) (self::orderByDesc('id')->value('new_balance') ?? 0);
        $newBalance = $direction === 'in' ? $previousBalance + $amount : $previousBalance - $amount;

        return self::create([
            'date' => now(),
            'type' => $type,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => $description,
            'direction' => $direction,
            'amount' => $amount,
            'previous_balance' => $previousBalance,
            'new_balance' => $newBalance,
        ]);
    }
}
