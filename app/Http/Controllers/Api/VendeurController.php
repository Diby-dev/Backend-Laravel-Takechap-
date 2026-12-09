<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SuperAdmin;
use App\Models\Vendeur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class VendeurController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof SuperAdmin) && !($user instanceof Admin)) {
            return response()->json(['message' => 'Accès non autorisé.'], 403);
        }

        $vendeurs = Vendeur::with(['superAdmin:id,nom,prenom', 'admin:id,nom,prenom'])
            ->latest()
            ->get();

        return response()->json($vendeurs);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $isSuperAdmin = $user instanceof SuperAdmin;
        $isAdmin = $user instanceof Admin;

        if (!$isSuperAdmin && !$isAdmin) {
            return response()->json(['message' => 'Seul un Super Admin ou un Admin peut ajouter un vendeur.'], 403);
        }

        $validated = $request->validate([
            'nom' => 'required|string|max:100',
            'prenom' => 'required|string|max:100',
            'nom_boutique' => 'required|string|max:150|unique:vendeurs,nom_boutique',
            'email' => 'required|email|max:255|unique:vendeurs,email',
            'telephone' => 'nullable|string|max:30',
            'mot_de_passe' => 'required|string|min:6',
            'est_verifie' => 'nullable|boolean',
        ]);

        $vendeur = Vendeur::create([
            'super_admin_id' => $isSuperAdmin ? $user->id : null,
            'admin_id' => $isAdmin ? $user->id : null,
            'nom' => $validated['nom'],
            'prenom' => $validated['prenom'],
            'nom_boutique' => $validated['nom_boutique'],
            'email' => $validated['email'],
            'telephone' => $validated['telephone'] ?? null,
            'mot_de_passe' => Hash::make($validated['mot_de_passe']),
            'est_verifie' => $validated['est_verifie'] ?? true,
        ]);

        return response()->json([
            'message' => 'Vendeur créé avec succès.',
            'vendeur' => $vendeur,
        ], 201);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        if (!($user instanceof SuperAdmin) && !($user instanceof Admin)) {
            return response()->json(['message' => 'Action réservée au Super Admin ou à l’Admin.'], 403);
        }

        $vendeur = Vendeur::findOrFail($id);
        $vendeur->delete();
        Cache::forget('catalogue_public');
        Cache::forget('sitemap_xml');

        return response()->json(['message' => 'Vendeur supprimé avec succès.']);
    }
}
