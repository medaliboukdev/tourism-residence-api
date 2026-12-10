<?php

namespace App\Models;

use Database\Factories\ResidenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Residence extends Model
{
    /** @use HasFactory<ResidenceFactory> */
    use HasFactory;

    protected $fillable = [
        'nom',
        'destination',
        'description',
        'indice_popularite',
        'prix',
        'prix_promo',
    ];

    /** @return HasMany<Hebergement, $this> */
    public function hebergements(): HasMany
    {
        return $this->hasMany(Hebergement::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'indice_popularite' => 'integer',
            'prix' => 'decimal:2',
            'prix_promo' => 'decimal:2',
        ];
    }
}
