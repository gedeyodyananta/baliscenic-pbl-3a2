<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FotoDestinasi extends Model
{
    protected $table      = 'foto_destinasi';
    protected $primaryKey = 'id_foto';

    protected $fillable = [
        'id_destinasi',
        'path_foto',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function destinasi(): BelongsTo
    {
        return $this->belongsTo(Destinasi::class, 'id_destinasi', 'id_destinasi');
    }
}
