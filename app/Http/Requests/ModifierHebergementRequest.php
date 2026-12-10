<?php

namespace App\Http\Requests;

class ModifierHebergementRequest extends CreerHebergementRequest
{
    protected const PRESENCE = ['sometimes', 'required'];
}
