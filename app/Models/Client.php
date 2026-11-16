<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Client extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'clients';

    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'telephone',
        'adresse',
        'mot_de_passe',
    ];

    protected $hidden = [
        'mot_de_passe',
    ];

    public function getAuthPassword()
    {
        return $this->mot_de_passe;
    }

    // Achats réalisés par le client
    public function achats()
    {
        return $this->hasMany(Achat::class, 'client_id');
    }

    // Produits achetés directement (via la table pivot achats)
    public function produitsAchetes()
    {
        return $this->belongsToMany(Produit::class, 'achats', 'client_id', 'produit_id')
                    ->withPivot(['id', 'quantite', 'prix_unitaire', 'statut_paiement', 'created_at']);
    }

    // Lignes de favoris
    public function favoris()
    {
        return $this->hasMany(Favori::class, 'client_id');
    }

    // Produits en favoris directement
    public function produitsFavoris()
    {
        return $this->belongsToMany(Produit::class, 'favoris', 'client_id', 'produit_id')
                    ->withPivot('created_at');
    }

    // Historique de consultation du client
    public function historique()
    {
        return $this->hasMany(Historique::class, 'client_id');
    }
}
