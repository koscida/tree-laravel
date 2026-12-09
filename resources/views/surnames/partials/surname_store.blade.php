<form method="POST" action="{{ route('surnames.store') }}">
    @csrf
    <input type="hidden" name="action" value="surname">
    <input type="hidden" name="redirect" value="{{ $redirect }}">
    <input type="hidden" name="redirectData" value="{{ $redirectData ?? null }}">
    <input type="hidden" name="surname" value="{{ $surname }}">
    <input type="hidden" name="fileUploadId" value="{!! (isset($file) && $file !== null ? $file->id : null) !!}">

    <button type="submit" class="btn btn-sm btn-outline-primary">Import Surname</button>
</form>
