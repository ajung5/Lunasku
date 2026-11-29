@php
    $platformPalette = ['#7c3aed', '#0d9488', '#f59e0b', '#2563eb', '#db2777', '#16a34a', '#ea580c', '#64748b'];
    $platformOffset = 0;
    $platformSegments = $expenseByPlatform->values()->map(function ($row, $index) use ($expense, $platformPalette, &$platformOffset) {
        $percent = $expense > 0 ? ($row->amount / $expense) * 100 : 0;
        $segment = [
            'name' => $row->platform,
            'amount' => $row->amount,
            'count' => $row->payment_count,
            'percent' => $percent,
            'offset' => $platformOffset,
            'color' => $platformPalette[$index] ?? 'hsl(' . (($index * 137) % 360) . ', 65%, 43%)',
            'label' => $percent > 0 && $percent < 0.01 ? '<0,01%' : number_format($percent, 2, ',', '.') . '%',
        ];
        $platformOffset += $percent;
        return $segment;
    });
@endphp
<section class="panel mb-4" aria-labelledby="expense-platform-title" data-expense-platform>
    <div class="rounded-xl bg-violet-800 p-5 text-white">
        <h2 id="expense-platform-title" class="text-violet-100">Pengeluaran pembayaran hutang</h2>
        <strong class="metric break-words">@rupiah($expense)</strong>
        <p class="text-sm text-violet-100">{{ $from->translatedFormat('j F Y') }} — {{ $to->translatedFormat('j F Y') }}</p>
        <div class="mt-4 grid grid-cols-2 gap-4 border-t border-white/20 pt-4">
            <div><p class="text-xs text-violet-100">Platform</p><b>{{ $platformSegments->count() }} platform</b></div>
            <div><p class="text-xs text-violet-100">Pembayaran</p><b>{{ $platformSegments->sum('count') }} transaksi</b></div>
        </div>
    </div>
    <h2 class="mt-5">Pengeluaran per platform</h2>
    <p class="sub">Berdasarkan tanggal pembayaran aktual pada periode yang dipilih.</p>
    @if ($platformSegments->isEmpty())
        <p class="empty">Tidak ada pembayaran hutang pada periode ini.</p>
    @else
        <div class="grid items-center gap-4 xl:grid-cols-[minmax(220px,1fr)_minmax(0,2fr)]">
            <div class="debt-donut-stage">
                <svg class="debt-donut-svg" viewBox="0 0 280 280" role="img" aria-labelledby="expense-platform-svg-title">
                    <title id="expense-platform-svg-title">Pengeluaran pembayaran berdasarkan platform</title>
                    <circle cx="140" cy="140" r="108" fill="none" stroke="#e2e8f0" stroke-width="38" />
                    @foreach ($platformSegments as $segment)
                        @php
                            $dash = number_format($segment['percent'], 12, '.', '');
                            $gap = number_format(max(0, 100 - $segment['percent']), 12, '.', '');
                            $dashOffset = number_format(-$segment['offset'], 12, '.', '');
                        @endphp
                        <circle data-expense-segment cx="140" cy="140" r="108" fill="none" pathLength="100"
                            stroke="{{ $segment['color'] }}" stroke-width="38"
                            stroke-dasharray="{{ $dash }} {{ $gap }}" stroke-dashoffset="{{ $dashOffset }}"
                            transform="rotate(-90 140 140)">
                            <title>{{ $segment['name'] }}: @rupiah($segment['amount']) ({{ $segment['label'] }})</title>
                        </circle>
                    @endforeach
                </svg>
                <div class="debt-donut-center">
                    <span>Total pengeluaran</span>
                    <strong>@rupiah($expense)</strong>
                    <small>{{ $platformSegments->count() }} platform</small>
                </div>
            </div>
            <div class="tablewrap min-w-0">
                <table aria-label="Pengeluaran pembayaran per platform">
                    <thead><tr><th scope="col">Platform</th><th scope="col" class="text-center">Transaksi</th><th scope="col" class="text-right">Pengeluaran</th><th scope="col" class="text-right">Proporsi</th></tr></thead>
                    <tbody>
                        @foreach ($platformSegments as $segment)
                            <tr data-expense-row data-amount="{{ $segment['amount'] }}" data-count="{{ $segment['count'] }}">
                                <td><div class="flex items-center gap-2"><span class="size-3 shrink-0 rounded-sm" style="background-color: {{ $segment['color'] }}" aria-hidden="true"></span><b>{{ $segment['name'] }}</b></div></td>
                                <td class="text-center tabular-nums">{{ $segment['count'] }}</td>
                                <td class="num text-right">@rupiah($segment['amount'])</td>
                                <td class="text-right tabular-nums">{{ $segment['label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 font-semibold"><tr><td>Total</td><td class="text-center">{{ $platformSegments->sum('count') }}</td><td class="num text-right">@rupiah($expense)</td><td class="text-right">100%</td></tr></tfoot>
                </table>
            </div>
        </div>
    @endif
</section>
