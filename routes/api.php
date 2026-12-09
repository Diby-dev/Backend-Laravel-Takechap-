<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientActionController;
use App\Http\Controllers\Api\ProduitController;
use App\Http\Controllers\Api\VendeurController;
use App\Models\Admin;
use App\Models\SuperAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// ============================================================================
// ROUTES PUBLIQUES
// ============================================================================
Route::post('/register', [AuthController::class, 'registerClient']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/produits', [ProduitController::class, 'index']);
Route::get('/produits/{id}', [ProduitController::class, 'show']);
Route::get('/sitemap.xml', [ProduitController::class, 'sitemap']);

// ============================================================================
// ROUTES PROTÉGÉES (AUTHENTIFICATION SANCTUM REQUISE)
// ============================================================================
Route::middleware('auth:sanctum')->group(function () {
    // Profil & Déconnexion
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Vue globale Dashboard Admin & Superadmin
    Route::get('/admin/dashboard', function (Request $request) {
        $user = $request->user();
        if (!($user instanceof SuperAdmin) && !($user instanceof Admin)) {
            return response()->json(['message' => 'Accès réservé aux administrateurs.'], 403);
        }

        $superadmins = DB::table('super_admins')
            ->select('id', 'nom', 'prenom', 'email', 'created_at')
            ->orderByDesc('id')
            ->get();

        $admins = DB::table('admins')
            ->select('id', 'super_admin_id', 'nom', 'prenom', 'email', 'created_at')
            ->orderByDesc('id')
            ->get();

        $vendeurs = DB::table('vendeurs')
            ->select(
                'id',
                'super_admin_id',
                'admin_id',
                'nom',
                'prenom',
                'nom_boutique',
                'email',
                'telephone',
                'est_verifie',
                'created_at'
            )
            ->orderByDesc('id')
            ->get();

        $boutiques = $vendeurs->map(function ($v) {
            return [
                'id' => $v->id,
                'nom_boutique' => $v->nom_boutique,
                'est_verifie' => (bool) $v->est_verifie,
                'vendeur_nom' => trim(($v->prenom ?? '') . ' ' . ($v->nom ?? '')),
                'vendeur_email' => $v->email,
                'telephone' => $v->telephone,
            ];
        })->values();

        $produits = DB::table('produits')
            ->leftJoin('vendeurs', 'produits.vendeur_id', '=', 'vendeurs.id')
            ->select(
                'produits.id',
                'produits.vendeur_id',
                'produits.nom',
                'produits.description',
                'produits.prix',
                'produits.stock',
                'produits.image_url',
                'produits.statut',
                'vendeurs.nom_boutique',
                'vendeurs.est_verifie'
            )
            ->orderByDesc('produits.id')
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'vendeur_id' => $p->vendeur_id,
                    'nom' => $p->nom,
                    'description' => $p->description,
                    'prix' => $p->prix,
                    'stock' => $p->stock,
                    'image_url' => $p->image_url,
                    'statut' => $p->statut,
                    'vendeur' => [
                        'id' => $p->vendeur_id,
                        'nom_boutique' => $p->nom_boutique,
                        'est_verifie' => (bool) $p->est_verifie,
                    ],
                ];
            })->values();

        return response()->json([
            'superadmins' => $superadmins,
            'admins' => $admins,
            'vendeurs' => $vendeurs,
            'boutiques' => $boutiques,
            'produits' => $produits,
        ]);
    });

    // Gestion des Admins (Super Admin uniquement)
    Route::get('/admins', [AdminController::class, 'index']);
    Route::post('/admins', [AdminController::class, 'store']);
    Route::delete('/admins/{id}', [AdminController::class, 'destroy']);

    // Gestion des Vendeurs (Super Admin & Admin)
    Route::get('/vendeurs', [VendeurController::class, 'index']);
    Route::post('/vendeurs', [VendeurController::class, 'store']);
    Route::delete('/vendeurs/{id}', [VendeurController::class, 'destroy']);

    // Gestion des Produits (Admin/SuperAdmin + Vendeur connecté)
    Route::get('/admin/produits', [ProduitController::class, 'allProduitsAdmin']);
    Route::get('/vendeur/produits', [ProduitController::class, 'mesProduits']);
    Route::post('/produits', [ProduitController::class, 'store']);
    Route::put('/produits/{id}', [ProduitController::class, 'update']);
    Route::delete('/produits/{id}', [ProduitController::class, 'destroy']);

    // Actions Client : Achats, Favoris, Historique
    Route::get('/client/achats', [ClientActionController::class, 'mesAchats']);
    Route::post('/client/achats', [ClientActionController::class, 'acheter']);

    Route::get('/client/favoris', [ClientActionController::class, 'mesFavoris']);
    Route::post('/client/favoris/{produitId}', [ClientActionController::class, 'toggleFavori']);

    Route::get('/client/historique', [ClientActionController::class, 'monHistorique']);
    Route::post('/client/historique/{produitId}', [ClientActionController::class, 'ajouterHistorique']);
});
