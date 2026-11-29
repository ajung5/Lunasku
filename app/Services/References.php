<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class References
{
    public static function visible(string $table)
    {
        return DB::table($table)->where(function ($query) {
            $query->whereNull('user_id');
            if (auth()->user()->role === 'user') {
                $query->orWhere('user_id', auth()->id());
            }
        });
    }

    public static function pageSize(): int
    {
        $value = request()->validate(['per_page' => 'sometimes|integer|in:10,25,50,100']);
        return (int) ($value['per_page'] ?? 25);
    }
}
