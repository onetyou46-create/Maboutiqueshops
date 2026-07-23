<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Reservation;
use App\Models\Material;
use Illuminate\Support\Facades\DB;
use Exception;
use App\Notifications\ReservationEffectuee;

class ReservationController extends Controller
{
    // Récupérer l'historique des réservations de l'utilisateur connecté
    public function index(Request $request)
    {
        $user = $request->user();

        // Si aucun utilisateur n'est connecté, on renvoie une liste vide
        if (!$user) {
            return response()->json([], 401);
        }

        // On récupère toutes les réservations qui contiennent au moins un matériel
        $reservations = Reservation::whereHas('materials', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->with('materials')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($reservations);
    } 


    // Enregistrer une nouvelle réservation depuis le panier React
    public function store(Request $request)
    {
        \Log::info("DEBUG: La fonction store est bien appelée !");
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'materials' => 'required|array|min:1',
            'materials.*.material_id' => 'required|exists:materials,id',
            'materials.*.quantity' => 'required|integer|min:1',
            'client_name' => 'required|string|max:255',
            'client_phone' => 'required|string|max:20',
            'note' => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();

        try {
            $totalPrice = 0;
            $itemsData = [];

            foreach ($request->materials as $item) {
                $material = Material::findOrFail($item['material_id']);
                
                // Correction ici : remplacer price_per_day par price
                $totalPrice += $material->price * $item['quantity'];
                
                $itemsData[$item['material_id']] = [
                    'quantity' => $item['quantity'],
                    // Et correction ici aussi
                    'price' => $material->price,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // --- CALCUL DE L'ID COMMENÇANT À 1 POUR CHAQUE PROPRIÉTAIRE ---
            $premierMateriel = Material::find($request->materials[0]['material_id']);
            $providerId = $premierMateriel ? $premierMateriel->user_id : null;

            $dernierNumero = 0;
            if ($providerId) {
                $dernierNumero = Reservation::where('provider_id', $providerId)->max('provider_reservation_id') ?? 0;
            }
            $nouveauNumeroSequence = $dernierNumero + 1;
            // ---------------------------------------------------------------

            // Création de la réservation 
            $reservation = Reservation::create([
                'user_id' => null, 
                'provider_id' => $providerId,
                'provider_reservation_id' => $nouveauNumeroSequence,
                'start_date' => $request->start_date, 
                'end_date' => $request->end_date,
                'total_price' => $totalPrice,
                'status' => 'pending',
                'client_name' => $request->client_name,
                'client_phone' => $request->client_phone,
                'note' => $request->note,
            ]);

            $reservation->materials()->attach($itemsData);
            
            // --- DIAGNOSTIQUE & NOTIFICATION ---
            if ($premierMateriel && $premierMateriel->user && !empty($premierMateriel->user->email)) {
                try {
                    $premierMateriel->user->notify(new ReservationEffectuee($reservation));
                } catch (\Exception $e) {
                    \Log::error("Échec envoi mail réservation: " . $e->getMessage());
                }
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Réservation enregistrée avec succès !',
                'reservation_number' => $nouveauNumeroSequence
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la réservation : ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:accepted,rejected,completed',
        ]);

        $reservation = Reservation::with('materials')->findOrFail($id);
        $oldStatus = $reservation->status;
        $newStatus = $request->status;

        DB::transaction(function () use ($reservation, $oldStatus, $newStatus) {
            
            if ($oldStatus === 'pending' && $newStatus === 'accepted') {
                foreach ($reservation->materials as $material) {
                    $quantityOrdered = $material->pivot->quantity;
                    $material->quantity = max(0, $material->quantity - $quantityOrdered);
                    $material->save();
                }
            }

            if ($oldStatus === 'accepted' && $newStatus === 'completed') {
                foreach ($reservation->materials as $material) {
                    $quantityOrdered = $material->pivot->quantity;
                    $material->quantity += $quantityOrdered;
                    $material->save();
                }
            }

            if ($oldStatus === 'accepted' && $newStatus === 'rejected') {
                foreach ($reservation->materials as $material) {
                    $quantityOrdered = $material->pivot->quantity;
                    $material->quantity += $quantityOrdered;
                    $material->save();
                }
            }

            $reservation->status = $newStatus;
            $reservation->save();
        });

        return response()->json(['message' => 'Statut et stock mis à jour avec succès !']);
    }

    public function destroy(Request $request, $id)
    {
        $reservation = Reservation::with('materials')->findOrFail($id);

        DB::beginTransaction();

        try {
            if ($reservation->status === 'accepted') {
                foreach ($reservation->materials as $material) {
                    $quantityOrdered = $material->pivot->quantity;
                    $material->quantity += $quantityOrdered;
                    $material->save();
                }
            }

            $reservation->materials()->detach();
            $reservation->delete();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Commande supprimée avec succès !'
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la suppression : ' . $e->getMessage()
            ], 500);
        }
    }
}