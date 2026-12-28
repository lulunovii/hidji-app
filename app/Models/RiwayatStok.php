<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStok extends Model
{
    protected $fillable = [
        'bahan_id',
        'jenis',
        'jumlah',
        'stok_sebelum',
        'stok_sesudah',
        'alasan',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'float',
            'stok_sebelum' => 'float',
            'stok_sesudah' => 'float',
        ];
    }

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class, 'bahan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
