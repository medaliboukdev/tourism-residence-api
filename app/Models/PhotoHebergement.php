<?php

namespace App\Models;

use Database\Factories\PhotoHebergementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhotoHebergement extends Model
{
    /** @use HasFactory<PhotoHebergementFactory> */
    use HasFactory;

    protected $table = 'photos_hebergement';

    protected $fillable = ['url'];

    /** @return BelongsTo<Hebergement, $this> */
    public function hebergement(): BelongsTo
    {
        return $this->belongsTo(Hebergement::class);
    }
}
