<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Notifications\ShipmentStatusChanged;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'sender') {
            $shipments = Shipment::with('sender')
                ->where('sender_id', $user->id)
                ->get();

            $ratedIds = \App\Models\Rating::where('sender_id', $user->id)
                ->pluck('shipment_id')
                ->toArray();
            $shipments->each(fn($s) => $s->has_rated = in_array($s->id, $ratedIds));
        } else {
            $shipments = Shipment::with('sender')
                ->where('status', 'open')
                ->where('sender_id', '!=', $user->id)
                ->get();
        }

        return response()->json($shipments);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'            => 'required|string|max:255',
            'description'      => 'nullable|string',
            'origin_city'      => 'required|string',
            'destination_city' => 'required|string',
            'weight_kg'        => 'required|numeric|min:0',
            'volume_m3'        => 'nullable|numeric|min:0',
            'pickup_date'      => 'required|date',
            'pallets'          => 'nullable|integer|min:0',
            'length_m'         => 'nullable|numeric|min:0',
            'width_m'          => 'nullable|numeric|min:0',
            'height_m'         => 'nullable|numeric|min:0',
            'special_truck'    => 'nullable|boolean',
            'truck_type'       => 'nullable|string|max:100',
        ]);

        $shipment = Shipment::create([
            'sender_id'        => $request->user()->id,
            'title'            => $request->title,
            'description'      => $request->description,
            'origin_city'      => $request->origin_city,
            'destination_city' => $request->destination_city,
            'weight_kg'        => $request->weight_kg,
            'volume_m3'        => $request->volume_m3,
            'pickup_date'      => $request->pickup_date,
            'pallets'          => $request->pallets,
            'length_m'         => $request->length_m,
            'width_m'          => $request->width_m,
            'height_m'         => $request->height_m,
            'special_truck'    => $request->special_truck ?? false,
            'truck_type'       => $request->truck_type,
        ]);

        return response()->json([
            'message'  => 'Shipment created successfully',
            'shipment' => $shipment,
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $shipment = Shipment::with(['sender', 'offers.carrier'])->find($id);

        if (!$shipment) {
            return response()->json(['message' => 'Shipment not found'], 404);
        }

        $user = $request->user();

        // Carriers see only their own offer, not competitors' prices
        if ($user->id !== $shipment->sender_id) {
            $shipment->setRelation(
                'offers',
                $shipment->offers->where('carrier_id', $user->id)->values()
            );
        }

        return response()->json($shipment);
    }

    public function update(Request $request, $id)
    {
        $shipment = Shipment::find($id);

        if (!$shipment) {
            return response()->json(['message' => 'Shipment not found'], 404);
        }

        if ($shipment->sender_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($shipment->status !== 'open') {
            return response()->json(['message' => 'Δεν μπορείς να επεξεργαστείς αγγελία που βρίσκεται ήδη σε εξέλιξη.'], 400);
        }

        $request->validate([
            'title'            => 'sometimes|string|max:255',
            'description'      => 'sometimes|nullable|string',
            'origin_city'      => 'sometimes|string|max:100',
            'destination_city' => 'sometimes|string|max:100',
            'weight_kg'        => 'sometimes|numeric|min:0',
            'volume_m3'        => 'sometimes|nullable|numeric|min:0',
            'pickup_date'      => 'sometimes|date',
            'pallets'          => 'sometimes|nullable|integer|min:0',
            'length_m'         => 'sometimes|nullable|numeric|min:0',
            'width_m'          => 'sometimes|nullable|numeric|min:0',
            'height_m'         => 'sometimes|nullable|numeric|min:0',
            'special_truck'    => 'sometimes|boolean',
            'truck_type'       => 'sometimes|nullable|string|max:100',
        ]);

        $shipment->update($request->only([
            'title', 'description', 'origin_city', 'destination_city',
            'weight_kg', 'volume_m3', 'pickup_date', 'pallets',
            'length_m', 'width_m', 'height_m', 'special_truck', 'truck_type',
        ]));

        return response()->json([
            'message'  => 'Shipment updated successfully',
            'shipment' => $shipment,
        ]);
    }

    public function carrierActive(Request $request)
    {
        $user = $request->user();

        $shipments = Shipment::with(['sender', 'offers' => function ($q) use ($user) {
            $q->where('carrier_id', $user->id)->where('status', 'accepted');
        }])
        ->whereHas('offers', function ($q) use ($user) {
            $q->where('carrier_id', $user->id)->where('status', 'accepted');
        })
        ->whereIn('status', ['assigned', 'in_transit'])
        ->get();

        return response()->json($shipments);
    }

    public function updateStatus(Request $request, $id)
    {
        $shipment = Shipment::find($id);
        if (!$shipment) return response()->json(['message' => 'Shipment not found'], 404);

        $user = $request->user();
        $hasAccepted = $shipment->offers()
            ->where('carrier_id', $user->id)
            ->where('status', 'accepted')
            ->exists();

        if (!$hasAccepted) return response()->json(['message' => 'Unauthorized'], 403);

        $request->validate(['status' => 'required|in:in_transit,delivered']);

        $transitions = ['assigned' => 'in_transit', 'in_transit' => 'delivered'];
        if (($transitions[$shipment->status] ?? null) !== $request->status) {
            return response()->json(['message' => 'Μη έγκυρη αλλαγή κατάστασης.'], 400);
        }

        $shipment->update(['status' => $request->status]);

        $shipment->sender->notify(new ShipmentStatusChanged($shipment->id, $shipment->title, $request->status));

        return response()->json(['message' => 'Κατάσταση ενημερώθηκε.', 'shipment' => $shipment]);
    }

    public function destroy(Request $request, $id)
    {
        $shipment = Shipment::find($id);

        if (!$shipment) {
            return response()->json(['message' => 'Shipment not found'], 404);
        }

        if ($shipment->sender_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($shipment->status !== 'open') {
            return response()->json(['message' => 'Δεν μπορείς να διαγράψεις αγγελία που βρίσκεται ήδη σε εξέλιξη.'], 400);
        }

        $shipment->delete();

        return response()->json(['message' => 'Shipment deleted successfully']);
    }
}