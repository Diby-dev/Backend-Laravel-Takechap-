<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produit extends Model
{
    protected $table = 'produits';

    protected $fillable = [
        'vendeur_id',
        'nom',
        'type',
        'description',
        'prix',
        'stock',
        'image_url',
        'statut',
    ];

    protected $casts = [
        'prix' => 'decimal:2',
        'stock' => 'integer',
    ];

    // Appartient à un vendeur
    public function vendeur()
    {
        return $this->belongsTo(Vendeur::class, 'vendeur_id');
    }

    // Achats liés à ce produit
    public function achats()
    {
        return $this->hasMany(Achat::class, 'produit_id');
    }

    // Clients ayant mis ce produit en favori
    public function clientsFavoris()
    {
        return $this->belongsToMany(Client::class, 'favoris', 'produit_id', 'client_id');
    }
}
