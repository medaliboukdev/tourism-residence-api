<?php

namespace App\Models;

use Database\Factories\HebergementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hebergement extends Model
{
    /** @use HasFactory<HebergementFactory> */
    use HasFactory;

    protected $fillable = [
        'nom',
        'type',
        'stock',
        'capacite_maximale',
    ];

    /** @return BelongsTo<Residence, $this> */
    public function residence(): BelongsTo
    {
        return $this->belongsTo(Residence::class);
    }

    /** @return HasMany<PhotoHebergement, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(PhotoHebergement::class)->orderBy('id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'capacite_maximale' => 'integer',
        ];
    }
}
