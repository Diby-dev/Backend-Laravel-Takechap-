<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientActionController;
use App\Http\Controllers\Api\ProduitController;
use App\Http\Controllers\Api\VendeurController;
use Illuminate\Support\Facades\Route;

// ============================================================================
// ROUTES PUBLIQUES
// ============================================================================
Route::post('/register', [AuthController::class, 'registerClient']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/produits', [ProduitController::class, 'index']);
Route::get('/produits/{id}', [ProduitController::class, 'show']);

// ============================================================================
// ROUTES PROTÉGÉES (AUTHENTIFICATION SANCTUM REQUISE)
// ============================================================================
Route::middleware('auth:sanctum')->group(function () {
    // Profil & Déconnexion
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Gestion des Admins (Super Admin uniquement)
    Route::get('/admins', [AdminController::class, 'index']);
    Route::post('/admins', [AdminController::class, 'store']);
    Route::delete('/admins/{id}', [AdminController::class, 'destroy']);

    // Gestion des Vendeurs (Super Admin & Admin)
    Route::get('/vendeurs', [VendeurController::class, 'index']);
    Route::post('/vendeurs', [VendeurController::class, 'store']);

    // Gestion des Produits (Vendeur connecté)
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
});
