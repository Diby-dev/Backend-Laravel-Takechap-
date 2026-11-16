<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Historique extends Model
{
    protected $table = 'historique';

    // La table historique utilise consulte_le au lieu de created_at / updated_at
    public $timestamps = false;

    protected $fillable = [
        'client_id',
        'produit_id',
        'consulte_le',
    ];

    protected $casts = [
        'consulte_le' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function produit()
    {
        return $this->belongsTo(Produit::class, 'produit_id');
    }
}
