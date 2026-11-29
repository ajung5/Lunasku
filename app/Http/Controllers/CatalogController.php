<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    private const TABLES = ['kategori' => 'categories', 'jenis' => 'debt_types'];

    public function index(string $kind)
    {
        $table = self::TABLES[$kind];

        return view('catalog', ['kind' => $kind, 'items' => DB::table($table)->orderBy('name')->get()]);
    }

    public function store(Request $request, string $kind)
    {
        $table = self::TABLES[$kind];
        $data = $request->validate(['name' => "required|string|max:60|unique:$table,name"]);
        DB::table($table)->insertOrIgnore($data);

        return to_route('catalog', $kind)->with('status', 'Data referensi tersimpan.');
    }
}
