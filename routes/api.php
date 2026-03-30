<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\ServiceRecordController;

// ── Auth ──────────────────────────────────────────────────────────────────────
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

// ── Users ─────────────────────────────────────────────────────────────────────
Route::patch('/users/{id}', [UserController::class, 'update']);

// ── Vehicles ──────────────────────────────────────────────────────────────────
Route::post('/vehicles',           [VehicleController::class, 'store']);
Route::get('/vehicles/{id}',       [VehicleController::class, 'show']);
Route::get('/users/{id}/vehicles', [VehicleController::class, 'getUserVehicles']);
Route::patch('/vehicles/{id}',     [VehicleController::class, 'update']);
Route::delete('/vehicles/{id}',    [VehicleController::class, 'destroy']);

// ── Service Records ───────────────────────────────────────────────────────────
Route::get('/vehicles/{id}/services',     [ServiceRecordController::class, 'index']);
Route::post('/vehicles/{id}/services',    [ServiceRecordController::class, 'store']);
Route::patch('/services/{id}',            [ServiceRecordController::class, 'update']);
Route::delete('/services/{id}',           [ServiceRecordController::class, 'destroy']);

// ── Pending / Smart Reminders ─────────────────────────────────────────────────
Route::get('/users/{id}/pending-services',     [ServiceRecordController::class, 'pendingForUser']);
Route::patch('/services/{id}/complete',        [ServiceRecordController::class, 'markComplete']);
Route::patch('/services/{id}/override',        [ServiceRecordController::class, 'override']);