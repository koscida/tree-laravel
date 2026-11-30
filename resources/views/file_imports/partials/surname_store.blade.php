<form method="POST" action="{{ route('file_imports.surname_store', $file) }}">
    @csrf
    <input type="hidden" name="action" value="surname">
    <input type="hidden" name="redirect" value="{{ $redirect }}">
    <input type="hidden" name="surname" value="{{ $surname }}">
    <button type="submit" class="btn btn-sm btn-outline-primary">Import Surname</button>
</form>
