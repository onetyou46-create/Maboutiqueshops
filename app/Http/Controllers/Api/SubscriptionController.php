<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class SubscriptionController extends Controller
{
    public function subscribe(Request $request)
    {
        $request->validate([
            'plan' => 'required|in:free,standard,premium',
            'transaction_id' => 'required|string',
        ]);

        $user = $request->user();
        $plan = $request->input('plan');
        $transactionId = $request->input('transaction_id');

        // Si c'est le forfait gratuit, pas besoin de vérifier de transaction
        if ($plan === 'free') {
            $user->plan_type = 'free';
            $user->subscription_ends_at = null;
            $user->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Forfait gratuit activé',
                'plan' => 'free'
            ]);
        }

        // 🔒 VÉRIFICATION DE LA TRANSACTION AUPRÈS DE KKHIAPAY
        // Montants synchronisés avec le Frontend (5000 et 15000 FCFA)
        $expectedAmount = $plan === 'standard' ? 5000 : 15000;

        // Appel à l'API officielle Kkiapay pour vérifier la transaction
        $response = Http::withHeaders([
            'x-private-key' => env('KKIAPAY_PRIVATE_KEY'), // Votre clé privée dans .env
        ])->get("https://api.kkiapay.me/api/v1/transactions/{$transactionId}");

        if ($response->successful()) {
            $transactionData = $response->json();

            // Vérifier si le paiement est bien validé et que le montant correspond
            $status = $transactionData['status'] ?? null;
            $amount = $transactionData['amount'] ?? 0;

            if ($status === 'SUCCESS' && $amount >= $expectedAmount) {
                // Tout est ok, on active l'abonnement pour 1 mois
                $user->plan_type = $plan;
                $user->subscription_ends_at = Carbon::now()->addMonth();
                $user->save();

                return response()->json([
                    'status' => 'success',
                    'message' => 'Abonnement validé et mis à jour avec succès',
                    'plan' => $user->plan_type
                ]);
            }
        }

        // Si la vérification échoue
        return response()->json([
            'status' => 'error',
            'message' => 'Paiement invalide ou non confirmé.'
        ], 400);
    }
}