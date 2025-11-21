<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'obs',
        'user_id', // Chave estrangeira
        'category_id',
        'status',
        // Laravel lida automaticamente com created_at e updated_at se não estiverem aqui.
    ];

    // Indica ao Laravel que não deve usar int nas chaves estrangeiras
    protected $casts = [
        'user_id' => 'integer',
    ];

    /**
     * Define o relacionamento: Um Item pertence a um User.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function photos()
    {
        // Assume que o modelo Photo existe e que a chave estrangeira é 'item_id'
        return $this->hasMany(Photo::class, 'item_id');
    }
}
