<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['categories' => ['Konsumtif', 'Produktif', 'Keluarga', 'Pendidikan'], 'debt_types' => ['Paylater', 'Pinjaman', 'Kredit', 'Lainnya']] as $table => $names) {
            DB::table($table)->insertOrIgnore(array_map(fn ($name) => ['name' => $name], $names));
        }
    }
}
