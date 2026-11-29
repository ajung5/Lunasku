<h2>Informasi hutang</h2>
<label>Nama hutang<input required name="name" maxlength="100" value="{{ old('name', $debt?->name) }}"
        placeholder="Misal, laptop kerja"></label>
<div class="duo"><label>Platform<select name="creditor_id" required>
            <option value="">Pilih platform</option>
            @foreach ($creditors as $c)
                <option value="{{ $c->id }}" @selected(old('creditor_id', $debt?->creditor_id) == $c->id)>
                    {{ $c->name }}</option>
            @endforeach
        </select>
        <a href="{{ route('catalog', 'pemberi') }}">+ Tambah platform</a></label>
    <label>Sumber<select name="channel">
            @foreach (['Online', 'Offline'] as $option)
                <option @selected(old('channel', $debt?->channel) === $option)>{{ $option }}</option>
            @endforeach
        </select>
    </label>
</div>
<div class="duo"><label>Kategori<select name="category_id" required>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected(old('category_id', $debt?->category_id) == $c->id)>
                    {{ $c->name }}</option>
            @endforeach
        </select>
    </label>
    <label>Jenis hutang<select name="debt_type_id" required>
            @foreach ($types as $t)
                <option value="{{ $t->id }}" @selected(old('debt_type_id', $debt?->debt_type_id) == $t->id)>
                    {{ $t->name }}</option>
            @endforeach
        </select></label>
</div>
