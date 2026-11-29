<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Installment extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $fillable = ['number', 'due_on', 'amount'];

    protected $casts = ['due_on' => 'immutable_date'];

    public function debt(): BelongsTo
    {
        return $this->belongsTo(Debt::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
