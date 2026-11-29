<?php
namespace App\Http\Controllers;
use App\Services\References;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class CatalogController extends Controller
{
    private const TABLES = [
        'kategori' => 'categories',
        'jenis' => 'debt_types',
        'pemberi' => 'creditors',
    ];
    public function index(string $kind)
    {
        $query = \App\Services\TableSort::apply(
            References::visible(self::TABLES[$kind]),
            [
                'name' => 'name',
                'scope' => DB::raw('CASE WHEN user_id IS NULL THEN 1 ELSE 0 END'),
            ],
            'name',
        );
        return view('catalog', [
            'kind' => $kind,
            'items' => $query->paginate(References::pageSize())->withQueryString(),
        ]);
    }
    public function store(Request $request, string $kind)
    {
        $table = self::TABLES[$kind];
        $owner = $request->user()->role === 'user' ? $request->user()->id : null;
        $values = $request->validate([
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique($table)->where(fn($q) => $q->where('user_id', $owner)),
            ],
        ]);
        DB::table($table)->insertOrIgnore($values + ['user_id' => $owner]);
        return to_route('catalog', $kind)->with('status', 'Data referensi tersimpan.');
    }
}
