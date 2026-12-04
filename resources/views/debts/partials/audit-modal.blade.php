@php
    $dialogId = 'audit-detail-'.$row->id;
    $detail = \App\Services\AuditPresenter::present($row->before_state, $row->after_state);
    $changeCount = count($detail['changed']);
    $scheduleCount = count($detail['schedule']['changed']);
@endphp
<button type="button" class="btn workspace-detail-button" data-dialog-open="{{ $dialogId }}" aria-haspopup="dialog"><x-icon name="eye" /> Detail</button>
<dialog class="workspace-dialog audit-dialog audit-readable" id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-title">
    <div class="workspace-dialog-head">
        <div><h2 id="{{ $dialogId }}-title">Detail perubahan</h2><p class="hint">{{ $actions[$row->action] ?? $row->action }}</p></div>
        <button type="button" class="btn" data-dialog-close aria-label="Tutup modal">×</button>
    </div>
    <div class="workspace-dialog-body">
        <div class="workspace-dialog-meta audit-meta">
            <div><span class="audit-kicker">MASTER HUTANG</span><h3>{{ $row->debt_name }}</h3><p class="mono">HTG-{{ $row->debt_id }}</p></div>
            <div><span class="audit-kicker">WAKTU PERUBAHAN</span><p>{{ \Carbon\Carbon::parse($row->created_at)->locale('id')->translatedFormat('j F Y H:i:s') }} WIB</p></div>
            @if ($row->reason)
                <div class="audit-reason"><span class="audit-kicker">ALASAN</span><p>{{ $row->reason }}</p></div>
            @endif
        </div>
        @if ($detail['before_status'] === 'invalid' || $detail['after_status'] === 'invalid')
            <p class="audit-note" role="status">Sebagian snapshot tidak dapat dibaca. Data yang tersedia ditampilkan tanpa menyimpulkan nilai yang hilang.</p>
        @elseif ($detail['before_status'] === 'absent' || $detail['after_status'] === 'absent')
            <p class="audit-note">{{ $detail['before_status'] === 'absent' ? 'Tidak ada snapshot sebelum tindakan ini.' : 'Tidak ada snapshot sesudah tindakan ini.' }}</p>
        @endif
        <section class="audit-section" aria-label="Perubahan utama">
            <div class="audit-section-head"><h3>Perubahan utama</h3><span class="audit-count">{{ $changeCount }} atribut</span></div>
            @if ($changeCount)
                @include('debts.partials.audit-comparison', ['entries' => $detail['changed'], 'isChanged' => true, 'isSchedule' => false])
            @else
                <p class="audit-note">Tidak ada perbedaan atribut yang tercatat pada snapshot.</p>
            @endif
        </section>
        @if ($detail['schedule']['available'])
            <section class="audit-section" aria-label="Jadwal cicilan">
                <div class="audit-section-head"><h3>Jadwal cicilan</h3><span class="audit-count">{{ $scheduleCount }} baris berbeda</span></div>
                @if ($scheduleCount)
                    @include('debts.partials.audit-comparison', ['entries' => $detail['schedule']['changed'], 'isChanged' => true, 'isSchedule' => true])
                @else
                    <p class="audit-note">Tidak ada perbedaan jadwal yang tercatat.</p>
                @endif
                @if (count($detail['schedule']['unchanged']))
                    <h4 class="audit-subhead">Jadwal tetap ({{ count($detail['schedule']['unchanged']) }} cicilan)</h4>
                    @include('debts.partials.audit-comparison', ['entries' => $detail['schedule']['unchanged'], 'isChanged' => false, 'isSchedule' => true])
                @endif
            </section>
        @endif
        @if (count($detail['unchanged']))
            <section class="audit-section" aria-label="Informasi lainnya">
                <div class="audit-section-head"><h3>Informasi lainnya</h3><span class="audit-count">Tidak berubah</span></div>
                @include('debts.partials.audit-comparison', ['entries' => $detail['unchanged'], 'isChanged' => false, 'isSchedule' => false])
            </section>
        @endif
        @if ($detail['has_reference_ids'])
            <p class="hint audit-note">ID referensi mengikuti snapshot asli. Nama kategori atau jenis hutang tidak tercatat dalam snapshot lama, sehingga tidak diganti dengan nama referensi saat ini.</p>
        @endif
        <p class="hint audit-note">“Tidak tercatat” berarti atribut tidak ada dalam snapshot, bukan bukti bahwa data dihapus.</p>
        <div class="formfoot"><button type="button" class="btn" data-dialog-close>Tutup</button></div>
    </div>
</dialog>
