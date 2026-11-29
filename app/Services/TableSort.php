<?php

namespace App\Services;

use Illuminate\Validation\Rule;

class TableSort
{
    /** Column expressions are supplied by controllers, never by the query string. */
    public static function apply(
        $query,
        array $columns,
        string $default,
        string $direction = 'asc',
        string $key = 'id',
    ) {
        $values = request()->validate([
            'sort' => ['sometimes', 'string', Rule::in(array_keys($columns))],
            'direction' => ['sometimes', 'in:asc,desc'],
        ]);
        $sort = $values['sort'] ?? $default;
        $direction = $values['direction'] ?? ($sort === $default ? $direction : 'asc');
        request()->attributes->set('table_sort', [$sort, $direction]);

        // The primary key breaks ties so records do not shift between pages.
        return $query->reorder()->orderBy($columns[$sort], $direction)->orderBy($key);
    }
}
