@php
    // Route parameters for the page that rendered this form; a scalar works as a single parameter.
    $redirectParams = (array) ($redirectData ?? []);
@endphp
<form method="POST" action="{{ route('surnames.store') }}">
    @csrf
    <input type="hidden" name="action" value="alternative">
    <input type="hidden" name="redirect" value="{{ $redirect }}">
    {{-- Submit each route parameter separately so routes with multiple parameters can be rebuilt. --}}
    @foreach ($redirectParams as $redirectParamKey => $redirectParamValue)
        <input type="hidden" name="redirectData[{{ $redirectParamKey }}]" value="{{ $redirectParamValue }}">
    @endforeach
    <input type="hidden" name="surname" value="{{ $surname }}">
    <input type="hidden" name="fileUploadId" value="{!! (isset($file) && $file !== null ? $file->id : null) !!}">


    <div class="input-group input-group-sm flex-nowrap">
        <input type="number" name="canonical_id" class="form-control border border-secondary rounded-start"
                placeholder="Surname ID" aria-label="Canonical surname id"
                value="{!! $canonical_surname_id ?? old('canonical_id') !!}" style="width: 120px; flex: 0 0 120px;">
        <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">Import as alt</button>
    </div>
    @error('canonical_id')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</form>
