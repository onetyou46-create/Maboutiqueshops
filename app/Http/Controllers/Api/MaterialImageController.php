<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Material;
use App\Models\MaterialImage;
use Illuminate\Support\Facades\File;

class MaterialImageController extends Controller
{
    // Ajouter des images à un matériel existant
    public function store(Request $request, $materialId)
    {
        // 1. Vérification : le matériel doit appartenir à l'utilisateur connecté
        $material = Material::where('user_id', $request->user()->id)->findOrFail($materialId);

        $request->validate([
            'images.*' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048', // 2Mo max par image
        ]);

        $uploadedImages = [];

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                // Création d'un nom unique
                $filename = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
                
                // Déplacement vers le dossier public
                $image->move(public_path('uploads/materials'), $filename);

                // Sauvegarde en base de données
                $imgEntry = MaterialImage::create([
                    'material_id' => $material->id,
                    'image_path' => '/uploads/materials/' . $filename,
                ]);

                $uploadedImages[] = $imgEntry;
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => count($uploadedImages) . ' image(s) ajoutée(s) avec succès.',
            'data' => $uploadedImages
        ], 201);
    }

    // Supprimer une image spécifique
    public function destroy(Request $request, $imageId)
    {
        // On récupère l'image et on vérifie la propriété via la relation au matériel
        $image = MaterialImage::whereHas('material', function($query) use ($request) {
            $query->where('user_id', $request->user()->id);
        })->findOrFail($imageId);

        // Suppression physique
        if (File::exists(public_path($image->image_path))) {
            File::delete(public_path($image->image_path));
        }

        $image->delete();

        return response()->json(['status' => 'success', 'message' => 'Image supprimée.']);
    }
}