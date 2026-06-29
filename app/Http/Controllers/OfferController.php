<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Shipment;
use App\Notifications\OfferReceived;
use App\Notifications\OfferAccepted;
use App\Notifications\OfferRejected;
use Illuminate\Http\Request;

class OfferController extends Controller
{
    public function store(Request $request, $id)
    {
        $shipment = Shipment::find($id);

        if (!$shipment) {
            return response()->json(['message' => 'Shipment not found'], 404);
        }

        if ($shipment->status !== 'open') {
            return response()->json(['message' => 'Η αγγελία δεν δέχεται πλέον προσφορές.'], 400);
        }

        $existing = \App\Models\Offer::where('shipment_id', $shipment->id)
            ->where('carrier_id', $request->user()->id)
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Έχεις ήδη κάνει προσφορά για αυτή την αγγελία.'], 400);
        }

        $request->validate([
            'price'        => 'required|numeric|min:0',
            'notes'        => 'nullable|string',
            'vehicle_type' => 'required|string',
            'vehicle_plate'=> 'required|string',
            'phone'        => 'required|string',
            'availability' => 'required|date',
        ]);

        $offer = Offer::create([
            'shipment_id'   => $shipment->id,
            'carrier_id'    => $request->user()->id,
            'price'         => $request->price,
            'notes'         => $request->notes,
            'vehicle_type'  => $request->vehicle_type,
            'vehicle_plate' => $request->vehicle_plate,
            'phone'         => $request->phone,
            'availability'  => $request->availability,
        ]);

        $shipment->sender->notify(new OfferReceived(
            $shipment->id,
            $shipment->title,
            $request->user()->name,
            $offer->price
        ));

        return response()->json([
            'message' => 'Offer created successfully',
            'offer'   => $offer,
        ], 201);
    }

    public function accept(Request $request, $id)
    {
        $offer = Offer::with('shipment')->find($id);

        if (!$offer) {
            return response()->json(['message' => 'Offer not found'], 404);
        }

        if ($offer->shipment->sender_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $offer->update(['status' => 'accepted']);
        $offer->shipment->update(['status' => 'assigned']);

        // Reject all other pending offers for this shipment
        $offer->shipment->offers()
            ->where('id', '!=', $offer->id)
            ->where('status', 'pending')
            ->update(['status' => 'rejected']);

        $offer->carrier->notify(new OfferAccepted($offer->shipment->id, $offer->shipment->title));

        return response()->json([
            'message' => 'Offer accepted successfully',
            'offer'   => $offer,
        ]);
    }

    public function reject(Request $request, $id)
    {
        $offer = Offer::with('shipment')->find($id);

        if (!$offer) {
            return response()->json(['message' => 'Offer not found'], 404);
        }

        if ($offer->shipment->sender_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $offer->update(['status' => 'rejected']);

        $offer->carrier->notify(new OfferRejected($offer->shipment->id, $offer->shipment->title));

        return response()->json([
            'message' => 'Offer rejected successfully',
            'offer'   => $offer,
        ]);
    }

    public function myOffers(Request $request)
    {
        $offers = Offer::with([
            'shipment:id,title,origin_city,destination_city,weight_kg,pickup_date,status'
        ])
        ->where('carrier_id', $request->user()->id)
        ->orderBy('created_at', 'desc')
        ->get();

        return response()->json($offers);
    }
}