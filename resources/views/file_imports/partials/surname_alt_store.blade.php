<form method="POST" action="{{ route('file_imports.surname_store', $file) }}">
    @csrf
    <input type="hidden" name="action" value="alternative">
    <input type="hidden" name="redirect" value="{{ $redirect }}">
    <input type="hidden" name="surname" value="{{ $surname }}">
    <div class="input-group input-group-sm flex-nowrap">
        <input type="number" name="canonical_id" class="form-control border border-secondary rounded-start"
                placeholder="Surname ID" aria-label="Canonical surname id"
                value="{{ old('canonical_id') }}" style="width: 120px; flex: 0 0 120px;">
        <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">Import as alt</button>
    </div>
    @error('canonical_id')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</form>
