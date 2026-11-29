<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Debt extends Model
{
    use HasUlids;

    protected $fillable = [
        'name',
        'creditor',
        'creditor_id',
        'channel',
        'category_id',
        'debt_type_id',
        'total',
        'principal',
        'monthly_installment',
    ];

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }
}
