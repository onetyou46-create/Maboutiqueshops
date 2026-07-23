<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;


class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'plan_type',
        'subscription_ends_at',
        'company_name', // Ajouté
        'phone',        // Ajouté
        'slug', 

    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'subscription_ends_at' => 'datetime', // Convertit automatiquement en objet Carbon/Date
        'custom_categories' => 'array',
    ];

    /**
     * Un prestataire possède plusieurs matériels.
     */
    public function materials()
    {
        return $this->hasMany(Material::class);
    }



    /**
     * 💡 LE VERROU SAAS : Vérifie si le prestataire peut ajouter un matériel selon son plan.
     */
    public function canAddMoreMaterials(): bool
    {
        $currentMaterialsCount = $this->materials()->count();

        // Limites par forfait
        $limits = [
            'free' => 5,
            'standard' => 20,
            'premium' => 9999 // Illimité
        ];

        $userPlan = $this->plan_type;
        $maxAllowed = $limits[$userPlan] ?? 5;

        // Gestion de l'expiration
        if ($userPlan !== 'free' && $this->subscription_ends_at && $this->subscription_ends_at->isPast()) {
            return $currentMaterialsCount < $limits['free']; // Si expiré, bridage au mode gratuit
        }

        return $currentMaterialsCount < $maxAllowed;
    }
}