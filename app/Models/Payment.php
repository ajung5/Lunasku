<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasUlids;

    protected $fillable = ['paid_on'];

    protected $casts = ['paid_on' => 'immutable_date'];

    public function installment(): BelongsTo
    {
        return $this->belongsTo(Installment::class);
    }
}
