<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Produit;
use App\Models\SuperAdmin;
use App\Models\Vendeur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ProduitController extends Controller
{
    public function index(Request $request)
    {
        if ($request->filled('search')) {
            return response()->json(
                Produit::with('vendeur:id,nom_boutique,est_verifie')
                    ->where('statut', 'actif')
                    ->where('nom', 'ILIKE', '%' . $request->search . '%')
                    ->latest()
                    ->get()
            );
        }

        $produits = Cache::remember('catalogue_public', 30, function () {
            return Produit::with('vendeur:id,nom_boutique,est_verifie')
                ->where('statut', 'actif')
                ->latest()
                ->get();
        });

        return response()->json($produits);
    }

    public function sitemap()
    {
        $frontendUrl = rtrim(env('FRONTEND_URL', 'https://takechaptest1.vercel.app'), '/');

        $xml = Cache::remember('sitemap_xml', 600, function () use ($frontendUrl) {
            $produits = Produit::where('statut', 'actif')
                ->select('id', 'updated_at')
                ->latest('updated_at')
                ->get();

            $urls = [
                [
                    'loc' => "{$frontendUrl}/",
                    'lastmod' => now()->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '1.0',
                ],
                [
                    'loc' => "{$frontendUrl}/vendeur-inscription",
                    'lastmod' => null,
                    'changefreq' => 'monthly',
                    'priority' => '0.7',
                ],
            ];

            foreach ($produits as $produit) {
                $urls[] = [
                    'loc' => "{$frontendUrl}/produit/{$produit->id}",
                    'lastmod' => $produit->updated_at?->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '0.8',
                ];
            }

            $lines = [
                '<?xml version="1.0" encoding="UTF-8"?>',
                '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            ];

            foreach ($urls as $item) {
                $loc = htmlspecialchars($item['loc'], ENT_XML1, 'UTF-8');
                $lines[] = '  <url>';
                $lines[] = "    <loc>{$loc}</loc>";
                if (!empty($item['lastmod'])) {
                    $lastmod = htmlspecialchars($item['lastmod'], ENT_XML1, 'UTF-8');
                    $lines[] = "    <lastmod>{$lastmod}</lastmod>";
                }
                $lines[] = "    <changefreq>{$item['changefreq']}</changefreq>";
                $lines[] = "    <priority>{$item['priority']}</priority>";
                $lines[] = '  </url>';
            }

            $lines[] = '</urlset>';

            return implode("\n", $lines);
        });

        return response($xml, 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    // Liste complète des produits pour Super Admin et Admin
    public function allProduitsAdmin(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof SuperAdmin) && !($user instanceof Admin)) {
            return response()->json(['message' => 'Accès réservé aux administrateurs.'], 403);
        }

        return response()->json(
            Produit::with('vendeur:id,nom_boutique,nom,prenom')->latest()->get()
        );
    }

    public function show($id)
    {
        $produit = Produit::with('vendeur:id,nom_boutique,telephone,est_verifie')->findOrFail($id);
        return response()->json($produit);
    }

    public function mesProduits(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof Vendeur)) {
            return response()->json(['message' => 'Réservé aux vendeurs.'], 403);
        }

        return response()->json($user->produits()->latest()->get());
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof Vendeur)) {
            return response()->json(['message' => 'Seul un vendeur peut publier un produit.'], 403);
        }

        $validated = $request->validate([
            'nom'         => 'required|string|max:200',
            'type'        => 'required|string|max:100',
            'description' => 'nullable|string',
            'prix'        => 'required|numeric|min:0',
            'stock'       => 'required|integer|min:0',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'image_url'   => 'nullable|string|max:2048',
            'statut'      => 'nullable|in:actif,rupture,archive',
        ]);

        $imageUrl = $validated['image_url'] ?? null;

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('produits', 's3');
            $imageUrl = Storage::disk('s3')->url($path);
        }

        $produit = $user->produits()->create([
            'nom'         => $validated['nom'],
            'type'        => $validated['type'],
            'description' => $validated['description'] ?? null,
            'prix'        => $validated['prix'],
            'stock'       => $validated['stock'],
            'image_url'   => $imageUrl,
            'statut'      => $validated['statut'] ?? 'actif',
        ]);

        Cache::forget('catalogue_public');
        Cache::forget('sitemap_xml');

        return response()->json([
            'message' => 'Produit ajouté avec succès.',
            'produit' => $produit,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        $produit = Produit::findOrFail($id);

        $isAdminOrSuper = ($user instanceof SuperAdmin) || ($user instanceof Admin);
        $isOwnerVendeur = ($user instanceof Vendeur) && ($produit->vendeur_id === $user->id);

        if (!$isAdminOrSuper && !$isOwnerVendeur) {
            return response()->json(['message' => 'Action non autorisée sur ce produit.'], 403);
        }

        $validated = $request->validate([
            'nom'         => 'sometimes|string|max:200',
            'type'        => 'sometimes|string|max:100',
            'description' => 'nullable|string',
            'prix'        => 'sometimes|numeric|min:0',
            'stock'       => 'sometimes|integer|min:0',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'image_url'   => 'nullable|string|max:2048',
            'statut'      => 'sometimes|in:actif,rupture,archive',
        ]);

        if ($request->hasFile('image')) {
            // Supprime l'ancienne image du bucket s'il y en avait une
            if ($produit->image_url && str_contains($produit->image_url, '/produits/')) {
                $oldPath = 'produits/' . basename(parse_url($produit->image_url, PHP_URL_PATH));
                Storage::disk('s3')->delete($oldPath);
            }
            $path = $request->file('image')->store('produits', 's3');
            $validated['image_url'] = Storage::disk('s3')->url($path);
        }

        $produit->update($validated);
        Cache::forget('catalogue_public');
        Cache::forget('sitemap_xml');

        return response()->json([
            'message' => 'Produit mis à jour avec succès.',
            'produit' => $produit,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $produit = Produit::findOrFail($id);

        $isAdminOrSuper = ($user instanceof SuperAdmin) || ($user instanceof Admin);
        $isOwnerVendeur = ($user instanceof Vendeur) && ($produit->vendeur_id === $user->id);

        if (!$isAdminOrSuper && !$isOwnerVendeur) {
            return response()->json(['message' => 'Action non autorisée sur ce produit.'], 403);
        }

        if ($produit->image_url && str_contains($produit->image_url, '/produits/')) {
            $relativePath = 'produits/' . basename(parse_url($produit->image_url, PHP_URL_PATH));
            Storage::disk('s3')->delete($relativePath);
        }

        $produit->delete();
        Cache::forget('catalogue_public');
        Cache::forget('sitemap_xml');

        return response()->json(['message' => 'Produit supprimé.']);
    }
}
