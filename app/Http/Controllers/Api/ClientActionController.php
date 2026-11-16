<?php
// Achats, Favoris, Historique
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Achat;
use App\Models\Client;
use App\Models\Favori;
use App\Models\Historique;
use App\Models\Produit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientActionController extends Controller
{
    // --- ACHATS ---
    public function mesAchats(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof Client)) {
            return response()->json(['message' => 'Réservé aux clients.'], 403);
        }

        return response()->json(
            $user->achats()->with('produit.vendeur:id,nom_boutique')->latest()->get()
        );
    }

    public function acheter(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof Client)) {
            return response()->json(['message' => 'Seul un client peut effectuer un achat.'], 403);
        }

        $validated = $request->validate([
            'produit_id' => 'required|exists:produits,id',
            'quantite' => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($user, $validated) {
            $produit = Produit::lockForUpdate()->findOrFail($validated['produit_id']);

            if ($produit->stock < $validated['quantite']) {
                return response()->json(['message' => 'Stock insuffisant pour ce produit.'], 422);
            }

            // Décrémente le stock
            $produit->decrement('stock', $validated['quantite']);
            if ($produit->stock === 0) {
                $produit->update(['statut' => 'rupture']);
            }

            $achat = Achat::create([
                'client_id' => $user->id,
                'produit_id' => $produit->id,
                'quantite' => $validated['quantite'],
                'prix_unitaire' => $produit->prix,
                'statut_paiement' => 'paye',
            ]);

            return response()->json([
                'message' => 'Achat enregistré avec succès.',
                'achat' => $achat->load('produit'),
            ], 201);
        });
    }

    // --- FAVORIS ---
    public function mesFavoris(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof Client)) {
            return response()->json(['message' => 'Réservé aux clients.'], 403);
        }

        return response()->json($user->produitsFavoris()->with('vendeur:id,nom_boutique')->get());
    }

    public function toggleFavori(Request $request, $produitId)
    {
        $user = $request->user();
        if (!($user instanceof Client)) {
            return response()->json(['message' => 'Réservé aux clients.'], 403);
        }

        Produit::findOrFail($produitId);

        $favori = Favori::where('client_id', $user->id)
            ->where('produit_id', $produitId)
            ->first();

        if ($favori) {
            $favori->delete();
            return response()->json(['message' => 'Retiré des favoris.', 'favori' => false]);
        }

        Favori::create([
            'client_id' => $user->id,
            'produit_id' => $produitId,
        ]);

        return response()->json(['message' => 'Ajouté aux favoris.', 'favori' => true], 201);
    }

    // --- HISTORIQUE ---
    public function monHistorique(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof Client)) {
            return response()->json(['message' => 'Réservé aux clients.'], 403);
        }

        $historique = Historique::with('produit.vendeur:id,nom_boutique')
            ->where('client_id', $user->id)
            ->orderByDesc('consulte_le')
            ->limit(30)
            ->get();

        return response()->json($historique);
    }

    public function ajouterHistorique(Request $request, $produitId)
    {
        $user = $request->user();
        if (!($user instanceof Client)) {
            return response()->json(['message' => 'Réservé aux clients.'], 403);
        }

        Produit::findOrFail($produitId);

        $ligne = Historique::create([
            'client_id' => $user->id,
            'produit_id' => $produitId,
            'consulte_le' => now(),
        ]);

        return response()->json($ligne, 201);
    }
}
