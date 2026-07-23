<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MaterialController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MaterialImageController;
use App\Http\Controllers\Api\SubscriptionController;

// Routes Publiques
Route::get('/materials/{slug}', [MaterialController::class, 'getPublicMaterials']);
Route::post('/reservations', [ReservationController::class, 'store']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Routes Protégées
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::get('/provider/stats', [DashboardController::class, 'stats']);
    Route::post('/materials', [MaterialController::class, 'store']);
    Route::get('/my-materials', [MaterialController::class, 'myMaterials']);
    Route::post('/materials/{id}', [MaterialController::class, 'update']);
    Route::post('/materials/{id}/delete', [MaterialController::class, 'destroy']);
    Route::post('/materials/{id}/images', [MaterialImageController::class, 'store']);
    Route::delete('/material-images/{id}', [MaterialImageController::class, 'destroy']);
    Route::put('/reservations/{id}/status', [ReservationController::class, 'updateStatus']);
    
    // 🗑️ Route ajoutée pour supprimer une réservation / commande
    Route::delete('/reservations/{id}', [ReservationController::class, 'destroy']);

    Route::post('/subscribe', [SubscriptionController::class, 'subscribe']);

    // 🟢 Nouvelles routes pour la gestion des catégories / sessions personnalisées
    Route::get('/user/categories', [MaterialController::class, 'getCategories']);
    Route::post('/user/categories', [MaterialController::class, 'storeCategory']);
    Route::post('/user/categories/delete', [MaterialController::class, 'destroyCategory']);
});