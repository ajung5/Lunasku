@extends('layout')
@section('title', 'Tambah hutang')
@section('content')
    <div class="heading">
        <div>
            <h1>Tambah hutang</h1>
            <p>Jadwal cicilan bulanan dibuat otomatis dari jatuh tempo pertama.</p>
        </div>
    </div>
    <section class="panel sheet">
        <form method="post" action="{{ route('debts.store') }}" data-financing>@csrf
            <h2>Informasi hutang</h2>
            <label>Nama hutang<input required name="name" maxlength="100" value="{{ old('name') }}"
                    placeholder="Misal, laptop kerja"></label>
            <div class="duo"><label>Platform<select name="creditor_id" required>
                        <option value="">Pilih platform</option>
                        @foreach ($creditors as $c)
                            <option value="{{ $c->id }}" @selected(old('creditor_id') == $c->id)>
                                {{ $c->name }}</option>
                        @endforeach
                    </select>
                    <a href="{{ route('catalog', 'pemberi') }}">+ Tambah platform</a></label>
                <label>Sumber<select name="channel">
                        @foreach (['Online', 'Offline'] as $option)
                            <option @selected(old('channel') === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="duo"><label>Kategori<select name="category_id" required>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>
                                {{ $c->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Jenis hutang<select name="debt_type_id" required>
                        @foreach ($types as $t)
                            <option value="{{ $t->id }}" @selected(old('debt_type_id') == $t->id)>
                                {{ $t->name }}</option>
                        @endforeach
                    </select></label>
            </div>
            <h2 class="border-t border-slate-200 pt-4">Informasi pembiayaan</h2>
            <label>Nilai transaksi / plafond
                <span class="money-field"><span>Rp</span><input name="principal" type="text" inputmode="numeric"
                        data-rupiah maxlength="15" required value="{{ old('principal') }}" placeholder="500.000"></span>
                <span class="hint">Nilai pokok sebelum bunga dan biaya tambahan.</span>
            </label>
            <div class="duo">
                <label>Nominal cicilan per bulan
                    <span class="money-field"><span>Rp</span><input name="monthly_installment" type="text"
                            inputmode="numeric" data-rupiah maxlength="15" required
                            value="{{ old('monthly_installment') }}" placeholder="216.666"></span>
                </label>
                <label>Tenor
                    <span class="money-field"><input name="count" type="number" step="1" min="1"
                            max="360" required value="{{ old('count', 1) }}"><span class="!pr-3">Bulan</span></span>
                </label>
            </div>
            <section class="financing-summary" aria-label="Ringkasan pembiayaan">
                <div class="split">
                    <h2>Ringkasan pembiayaan</h2><span class="small">Otomatis</span>
                </div>
                <div aria-live="polite" aria-atomic="true">
                    <span class="small">Total seluruh cicilan</span>
                    <strong class="financing-total" data-finance-total>—</strong>
                    <span class="hint" data-finance-formula>Nominal cicilan × tenor</span>
                    <dl class="financing-breakdown">
                        <div>
                            <dt>Nilai pokok / plafond</dt>
                            <dd data-finance-principal>—</dd>
                        </div>
                        <div>
                            <dt>Total bunga / biaya</dt>
                            <dd data-finance-interest>—</dd>
                        </div>
                        <div>
                            <dt>Persentase bunga / biaya</dt>
                            <dd data-finance-rate>—</dd>
                        </div>
                    </dl>
                    <div class="finance-bar" data-finance-bar hidden aria-hidden="true">
                        <span data-finance-pokok></span><span data-finance-biaya></span>
                    </div>
                    <div class="finance-legend" data-finance-legend hidden>
                        <span>Pokok pinjaman</span><span>Bunga / biaya</span>
                    </div>
                    <p class="text-sm text-red-700" data-finance-error hidden></p>
                </div>
                <p class="hint">Persentase biaya selama seluruh tenor, bukan suku bunga efektif tahunan.</p>
                <noscript>
                    <p class="hint">Ringkasan dihitung oleh server saat disimpan.</p>
                </noscript>
            </section>
            <label>Jatuh tempo pertama<input name="first_due" type="date" required
                    value="{{ old('first_due', today()->toDateString()) }}">
                <span class="hint">Jadwal dibuat otomatis sesuai tenor.</span>
            </label>
            <div class="formfoot"><a class="btn" href="{{ route('debts.index') }}">Batal</a><button
                    class="btn primary">Simpan hutang</button></div>
        </form>
    </section>
@endsection
