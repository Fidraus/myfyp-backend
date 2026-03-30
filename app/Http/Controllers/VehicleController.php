<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Validator;

class VehicleController extends Controller
{
    // FUNCTION: Add a new Vehicle
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id'      => 'required|exists:users,id',
            'plate_number' => 'required|string|unique:vehicles',
            'brand'        => 'required|string',
            'model'        => 'required|string',
            'type'         => 'required|string',
            'mileage'      => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $validator->errors()
            ], 422);
        }

        $vehicle = Vehicle::create([
            'user_id'      => $request->user_id,
            'plate_number' => strtoupper($request->plate_number),
            'brand'        => $request->brand,
            'model'        => $request->model,
            'type'         => $request->type,
            'mileage'      => $request->mileage ?? 0,
        ]);

        return response()->json([
            'message' => 'Vehicle added successfully!',
            'vehicle' => $vehicle
        ], 201);
    }

    // FUNCTION: Update vehicle (e.g., mileage after a trip)
    public function update(Request $request, $id)
    {
        $vehicle = Vehicle::find($id);
        if (!$vehicle) {
            return response()->json(['message' => 'Vehicle not found'], 404);
        }

        $vehicle->update($request->only(['mileage', 'brand', 'model', 'plate_number', 'type']));

        return response()->json([
            'message' => 'Vehicle updated successfully',
            'vehicle' => $vehicle
        ], 200);
    }

    // FUNCTION: Get a single vehicle by ID
    public function show($id)
    {
        $vehicle = Vehicle::find($id);
        if (!$vehicle) {
            return response()->json(['message' => 'Vehicle not found'], 404);
        }
        return response()->json($vehicle, 200);
    }

    // FUNCTION: Get all vehicles for a specific student
    public function getUserVehicles($userId)
    {
        $vehicles = Vehicle::where('user_id', $userId)->get();
        return response()->json($vehicles, 200);
    }

    // FUNCTION: Delete a vehicle
    public function destroy($id)
    {
        $vehicle = Vehicle::find($id);
        if (!$vehicle) {
            return response()->json(['message' => 'Vehicle not found'], 404);
        }
        $vehicle->delete();
        return response()->json(['message' => 'Vehicle deleted successfully'], 200);
    }
}