<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Material;
use App\Models\Reservation;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return response()->json(['message' => 'Utilisateur non authentifié'], 401);
            }

            // 🔒 VÉRIFICATION DE L'EXPIRATION DE L'ABONNEMENT PAYANT
            // On suppose ici qu'un utilisateur a un champ 'is_subscription_active' ou qu'on vérifie une date limite de paiement
            if ($user->subscription_ends_at && Carbon::now()->greaterThan($user->subscription_ends_at)) {
                return response()->json([
                    'status' => 'expired',
                    'message' => '❌ Votre abonnement a expiré. Vous ne pouvez plus accéder au tableau de bord tant que vous n\'avez pas renouvelé votre forfait.'
                ], 403);
            }

            $slug = $user->slug ?? '';

            // 1. Total des matériels
            $totalMaterials = Material::where('user_id', $user->id)->count();

            // 2. Récupération des réservations
            $reservations = Reservation::whereHas('materials', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->with(['materials' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            }])->get();

            $totalEarnings = 0;
            $formattedOrders = [];

            foreach ($reservations as $order) {
                foreach ($order->materials as $material) {
                    $pivotPrice = $material->pivot->price ?? $material->pivot->unit_price ?? 0;
                    $pivotQty = $material->pivot->quantity ?? 0;
                    
                    $linePrice = $pivotQty * $pivotPrice;

                    if (in_array($order->status, ['accepted', 'completed'])) {
                        $totalEarnings += $linePrice;
                    }

                    $formattedOrders[] = [
                        'id' => $order->id,
                        'material_name' => $material->name ?? 'N/A',
                        'quantity' => $pivotQty,
                        'price' => $linePrice, 
                        'status' => $order->status,
                    ];
                }
            }

            return response()->json([
                'total_materials' => $totalMaterials,
                'total_earnings' => $totalEarnings,
                'plan' => $user->plan_type ?? 'Standard',
                'slug' => $slug,
                'orders' => $formattedOrders
            ]);

        } catch (\Exception $e) {
            Log::error("Erreur Dashboard stats: " . $e->getMessage());
            return response()->json([
                'message' => 'Erreur serveur lors du chargement du dashboard',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}