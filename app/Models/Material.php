<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    use HasFactory;

    protected $fillable = [
    'user_id',
    'name',
    'description',
    'quantity',      
    'price', // <-- Modifié ici
    'category',      
    'image'        
];

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function images()
    {
        return $this->hasMany(\App\Models\MaterialImage::class);
    }

    public function user() 
    {
        return $this->belongsTo(User::class);
    }

    public function reservations()
    {
        return $this->belongsToMany(Reservation::class, 'reservation_material')
                    ->withPivot('quantity', 'price')
                    ->withTimestamps();
    }
}