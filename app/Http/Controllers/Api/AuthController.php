<?php
//LE CONTROLEUR D'AUTHENTIFICATION PERMETTANT L'ENREGISTREMENT DES CLIENTS, LA CONNECTION VIA UN LOGIN POUR LES 4 ROLES (SUPER ADMIN, ADMIN, VENDEUR, CLIENT)
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Client;
use App\Models\SuperAdmin;
use App\Models\Vendeur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Inscription publique (réservée aux Clients)
     */
    public function registerClient(Request $request)
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:100',
            'prenom' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:clients,email',
            'telephone' => 'nullable|string|max:30',
            'adresse' => 'nullable|string',
            'mot_de_passe' => 'required|string|min:6',
        ]);

        $client = Client::create([
            'nom' => $validated['nom'],
            'prenom' => $validated['prenom'],
            'email' => $validated['email'],
            'telephone' => $validated['telephone'] ?? null,
            'adresse' => $validated['adresse'] ?? null,
            'mot_de_passe' => Hash::make($validated['mot_de_passe']),
        ]);

        $token = $client->createToken('auth_token', ['role:client'])->plainTextToken;

        return response()->json([
            'message' => 'Compte client créé avec succès.',
            'role' => 'client',
            'user' => $client,
            'token' => $token,
        ], 201);
    }

    /**
     * Connexion unifiée pour les 4 rôles
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'mot_de_passe' => 'required|string',
            'role' => 'nullable|in:super_admin,admin,vendeur,client',
        ]);

        $rolesMap = [
            'super_admin' => SuperAdmin::class,
            'admin' => Admin::class,
            'vendeur' => Vendeur::class,
            'client' => Client::class,
        ];

        // Si le rôle est précisé, on cherche uniquement dans cette table, sinon on cherche partout
        $searchRoles = $request->filled('role')
            ? [$request->role => $rolesMap[$request->role]]
            : $rolesMap;

        foreach ($searchRoles as $roleName => $modelClass) {
            $user = $modelClass::where('email', $request->email)->first();

            if ($user && Hash::check($request->mot_de_passe, $user->mot_de_passe)) {
                $token = $user->createToken('auth_token', ["role:{$roleName}"])->plainTextToken;

                return response()->json([
                    'message' => 'Connexion réussie.',
                    'role' => $roleName,
                    'user' => $user,
                    'token' => $token,
                ]);
            }
        }

        return response()->json([
            'message' => 'Email ou mot de passe incorrect.',
        ], 401);
    }

    /**
     * Récupérer le profil connecté
     */
    public function me(Request $request)
    {
        $user = $request->user();
        $role = match (true) {
            $user instanceof SuperAdmin => 'super_admin',
            $user instanceof Admin => 'admin',
            $user instanceof Vendeur => 'vendeur',
            $user instanceof Client => 'client',
            default => 'inconnu',
        };

        return response()->json([
            'role' => $role,
            'user' => $user,
        ]);
    }

    /**
     * Déconnexion (révocation du token actuel)
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Déconnexion réussie.',
        ]);
    }
}
