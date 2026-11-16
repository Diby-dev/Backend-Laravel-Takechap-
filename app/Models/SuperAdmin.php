<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class SuperAdmin extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'super_admins';

    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'mot_de_passe',
    ];

    protected $hidden = [
        'mot_de_passe',
    ];

    public function getAuthPassword()
    {
        return $this->mot_de_passe;
    }

    // Un super_admin ajoute un ou plusieurs admins
    public function admins()
    {
        return $this->hasMany(Admin::class, 'super_admin_id');
    }

    // Un super_admin ajoute un ou plusieurs vendeurs
    public function vendeurs()
    {
        return $this->hasMany(Vendeur::class, 'super_admin_id');
    }
}
