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
        <form method="post" action="{{ route('debts.store') }}">@csrf
            <label>Nama hutang<input required name="name" maxlength="100" value="{{ old('name') }}"
                    placeholder="Misal, laptop kerja"></label>
            <div class="duo"><label>Pemberi pinjaman<select name="creditor_id" required>
                        <option value="">Pilih pemberi pinjaman</option>
                        @foreach ($creditors as $c)
                            <option value="{{ $c->id }}" @selected(old('creditor_id') == $c->id)>
                                {{ $c->name }}</option>
                        @endforeach
                    </select>
                    <a href="{{ route('catalog', 'pemberi') }}">+ Buat pemberi pinjaman</a></label>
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
                <label>Jenis<select name="debt_type_id" required>
                        @foreach ($types as $t)
                            <option value="{{ $t->id }}" @selected(old('debt_type_id') == $t->id)>
                                {{ $t->name }}</option>
                        @endforeach
                    </select></label>
            </div>
            <label>Total seluruh cicilan (Rp)<span class="money-field"><span>Rp</span><input
                        name="total" type="text" inputmode="numeric" data-rupiah maxlength="15"
                        required value="{{ old('total') }}" placeholder="1.000.000"></span><span
                    class="hint">Masukkan jumlah akhir yang harus dibayar, termasuk biaya yang sudah
                    disepakati.</span></label>
            <div class="duo"><label>Jumlah cicilan bulanan<input name="count" type="number"
                        step="1" min="1" max="360" required
                        value="{{ old('count', 1) }}"></label>
                <label>Jatuh tempo pertama<input name="first_due" type="date" required
                        value="{{ old('first_due', today()->toDateString()) }}"></label>
            </div>
            <div class="formfoot"><a class="btn" href="{{ route('debts.index') }}">Batal</a><button
                    class="btn primary">Simpan hutang</button></div>
        </form>
    </section>
@endsection
