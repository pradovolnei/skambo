<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Photo extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_id',
        'photo', // O campo que guarda o caminho/URL da imagem
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
