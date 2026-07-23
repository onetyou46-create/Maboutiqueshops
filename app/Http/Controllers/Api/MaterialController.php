<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use App\Models\MaterialImage;

class MaterialController extends Controller
{
    // ============================
    // Gestion des catégories personnalisées de l'utilisateur
    // ============================
    public function getCategories(Request $request)
    {
        $user = $request->user();
        $categories = $user->custom_categories ?? ["Général", "Bâche", "Chaise", "Sono"];
        return response()->json($categories);
    }

    public function storeCategory(Request $request)
    {
        $request->validate(['category' => 'required|string|max:50']);
        $user = $request->user();

        $categories = $user->custom_categories ?? ["Général", "Bâche", "Chaise", "Sono"];
        $newCategory = trim($request->category);

        if (!in_array($newCategory, $categories)) {
            $categories[] = $newCategory;
            $user->custom_categories = $categories;
            $user->save();
        }

        return response()->json(['status' => 'success', 'categories' => $categories]);
    }

    public function destroyCategory(Request $request)
    {
        $request->validate(['category' => 'required|string']);
        $user = $request->user();

        $categories = $user->custom_categories ?? ["Général", "Bâche", "Chaise", "Sono"];
        $categoryToDelete = $request->category;

        if ($categoryToDelete !== "Général") {
            $categories = array_values(array_filter($categories, fn($cat) => $cat !== $categoryToDelete));
            $user->custom_categories = $categories;
            $user->save();
        }

        return response()->json(['status' => 'success', 'categories' => $categories]);
    }

    // ============================
    // Catalogue public
    // ============================
    public function getPublicMaterials(Request $request, $slug)
    {
        $user = User::where('slug', $slug)->first();

        if (!$user) {
            return response()->json(['message' => 'Entreprise non trouvée'], 404);
        }

        $query = Material::with('images')->where('user_id', $user->id);

        if ($request->has('category') && $request->category !== 'all') {
            $category = $request->category;
            $allowedCategories = $user->custom_categories ?? ["Général", "Bâche", "Chaise", "Sono"];
            
            // Sécurité anti-pluralisation dynamique
            if (str_ends_with($category, 's') && !in_array($category, ['Général'])) {
                $singular = rtrim($category, 's');
                if (in_array($singular, $allowedCategories)) {
                    $category = $singular;
                }
            }

            $query->where('category', $category);
        }

        $materials = $query->get();

        return response()->json([
            'provider_name'  => $user->company_name, 
            'provider_phone' => $user->phone,        
            'materials'      => $materials,
            'categories'     => $user->custom_categories ?? ["Général", "Bâche", "Chaise", "Sono"]
        ]);
    }

    // ============================
    // Matériels de l'utilisateur
    // ============================
    public function myMaterials(Request $request)
    {
        $user = $request->user();
        $query = Material::with('images')->where('user_id', $user->id);

        if ($request->has('category') && $request->category !== 'all') {
            $category = $request->category;
            $allowedCategories = $user->custom_categories ?? ["Général", "Bâche", "Chaise", "Sono"];
            
            if (str_ends_with($category, 's') && !in_array($category, ['Général'])) {
                $singular = rtrim($category, 's');
                if (in_array($singular, $allowedCategories)) {
                    $category = $singular;
                }
            }

            $query->where('category', $category);
        }

        return response()->json(
            $query->orderBy('created_at', 'desc')->get()
        );
    }

    // ============================
    // Ajouter un matériel
    // ============================
    public function store(Request $request)
    {
        $user = $request->user(); 

        // 🔒 VÉRIFICATION DE LA LIMITE SELON LE FORFAIT
        if ($user->plan_type === 'free') {
            $materialsCount = Material::where('user_id', $user->id)->count();
            
            if ($materialsCount >= 4) {
                return response()->json([
                    'status' => 'error',
                    'message' => '❌ Votre forfait gratuit est limité à 4 matériels maximum. Veuillez passer à un forfait supérieur pour ajouter plus d\'articles.'
                ], 403);
            }
        } elseif ($user->plan_type === 'standard') {
            $materialsCount = Material::where('user_id', $user->id)->count();
            
            if ($materialsCount >= 20) {
                return response()->json([
                    'status' => 'error',
                    'message' => '❌ Votre forfait Standard est limité à 20 articles. Passez au forfait Premium pour un catalogue illimité.'
                ], 403);
            }
        }
        // Pour 'premium', pas de limite (laisser passer)

        $request->validate([
            'name' => 'required|string|max:255',
            'quantity' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'category' => 'nullable|string',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $material = Material::create([
            'user_id' => $user->id,
            'name' => $request->name,
            'description' => $request->description,
            'quantity' => $request->quantity,
            'price' => $request->price, // <-- Enregistre dans 'price'
            'category' => $request->category ?? 'Général'
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/materials'), $filename);
                
                MaterialImage::create([
                    'material_id' => $material->id,
                    'image_path' => '/uploads/materials/' . $filename
                ]);
            }
        }

        return response()->json(['status' => 'success', 'message' => 'Matériel ajouté !', 'data' => $material]);
    } 

    // ============================
    // Modifier un matériel
    // ============================
    public function update(Request $request, $id)
    {
        $material = Material::where('user_id', $request->user()->id)->findOrFail($id);

        $material->update([
            'name' => $request->name ?? $material->name,
            'description' => $request->description ?? $material->description,
            'quantity' => $request->quantity ?? $material->quantity,
            'price' => $request->price ?? $material->price, // <-- Mise à jour de 'price'
            'category' => $request->category ?? $material->category
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/materials'), $filename);
                
                MaterialImage::create([
                    'material_id' => $material->id,
                    'image_path' => '/uploads/materials/' . $filename
                ]);
            }
        }

        return response()->json(['status' => 'success', 'message' => 'Matériel mis à jour !']);
    }

    // ============================
    // Supprimer un matériel
    // ============================
    public function destroy(Request $request, $id)
    {
        $material = Material::where('user_id', $request->user()->id)->findOrFail($id);

        foreach ($material->images as $img) {
            if (File::exists(public_path($img->image_path))) {
                File::delete(public_path($img->image_path));
            }
            $img->delete();
        }

        if ($material->image && File::exists(public_path($material->image))) {
            File::delete(public_path($material->image));
        }

        $material->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Matériel et ses images supprimés avec succès.'
        ]);
    }
}