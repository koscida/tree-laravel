@php($surname = is_array($surname) ? $surname : $surname->toArray())
<div class="btn-group">
    <button class="btn btn-secondary btn-sm dropdown-toggle p-1" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        Actions
    </button>
    <ul class="dropdown-menu px-1" style="z-index: 99">
        <li class="p-1">
            @include('surnames.partials.surname_store', [
                'surname' => $surname['surname'],
                'redirect' => $redirect,
                'redirectData' => $redirectData ?? null
            ])
        </li>
        <li class="p-1">
            @include('surnames.partials.surname_alt_store', [
                'surname' => $surname['surname'],
                'redirect' => $redirect,
                'redirectData' => $redirectData ?? null,
                'canonical_surname_id' => $canonical_surname_id ?? null
            ])
        </li>
    </ul>
</div>
