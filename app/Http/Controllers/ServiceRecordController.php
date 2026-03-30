<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ServiceRecord;
use App\Models\Vehicle;
use App\Helpers\ServiceThresholds;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class ServiceRecordController extends Controller
{
    // ── GET /api/vehicles/{id}/services ───────────────────────────────────────
    public function index($vehicleId)
    {
        $vehicle = Vehicle::find($vehicleId);
        if (!$vehicle) {
            return response()->json(['message' => 'Vehicle not found'], 404);
        }

        $records = ServiceRecord::where('vehicle_id', $vehicleId)
            ->orderBy('service_date', 'desc')
            ->get();

        return response()->json($records, 200);
    }

    // ── GET /api/users/{id}/pending-services ──────────────────────────────────
    public function pendingForUser($userId)
    {
        $records = ServiceRecord::whereHas('vehicle', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->where('status', 'pending')
            ->with('vehicle:id,plate_number,brand,model,type,mileage')
            ->orderBy('next_due_date', 'asc')
            ->get();

        // Optimization: Fetch all recent completed records for these vehicles in one go to reduce queries
        $vehicleIds = $records->pluck('vehicle_id')->unique();
        $allLastServices = ServiceRecord::whereIn('vehicle_id', $vehicleIds)
            ->where('status', 'completed')
            ->orderBy('service_date', 'desc')
            ->get()
            ->groupBy('vehicle_id');

        $records = $records->map(function ($r) use ($allLastServices) {
                // Find the most recent completed service of this exact type from the pre-fetched list
                $lastService = ($allLastServices->get($r->vehicle_id) ?? collect())
                    ->where('service_type', $r->service_type)
                    ->first();

                return [
                    'id'                   => $r->id,
                    'service_type'         => $r->service_type,
                    'next_due_date'        => $r->next_due_date,
                    'next_due_mileage'     => $r->next_due_mileage,
                    'status'               => $r->status,
                    'vehicle_id'           => $r->vehicle_id,
                    'plate_number'         => $r->vehicle->plate_number ?? '',
                    'brand'                => $r->vehicle->brand ?? '',
                    'model'                => $r->vehicle->model ?? '',
                    'type'                 => $r->vehicle->type ?? '',
                    'current_mileage'      => $r->vehicle->mileage ?? 0,
                    'last_service_date'    => $lastService ? $lastService->service_date : null,
                    'last_service_mileage' => $lastService ? $lastService->mileage_at_service : 0,
                ];
            });

        return response()->json($records, 200);
    }

    // ── POST /api/vehicles/{id}/services ──────────────────────────────────────
    // Logs a completed service, spawns a pending future record if applicable.
    public function store(Request $request, $vehicleId)
    {
        $vehicle = Vehicle::find($vehicleId);
        if (!$vehicle) {
            return response()->json(['message' => 'Vehicle not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'service_type'       => 'required|string',
            'service_date'       => 'required|date',
            'mileage_at_service' => 'nullable|numeric|min:0',
            'cost'               => 'required|numeric|min:0',
            'notes'              => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        // Check if migration has been run
        $hasMigration = Schema::hasColumn('service_records', 'status');

        // Override any existing pending record for same vehicle + service type
        if ($hasMigration) {
            ServiceRecord::where('vehicle_id', $vehicleId)
                ->where('service_type', $request->service_type)
                ->where('status', 'pending')
                ->update(['status' => 'overridden']);
        }

        // Create the completed record
        $data = [
            'vehicle_id'         => $vehicleId,
            'service_type'       => $request->service_type,
            'service_date'       => $request->service_date,
            'mileage_at_service' => $request->mileage_at_service ?? $vehicle->mileage,
            'cost'               => $request->cost,
            'notes'              => $request->notes,
        ];
        if ($hasMigration) {
            $data['status'] = 'completed';
        }
        $completed = ServiceRecord::create($data);

        $pending = null;

        // Spawn a pending future record (skip if migration not run, or for "Other")
        if ($hasMigration && ServiceThresholds::hasThreshold($request->service_type)) {
            $th = ServiceThresholds::get($request->service_type);
            $serviceDate = Carbon::parse($request->service_date);

            $nextDueDate    = $th['months']     ? $serviceDate->copy()->addMonths($th['months']) : null;
            $nextDueMileage = $th['mileage_km'] ? ($vehicle->mileage + $th['mileage_km'])        : null;

            $pending = ServiceRecord::create([
                'vehicle_id'         => $vehicleId,
                'service_type'       => $request->service_type,
                'service_date'       => $nextDueDate ? $nextDueDate->toDateString() : $serviceDate->addMonths(6)->toDateString(),
                'mileage_at_service' => 0,
                'cost'               => 0,
                'notes'              => null,
                'status'             => 'pending',
                'next_due_date'      => $nextDueDate ? $nextDueDate->toDateString() : null,
                'next_due_mileage'   => $nextDueMileage,
            ]);
        }

        return response()->json([
            'message'   => 'Service record added!',
            'completed' => $completed,
            'pending'   => $pending,
        ], 201);
    }

    // ── PATCH /api/services/{id}/complete ─────────────────────────────────────
    // Mark a pending service as completed (1-click "Already Done").
    public function markComplete(Request $request, $id)
    {
        $record = ServiceRecord::with('vehicle')->find($id);
        if (!$record || $record->status !== 'pending') {
            return response()->json(['message' => 'Pending record not found'], 404);
        }

        $vehicle = $record->vehicle;

        // Optionally update vehicle mileage if provided
        if ($request->has('mileage') && is_numeric($request->mileage) && $request->mileage >= ($vehicle->mileage ?? 0)) {
            $vehicle->update(['mileage' => $request->mileage]);
            $vehicle->refresh();
        }

        // Mark this one completed
        $record->update([
            'status'             => 'completed',
            'service_date'       => now()->toDateString(),
            'mileage_at_service' => $vehicle->mileage ?? 0,
            'cost'               => $request->input('cost', 0),
        ]);

        // Spawn next pending cycle
        $pending = null;
        if (ServiceThresholds::hasThreshold($record->service_type)) {
            $th   = ServiceThresholds::get($record->service_type);
            $now  = Carbon::now();
            $nextDueDate    = $th['months']     ? $now->copy()->addMonths($th['months']) : null;
            $nextDueMileage = $th['mileage_km'] ? (($vehicle->mileage ?? 0) + $th['mileage_km']) : null;

            $pending = ServiceRecord::create([
                'vehicle_id'         => $record->vehicle_id,
                'service_type'       => $record->service_type,
                'service_date'       => $nextDueDate ? $nextDueDate->toDateString() : $now->addMonths(6)->toDateString(),
                'mileage_at_service' => 0,
                'cost'               => 0,
                'notes'              => null,
                'status'             => 'pending',
                'next_due_date'      => $nextDueDate ? $nextDueDate->toDateString() : null,
                'next_due_mileage'   => $nextDueMileage,
            ]);
        }

        return response()->json([
            'message'   => 'Marked as completed and next cycle scheduled.',
            'completed' => $record,
            'pending'   => $pending,
        ]);
    }

    // ── PATCH /api/services/{id}/override ─────────────────────────────────────
    // Early repair: user did the service before the schedule.
    public function override(Request $request, $id)
    {
        $record = ServiceRecord::with('vehicle')->find($id);
        if (!$record) {
            return response()->json(['message' => 'Record not found'], 404);
        }

        $vehicle = $record->vehicle;

        // Mark the existing pending as overridden
        $record->update(['status' => 'overridden']);

        $validator = Validator::make($request->all(), [
            'service_date' => 'required|date',
            'cost'         => 'nullable|numeric|min:0',
            'notes'        => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Create new completed record for the early service
        $completed = ServiceRecord::create([
            'vehicle_id'         => $record->vehicle_id,
            'service_type'       => $record->service_type,
            'service_date'       => $request->service_date,
            'mileage_at_service' => $vehicle->mileage ?? 0,
            'cost'               => $request->cost ?? 0,
            'notes'              => $request->notes,
            'status'             => 'completed',
        ]);

        // Spawn next pending cycle from the early service date
        $pending = null;
        if (ServiceThresholds::hasThreshold($record->service_type)) {
            $th            = ServiceThresholds::get($record->service_type);
            $newServiceDate = Carbon::parse($request->service_date);
            $nextDueDate    = $th['months']     ? $newServiceDate->copy()->addMonths($th['months']) : null;
            $nextDueMileage = $th['mileage_km'] ? (($vehicle->mileage ?? 0) + $th['mileage_km'])   : null;

            $pending = ServiceRecord::create([
                'vehicle_id'         => $record->vehicle_id,
                'service_type'       => $record->service_type,
                'service_date'       => $nextDueDate ? $nextDueDate->toDateString() : $newServiceDate->addMonths(6)->toDateString(),
                'mileage_at_service' => 0,
                'cost'               => 0,
                'notes'              => null,
                'status'             => 'pending',
                'next_due_date'      => $nextDueDate ? $nextDueDate->toDateString() : null,
                'next_due_mileage'   => $nextDueMileage,
            ]);
        }

        return response()->json([
            'message'   => 'Override logged and next cycle scheduled.',
            'completed' => $completed,
            'pending'   => $pending,
        ]);
    }

    // ── PATCH /api/services/{id} ───────────────────────────────────────────────
    public function update(Request $request, $id)
    {
        $record = ServiceRecord::find($id);
        if (!$record) {
            return response()->json(['message' => 'Record not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'service_type' => 'nullable|string',
            'service_date' => 'nullable|date',
            'cost'         => 'nullable|numeric|min:0',
            'notes'        => 'nullable|string',
            'mileage'      => 'nullable|numeric|min:0',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->has('service_type')) $record->service_type = $request->service_type;
        if ($request->has('service_date')) $record->service_date = $request->service_date;
        if ($request->has('cost'))         $record->cost = $request->cost;
        if ($request->has('notes'))        $record->notes = $request->notes;
        if ($request->has('mileage'))      $record->mileage_at_service = $request->mileage;
        
        $record->save();

        return response()->json([
            'message' => 'Service record updated successfully',
            'record'  => $record
        ], 200);
    }

    // ── DELETE /api/services/{id} ──────────────────────────────────────────────
    public function destroy($id)
    {
        $record = ServiceRecord::find($id);
        if (!$record) {
            return response()->json(['message' => 'Record not found'], 404);
        }

        $record->delete();

        return response()->json(['message' => 'Service record deleted successfully'], 200);
    }
}
