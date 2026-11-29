@extends('layout')
@section('title', 'Hapus permanen')
@section('content')
    <section class="panel sheet">
        <h1>Hapus permanen?</h1>
        <p class="sub">{{ $debt->name }} · {{ $debt->creditor }} · @rupiah($debt->total)</p>
        <div class="lifecycle-note">Master hutang dan jadwal akan dihapus permanen. Audit trail tetap tersimpan. Tindakan ini
            tidak dapat dibatalkan.</div>
        <form method="post" action="{{ route('debts.purge', $debt) }}">
            @csrf @method('DELETE')
            <label>Alasan penghapusan
                <textarea name="reason" maxlength="500" rows="3" required>{{ old('reason') }}</textarea>
            </label>
            <label>Ketik HAPUS untuk mengonfirmasi<input name="confirmation" required autocomplete="off"></label>
            <div class="formfoot"><a class="btn" href="{{ route('debts.trash') }}">Batal</a><button
                    class="btn lifecycle-danger">Hapus permanen</button></div>
        </form>
    </section>
@endsection
