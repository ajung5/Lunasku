@php($dialogId = 'audit-detail-'.$row->id)
<button type="button" class="btn workspace-detail-button" data-dialog-open="{{ $dialogId }}" aria-haspopup="dialog"><x-icon name="eye" /> Detail</button>
<dialog class="workspace-dialog audit-dialog" id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-title">
    <div class="workspace-dialog-head"><div><h2 id="{{ $dialogId }}-title">Detail perubahan</h2><p class="hint">{{ $actions[$row->action] ?? $row->action }}</p></div><button type="button" class="btn" data-dialog-close aria-label="Tutup modal">×</button></div>
    <div class="workspace-dialog-body">
        <div class="workspace-dialog-meta">
            <p><b>{{ $row->debt_name }}</b></p><p class="mono">HTG-{{ $row->debt_id }}</p>
            <p>{{ \Carbon\Carbon::parse($row->created_at)->translatedFormat('j F Y H:i:s') }}</p>
            @if($row->reason)<p><b>Alasan:</b> {{ $row->reason }}</p>@endif
        </div>
        @foreach (['Sebelum' => $row->before_state, 'Sesudah' => $row->after_state] as $label => $state)
            <section class="workspace-audit-state"><h3>{{ $label }}</h3>
                @if ($state !== null)<pre>{{ json_encode(json_decode($state, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                @else<p class="hint">Tidak ada data.</p>@endif
            </section>
        @endforeach
        <div class="formfoot"><button type="button" class="btn" data-dialog-close>Tutup</button></div>
    </div>
</dialog>
