@php
    // Route parameters for the page that rendered this form; a scalar works as a single parameter.
    $redirectParams = (array) ($redirectData ?? []);
@endphp
<form method="POST" action="{{ route('surnames.store') }}">
    @csrf
    <input type="hidden" name="action" value="surname">
    <input type="hidden" name="redirect" value="{{ $redirect }}">
    {{-- Submit each route parameter separately so routes with multiple parameters can be rebuilt. --}}
    @foreach ($redirectParams as $redirectParamKey => $redirectParamValue)
        <input type="hidden" name="redirectData[{{ $redirectParamKey }}]" value="{{ $redirectParamValue }}">
    @endforeach
    <input type="hidden" name="surname" value="{{ $surname }}">
    <input type="hidden" name="fileUploadId" value="{!! (isset($file) && $file !== null ? $file->id : null) !!}">

    <button type="submit" class="btn btn-sm btn-outline-primary">Import Surname</button>
</form>
