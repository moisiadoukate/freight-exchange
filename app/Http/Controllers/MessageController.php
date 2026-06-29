<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Shipment;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request, $shipmentId)
    {
        $shipment = Shipment::with('offers')->find($shipmentId);
        if (!$shipment) return response()->json(['message' => 'Not found'], 404);

        $me = (int) $request->user()->id;

        if ((int) $shipment->sender_id !== $me && !$shipment->offers->where('carrier_id', $me)->where('status', 'accepted')->count()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        Message::where('shipment_id', $shipmentId)
            ->where('receiver_id', $me)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = Message::with('sender:id,name,role')
            ->where('shipment_id', $shipmentId)
            ->orderBy('created_at')
            ->get();

        return response()->json($messages);
    }

    public function store(Request $request, $shipmentId)
    {
        $shipment = Shipment::with('offers')->find($shipmentId);
        if (!$shipment) return response()->json(['message' => 'Not found'], 404);

        $me = (int) $request->user()->id;
        $isSender  = (int) $shipment->sender_id === $me;
        $accepted  = $shipment->offers->where('status', 'accepted')->first();
        $isCarrier = $accepted && (int) $accepted->carrier_id === $me;

        if (!$isSender && !$isCarrier) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate(['body' => 'required|string|max:1000']);

        $receiverId = $isSender ? $accepted->carrier_id : $shipment->sender_id;

        $msg = Message::create([
            'shipment_id' => $shipmentId,
            'sender_id'   => $me,
            'receiver_id' => $receiverId,
            'body'        => $request->body,
        ]);

        $msg->load('sender:id,name,role');

        return response()->json($msg, 201);
    }

    public function unreadCount(Request $request)
    {
        $count = Message::where('receiver_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return response()->json(['unread' => $count]);
    }
}
