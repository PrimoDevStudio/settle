<?php

namespace Settle\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    protected $table = 'settle_payments';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'amount' => 'integer'];
    }

    public function billable(): MorphTo
    {
        return $this->morphTo();
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function paid(): bool
    {
        return $this->status === 'success';
    }

    /**
     * Amount in major units, e.g. 2990 kobo becomes 29.90.
     */
    public function total(): string
    {
        return number_format($this->amount / 100, 2, '.', '');
    }
}
