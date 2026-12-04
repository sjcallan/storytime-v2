<?php

namespace App\Models;

use App\Enums\CreditTransactionType;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CreditTransaction extends Model
{
    /** @use HasFactory<\Database\Factories\CreditTransactionFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'user_id',
        'profile_id',
        'type',
        'plan_amount',
        'purchased_amount',
        'plan_balance_after',
        'purchased_balance_after',
        'reference',
        'subject_type',
        'subject_id',
        'description',
    ];

    protected $appends = [
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'type' => CreditTransactionType::class,
            'plan_amount' => 'integer',
            'purchased_amount' => 'integer',
            'plan_balance_after' => 'integer',
            'purchased_balance_after' => 'integer',
        ];
    }

    /**
     * The net credit change across both buckets.
     */
    public function getAmountAttribute(): int
    {
        return $this->plan_amount + $this->purchased_amount;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
