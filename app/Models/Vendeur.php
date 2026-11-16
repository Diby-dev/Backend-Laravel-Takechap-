<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Vendeur extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'vendeurs';

    protected $fillable = [
        'super_admin_id',
        'admin_id',
        'nom',
        'prenom',
        'nom_boutique',
        'email',
        'telephone',
        'mot_de_passe',
        'est_verifie',
    ];

    protected $hidden = [
        'mot_de_passe',
    ];

    protected $casts = [
        'est_verifie' => 'boolean',
    ];

    public function getAuthPassword()
    {
        return $this->mot_de_passe;
    }

    // Créateur potentiel : super_admin
    public function superAdmin()
    {
        return $this->belongsTo(SuperAdmin::class, 'super_admin_id');
    }

    // Créateur potentiel : admin
    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    // Un vendeur vend un ou plusieurs produits
    public function produits()
    {
        return $this->hasMany(Produit::class, 'vendeur_id');
    }
}
