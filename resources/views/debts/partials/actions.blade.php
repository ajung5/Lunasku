<div class="lifecycle-actions">
    <a class="btn lifecycle-icon" href="{{ route('debts.show', $debt) }}" title="Detail"
        aria-label="Detail {{ $debt->name }}"><x-icon name="eye" /></a>
    @if ($debt->archived_at === null)
        <a class="btn lifecycle-icon" href="{{ route('debts.edit', $debt) }}" title="Edit"
            aria-label="Edit {{ $debt->name }}"><x-icon name="edit" /></a>
        @if ($paidCount === 0)
            <a class="btn lifecycle-danger lifecycle-icon" href="{{ route('debts.delete.confirm', $debt) }}"
                title="Hapus" aria-label="Hapus {{ $debt->name }}"><x-icon name="trash" /></a>
        @elseif ($paidCount === $totalCount && $totalCount > 0)
            <form method="post" action="{{ route('debts.archive.store', $debt) }}"
                data-lifecycle-confirm="Arsipkan hutang lunas ini?">
                @csrf @method('PATCH')
                <button class="btn lifecycle-icon" title="Arsipkan" aria-label="Arsipkan {{ $debt->name }}"><x-icon
                        name="archive" /></button>
            </form>
        @else
            <span class="btn lifecycle-icon opacity-40" title="Tidak dapat dihapus karena sudah ada pembayaran"
                aria-label="Hapus tidak tersedia"><x-icon name="lock" /></span>
        @endif
    @else
        <form method="post" action="{{ route('debts.unarchive', $debt) }}">
            @csrf @method('PATCH')
            <button class="btn" title="Keluarkan dari arsip"><x-icon name="restore" /> Pulihkan</button>
        </form>
    @endif
</div>
