@extends('layout')
@section('title', 'Hapus hutang')
@section('content')
    <a class="textbtn back" href="{{ route('debts.show', $debt) }}"><x-icon name="arrow-left" /> Detail hutang</a>
    <section class="panel sheet">
        <h1>Hapus master hutang?</h1>
        <p class="sub">Hutang akan dipindahkan ke tempat sampah dan dapat dipulihkan. Saldo, jadwal, dan komposisi
            dashboard akan disesuaikan.</p>
        <dl class="financing-breakdown">
            <div>
                <dt>Nama hutang</dt>
                <dd>{{ $debt->name }}</dd>
            </div>
            <div>
                <dt>Platform</dt>
                <dd>{{ $debt->creditor }}</dd>
            </div>
            <div>
                <dt>Sisa hutang</dt>
                <dd>@rupiah($debt->total)</dd>
            </div>
            <div>
                <dt>Jadwal cicilan</dt>
                <dd>{{ $count }} cicilan</dd>
            </div>
            <div>
                <dt>Riwayat pembayaran</dt>
                <dd>Belum ada</dd>
            </div>
        </dl>
        <form method="post" action="{{ route('debts.destroy', $debt) }}">
            @csrf @method('DELETE')
            <label>Alasan (opsional)
                <textarea name="reason" rows="3" maxlength="500">{{ old('reason') }}</textarea>
            </label>
            <label class="lifecycle-check"><input type="checkbox" name="confirm" value="1" required> Saya memahami
                dampak penghapusan.</label>
            <div class="formfoot"><a class="btn" href="{{ route('debts.show', $debt) }}">Batal</a><button
                    class="btn lifecycle-danger">Hapus hutang</button></div>
        </form>
    </section>
@endsection
