@if ($debt->archived_at === null)
    <details class="lifecycle-payment">
        <summary><x-icon name="edit" /> Koreksi / batalkan</summary>
        <form method="post" action="{{ route('payments.correct', [$debt, $item, $payment]) }}">
            @csrf @method('PATCH')
            <label>Tanggal bayar aktual<input type="date" name="paid_on" required max="{{ today()->toDateString() }}"
                    value="{{ $payment->paid_on->toDateString() }}"></label>
            <label>Alasan koreksi
                <textarea name="reason" rows="2" maxlength="500" required></textarea>
            </label>
            <button class="btn primary">Simpan koreksi</button>
        </form>
        <form method="post" action="{{ route('payments.cancel', [$debt, $item, $payment]) }}"
            class="border-t border-slate-200 pt-3">
            @csrf @method('DELETE')
            <label>Alasan pembatalan
                <textarea name="reason" rows="2" maxlength="500" required></textarea>
            </label>
            <label class="lifecycle-check"><input type="checkbox" name="confirm" value="1" required> Kembalikan
                cicilan ke belum lunas.</label>
            <button class="btn lifecycle-danger"><x-icon name="restore" /> Batalkan pembayaran</button>
        </form>
    </details>
@else
    <span class="hint">Pulihkan dari arsip untuk koreksi.</span>
@endif
