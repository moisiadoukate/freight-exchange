<?php

namespace App\Http\Controllers;

use App\Models\Rating;
use App\Models\Shipment;
use App\Notifications\NewRating;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function store(Request $request, $shipmentId)
    {
        $shipment = Shipment::with('offers')->find($shipmentId);

        if (!$shipment) {
            return response()->json(['message' => 'Shipment not found'], 404);
        }

        if ($shipment->sender_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($shipment->status !== 'delivered') {
            return response()->json(['message' => 'Η αγγελία δεν έχει παραδοθεί ακόμα.'], 400);
        }

        $acceptedOffer = $shipment->offers->where('status', 'accepted')->first();
        if (!$acceptedOffer) {
            return response()->json(['message' => 'Δεν βρέθηκε αποδεκτή προσφορά.'], 400);
        }

        $existing = Rating::where('shipment_id', $shipmentId)
            ->where('sender_id', $request->user()->id)
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Έχεις ήδη αξιολογήσει αυτή τη μεταφορά.'], 400);
        }

        $request->validate([
            'stars'   => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
        ]);

        $rating = Rating::create([
            'shipment_id' => $shipmentId,
            'carrier_id'  => $acceptedOffer->carrier_id,
            'sender_id'   => $request->user()->id,
            'stars'       => $request->stars,
            'comment'     => $request->comment,
        ]);

        \App\Models\User::find($acceptedOffer->carrier_id)
            ->notify(new NewRating($shipmentId, $shipment->title, $request->stars, $request->user()->name));

        return response()->json([
            'message' => 'Αξιολόγηση καταχωρήθηκε επιτυχώς.',
            'rating'  => $rating,
        ], 201);
    }

    public function carrierRatings($carrierId)
    {
        $ratings = Rating::with('sender', 'shipment')
            ->where('carrier_id', $carrierId)
            ->orderByDesc('created_at')
            ->get();

        $avg = $ratings->avg('stars');

        return response()->json([
            'average' => round($avg, 1),
            'count'   => $ratings->count(),
            'ratings' => $ratings,
        ]);
    }
}
