<?php

// StoreSurnameRequest.php

namespace App\Http\Requests;

class StoreSurnameRequest
{
    public function rules(): array
    {
        return [
            'action' => ['required', 'in:surname,alternative,bulk_surnames,bulk_alternatives'],
            'surname' => ['required_if:action,surname,alternative', 'string', 'max:255'],
            'surnames' => ['required_if:action,bulk_surnames,bulk_alternatives', 'array', 'min:1'],
            'surnames.*' => ['required', 'string', 'max:255'],
            'canonical_id' => ['required_if:action,alternative,bulk_alternatives', 'nullable', 'integer', 'exists:surnames,id'],
        ];
    }
}
