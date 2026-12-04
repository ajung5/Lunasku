<div class="audit-compare" role="table" aria-label="{{ $isSchedule ? 'Perbandingan jadwal cicilan' : 'Perbandingan atribut' }}">
    <div class="audit-compare-head" role="row">
        <span role="columnheader">{{ $isSchedule ? 'Cicilan' : 'Informasi' }}</span>
        <span role="columnheader">Sebelum</span><span role="columnheader">Sesudah</span>
    </div>
    @foreach ($entries as $entry)
        <div class="audit-compare-row {{ $isChanged ? 'audit-changed' : '' }}" role="row">
            <div class="audit-field" role="rowheader">{{ $entry['label'] }}</div>
            @foreach (['before' => 'Sebelum', 'after' => 'Sesudah'] as $side => $label)
                <div class="audit-value audit-{{ $side }}" role="cell">
                    <span class="audit-mobile-label" aria-hidden="true">{{ $label }}</span>
                    @foreach ((array) $entry[$side] as $line)
                        <span class="audit-value-line">{{ $line }}</span>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endforeach
</div>
