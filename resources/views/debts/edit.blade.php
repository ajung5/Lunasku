@extends('layout')
@section('title', 'Edit hutang')
@section('content')
    <a class="textbtn back" href="{{ route('debts.show', $debt) }}"><x-icon name="arrow-left" /> Detail hutang</a>
    <div class="heading">
        <div>
            <h1>Edit hutang</h1>
            <p>HTG-{{ $debt->id }}</p>
        </div>
    </div>
    <section class="panel sheet">
        @if ($paid)
            <div class="lifecycle-note"><b>Jadwal pembayaran dikunci</b>
                <p>Informasi umum dan plafond masih dapat dikoreksi. Koreksi plafond memerlukan alasan.</p>
            </div>
        @endif
        <form method="post" action="{{ route('debts.update', $debt) }}" data-lifecycle-edit
            data-existing-total="{{ $debt->total }}">
            @csrf
            @method('PUT')
            @include('debts.partials.general', ['debt' => $debt])
            <h2 class="border-t border-slate-200 pt-4">Informasi pembiayaan</h2>
            <label>Nilai transaksi / plafond
                <span class="money-field"><span>Rp</span><input name="principal" type="text" inputmode="numeric"
                        data-rupiah maxlength="15" @required($debt->principal !== null)
                        value="{{ old('principal', $debt->principal) }}"></span>
                @if ($debt->principal === null)
                    <span class="hint">Data lama: kosongkan jika plafond belum diketahui.</span>
                @endif
            </label>
            @if ($paid)
                <input type="hidden" name="schedule_mode" value="keep">
                <div class="financing-grid">
                    <div><span>Cicilan per
                            bulan</span><b>{{ $debt->monthly_installment === null ? 'Lihat jadwal' : 'Rp' . number_format($debt->monthly_installment, 0, ',', '.') }}</b>
                    </div>
                    <div><span>Tenor</span><b>{{ $count }} bulan</b></div>
                    <div><span>Jatuh tempo pertama</span><b>{{ $firstDue }}</b></div>
                </div>
            @else
                <label>Pengaturan jadwal<select name="schedule_mode">
                        <option value="keep" @selected(old('schedule_mode', $debt->monthly_installment === null || $debt->principal === null ? 'keep' : 'rebuild') === 'keep')>Pertahankan jadwal asli</option>
                        <option value="rebuild" @selected(old('schedule_mode', $debt->monthly_installment === null || $debt->principal === null ? 'keep' : 'rebuild') === 'rebuild')>Perbarui jadwal jika nominal / tenor / tanggal
                            berubah</option>
                    </select></label>
                <div class="duo" data-lifecycle-schedule>
                    <label>Nominal cicilan per bulan<span class="money-field"><span>Rp</span><input
                                name="monthly_installment" type="text" inputmode="numeric" data-rupiah maxlength="15"
                                value="{{ old('monthly_installment', $debt->monthly_installment) }}"></span></label>
                    <label>Tenor (bulan)<input name="count" type="number" min="1" max="360" step="1"
                            value="{{ old('count', $count) }}"></label>
                    <label>Jatuh tempo pertama<input name="first_due" type="date"
                            value="{{ old('first_due', $firstDue) }}"></label>
                    <p class="hint">Jadwal hanya dibuat ulang jika ada perubahan. Data lama dengan cicilan tidak seragam
                        dapat dipertahankan.</p>
                </div>
            @endif
            <section class="financing-summary" aria-label="Ringkasan pembiayaan" aria-live="polite">
                <h2>Ringkasan pembiayaan</h2><span class="small">Total seluruh cicilan</span>
                <strong class="financing-total" data-edit-total>@rupiah($debt->total)</strong>
                <dl class="financing-breakdown">
                    <div>
                        <dt>Total bunga / biaya</dt>
                        <dd data-edit-interest>
                            {{ $debt->principal === null ? 'Belum diketahui' : 'Rp' . number_format($debt->total - $debt->principal, 0, ',', '.') }}
                        </dd>
                    </div>
                    <div>
                        <dt>Persentase bunga / biaya</dt>
                        <dd data-edit-rate>
                            {{ $debt->principal ? number_format((($debt->total - $debt->principal) / $debt->principal) * 100, 2, ',', '.') . '%' : 'Belum diketahui' }}
                        </dd>
                    </div>
                </dl>
                <p class="hint" data-edit-warning hidden></p>
            </section>
            <label>Alasan perubahan
                <textarea name="reason" maxlength="500" rows="3" placeholder="Misal, koreksi data kontrak">{{ old('reason') }}</textarea>
            </label>
            <div class="formfoot"><a class="btn" href="{{ route('debts.show', $debt) }}">Batal</a><button
                    class="btn primary">Simpan perubahan</button></div>
        </form>
    </section>
@endsection
