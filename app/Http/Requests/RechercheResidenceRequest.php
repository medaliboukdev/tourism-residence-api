<?php

namespace App\Http\Requests;

use App\Data\CriteresRechercheResidence;
use App\Enums\TriResidence;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class RechercheResidenceRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return $this->query();
    }

    /** @return array<string, list<string|Enum>> */
    public function rules(): array
    {
        return [
            'nom' => ['nullable', 'string', 'max:255'],
            'destination' => ['nullable', 'string', 'max:255'],
            'type_hebergement' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'sort' => ['nullable', 'string', Rule::enum(TriResidence::class)],
            'direction' => ['nullable', 'string', 'in:asc,desc'],
            'page' => ['nullable', 'integer', 'min:1', 'max:'.CriteresRechercheResidence::PAGE_MAX],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.CriteresRechercheResidence::PAR_PAGE_MAX],
        ];
    }
}
