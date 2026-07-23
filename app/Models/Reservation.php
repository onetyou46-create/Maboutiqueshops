<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 
        'start_date', 
        'end_date',   
        'total_price', 
        'status',
        'client_name',  // Ajouté
        'client_phone', // Ajouté
        'note',         // Ajouté
    ];

    public function materials()
    {
        return $this->belongsToMany(Material::class, 'reservation_material')
                    ->withPivot('quantity', 'price') // 💡 Ajout de 'price' ici
                    ->withTimestamps();
    }
}