<?php

// Catalogue public + CRUD Vendeur

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Produit;
use App\Models\Vendeur;
use Illuminate\Http\Request;

class ProduitController extends Controller
{
    // Catalogue public (accessible à tous)
    public function index(Request $request)
    {
        $query = Produit::with('vendeur:id,nom_boutique,est_verifie')
            ->where('statut', 'actif');

        if ($request->filled('search')) {
            $query->where('nom', 'ILIKE', '%' . $request->search . '%');
        }

        return response()->json($query->latest()->get());
    }

    public function show($id)
    {
        $produit = Produit::with('vendeur:id,nom_boutique,telephone,est_verifie')->findOrFail($id);
        return response()->json($produit);
    }

    // Produits du vendeur connecté
    public function mesProduits(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof Vendeur)) {
            return response()->json(['message' => 'Réservé aux vendeurs.'], 403);
        }

        return response()->json($user->produits()->latest()->get());
    }

    // Ajouter un produit (Vendeur connecté)
    public function store(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof Vendeur)) {
            return response()->json(['message' => 'Seul un vendeur peut publier un produit.'], 403);
        }

        $validated = $request->validate([
            'nom' => 'required|string|max:200',
            'description' => 'nullable|string',
            'prix' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'image_url' => 'nullable|string',
            'statut' => 'nullable|in:actif,rupture,archive',
        ]);

        $produit = $user->produits()->create([
            'nom' => $validated['nom'],
            'description' => $validated['description'] ?? null,
            'prix' => $validated['prix'],
            'stock' => $validated['stock'],
            'image_url' => $validated['image_url'] ?? null,
            'statut' => $validated['statut'] ?? 'actif',
        ]);

        return response()->json([
            'message' => 'Produit ajouté avec succès.',
            'produit' => $produit,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        $produit = Produit::findOrFail($id);

        if (!($user instanceof Vendeur) || $produit->vendeur_id !== $user->id) {
            return response()->json(['message' => 'Action non autorisée sur ce produit.'], 403);
        }

        $validated = $request->validate([
            'nom' => 'sometimes|string|max:200',
            'description' => 'nullable|string',
            'prix' => 'sometimes|numeric|min:0',
            'stock' => 'sometimes|integer|min:0',
            'image_url' => 'nullable|string',
            'statut' => 'sometimes|in:actif,rupture,archive',
        ]);

        $produit->update($validated);

        return response()->json([
            'message' => 'Produit mis à jour.',
            'produit' => $produit,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $produit = Produit::findOrFail($id);

        if (!($user instanceof Vendeur) || $produit->vendeur_id !== $user->id) {
            return response()->json(['message' => 'Action non autorisée sur ce produit.'], 403);
        }

        $produit->delete();

        return response()->json(['message' => 'Produit supprimé.']);
    }
}
