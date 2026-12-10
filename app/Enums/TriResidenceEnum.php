<?php

namespace App\Enums;

enum TriResidenceEnum: string
{
    case Popularite = 'popularite';
    case Prix = 'prix';
    case Stock = 'stock';

    public function colonne(): string
    {
        return match ($this) {
            self::Popularite => 'indice_popularite',
            self::Prix => 'prix',
            self::Stock => 'stock_total',
        };
    }
}
