<?php

namespace App\Http\Requests;

class ModifierResidenceRequest extends CreerResidenceRequest
{
    protected const PRESENCE = ['sometimes', 'required'];
}
