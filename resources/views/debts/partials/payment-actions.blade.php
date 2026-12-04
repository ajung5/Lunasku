@if ($debt->archived_at === null)
    @php
        $correctId = 'payment-correct-'.$payment->id;
        $cancelId = 'payment-cancel-'.$payment->id;
        $paymentRetry = session('workspace.payment_retry', []);
        $retryCorrect = ($paymentRetry['modal'] ?? null) === $correctId;
        $retryCancel = ($paymentRetry['modal'] ?? null) === $cancelId;
    @endphp
    <div class="workspace-row-actions">
        <button type="button" class="btn" data-dialog-open="{{ $correctId }}" aria-haspopup="dialog"><x-icon name="edit" /> Edit tanggal</button>
        <button type="button" class="btn lifecycle-danger" data-dialog-open="{{ $cancelId }}" aria-haspopup="dialog"><x-icon name="restore" /> Batalkan</button>
    </div>
    <dialog class="workspace-dialog" id="{{ $correctId }}" aria-labelledby="{{ $correctId }}-title" @if ($retryCorrect) data-reopen="true" @endif>
        <div class="workspace-dialog-head"><div><h2 id="{{ $correctId }}-title">Edit tanggal bayar</h2><p class="hint">Koreksi tanggal pembayaran aktual.</p></div><button type="button" class="btn" data-dialog-close aria-label="Tutup modal">×</button></div>
        <div class="workspace-dialog-body">
            <div class="workspace-dialog-meta"><p><b>{{ $debt->name }}</b> · Cicilan ke-{{ $item->number }}</p><p>Nominal: @rupiah($item->amount)</p><p>Tanggal sebelumnya: {{ $payment->paid_on->translatedFormat('j F Y') }}</p></div>
            <form method="post" action="{{ route('payments.correct', [$debt, $item, $payment]) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="workspace_modal" value="{{ $correctId }}">
                @include('debts.partials.payment-return')
                <label>Tanggal bayar aktual<input type="date" name="paid_on" required min="1900-01-01" max="{{ today()->toDateString() }}" value="{{ $retryCorrect && is_string($paymentRetry['paid_on'] ?? null) ? $paymentRetry['paid_on'] : $payment->paid_on->toDateString() }}"></label>
                @if($retryCorrect) @error('paid_on') <span class="workspace-error">{{ $message }}</span> @enderror @endif
                <label>Alasan koreksi<textarea name="reason" rows="3" maxlength="500" required>{{ $retryCorrect && is_string($paymentRetry['reason'] ?? null) ? $paymentRetry['reason'] : '' }}</textarea></label>
                @if($retryCorrect) @error('lifecycle') <span class="workspace-error">{{ $message }}</span> @enderror @endif
                @if($retryCorrect) @error('reason') <span class="workspace-error">{{ $message }}</span> @enderror @endif
                <div class="formfoot"><button type="button" class="btn" data-dialog-close>Batal</button><button type="submit" class="btn primary">Simpan koreksi</button></div>
            </form>
        </div>
    </dialog>
    <dialog class="workspace-dialog" id="{{ $cancelId }}" aria-labelledby="{{ $cancelId }}-title" @if ($retryCancel) data-reopen="true" @endif>
        <div class="workspace-dialog-head"><div><h2 id="{{ $cancelId }}-title">Batalkan pembayaran</h2><p class="hint">Cicilan akan kembali berstatus belum lunas.</p></div><button type="button" class="btn" data-dialog-close aria-label="Tutup modal">×</button></div>
        <div class="workspace-dialog-body">
            <div class="workspace-dialog-meta"><p><b>{{ $debt->name }}</b> · Cicilan ke-{{ $item->number }}</p><p>Nominal: @rupiah($item->amount)</p></div>
            <form method="post" action="{{ route('payments.cancel', [$debt, $item, $payment]) }}">
                @csrf @method('DELETE')
                <input type="hidden" name="workspace_modal" value="{{ $cancelId }}">
                @include('debts.partials.payment-return')
                <label>Alasan pembatalan<textarea name="reason" rows="3" maxlength="500" required>{{ $retryCancel && is_string($paymentRetry['reason'] ?? null) ? $paymentRetry['reason'] : '' }}</textarea></label>
                @if($retryCancel) @error('lifecycle') <span class="workspace-error">{{ $message }}</span> @enderror @endif
                @if($retryCancel) @error('reason') <span class="workspace-error">{{ $message }}</span> @enderror @endif
                <label class="lifecycle-check"><input type="checkbox" name="confirm" value="1" required @checked($retryCancel && ($paymentRetry['confirm'] ?? false))> Kembalikan cicilan ke belum lunas.</label>
                @if($retryCancel) @error('confirm') <span class="workspace-error">{{ $message }}</span> @enderror @endif
                <div class="formfoot"><button type="button" class="btn" data-dialog-close>Tutup</button><button type="submit" class="btn lifecycle-danger">Batalkan pembayaran</button></div>
            </form>
        </div>
    </dialog>
@else
    <span class="hint">Pulihkan dari arsip untuk koreksi.</span>
@endif
