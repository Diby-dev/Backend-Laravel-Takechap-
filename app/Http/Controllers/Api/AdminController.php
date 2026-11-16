<?php

// Gestion des Admins par le Super Admin

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SuperAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        if (!($request->user() instanceof SuperAdmin)) {
            return response()->json(['message' => 'Accès réservé au Super Admin.'], 403);
        }

        return response()->json(Admin::with('superAdmin:id,nom,prenom')->latest()->get());
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof SuperAdmin)) {
            return response()->json(['message' => 'Seul un Super Admin peut ajouter un Admin.'], 403);
        }

        $validated = $request->validate([
            'nom' => 'required|string|max:100',
            'prenom' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:admins,email',
            'mot_de_passe' => 'required|string|min:6',
        ]);

        $admin = Admin::create([
            'super_admin_id' => $user->id,
            'nom' => $validated['nom'],
            'prenom' => $validated['prenom'],
            'email' => $validated['email'],
            'mot_de_passe' => Hash::make($validated['mot_de_passe']),
        ]);

        return response()->json([
            'message' => 'Admin créé avec succès.',
            'admin' => $admin,
        ], 201);
    }

    public function destroy(Request $request, $id)
    {
        if (!($request->user() instanceof SuperAdmin)) {
            return response()->json(['message' => 'Accès réservé au Super Admin.'], 403);
        }

        $admin = Admin::findOrFail($id);
        $admin->delete();

        return response()->json(['message' => 'Admin supprimé.']);
    }
}
