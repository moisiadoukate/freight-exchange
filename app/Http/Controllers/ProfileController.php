<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return response()->json($request->user());
    }

    public function carrierPublic($id)
    {
        $carrier = User::select('id','name','role','company_name','phone','vehicle_types','license_number','created_at')
            ->where('id', $id)->where('role', 'carrier')->first();

        if (!$carrier) return response()->json(['message' => 'Not found'], 404);

        $ratings = \App\Models\Rating::where('carrier_id', $id)->get();
        $carrier->rating_avg   = round($ratings->avg('stars'), 1);
        $carrier->rating_count = $ratings->count();
        $carrier->ratings      = $ratings->load('sender:id,name', 'shipment:id,title');

        $carrier->completed_count = \App\Models\Shipment::whereHas('offers', function ($q) use ($id) {
            $q->where('carrier_id', $id)->where('status', 'accepted');
        })->where('status', 'delivered')->count();

        return response()->json($carrier);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password'     => 'required|min:8|different:current_password',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Ο τρέχων κωδικός είναι λάθος.'], 422);
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        return response()->json(['message' => 'Ο κωδικός άλλαξε επιτυχώς.']);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $rules = [
            'name'  => 'sometimes|string|max:255',
            'phone' => 'sometimes|string|max:20',
        ];

        if ($user->role === 'sender') {
            $rules['company_name']    = 'sometimes|string|max:255';
            $rules['tax_number']      = 'sometimes|string|max:20';
            $rules['tax_office']      = 'sometimes|string|max:100';
            $rules['company_address'] = 'sometimes|string|max:255';
            $rules['company_city']    = 'sometimes|string|max:100';
            $rules['contact_email']   = 'sometimes|nullable|email';
            $rules['website']         = 'sometimes|nullable|string|max:255';
            $rules['business_type']   = 'sometimes|nullable|string|max:100';
        }

        if ($user->role === 'carrier') {
            $rules['license_number'] = 'sometimes|string|max:50';
            $rules['vehicle_types']  = 'sometimes|string|max:255';
        }

        $request->validate($rules);

        $user->update($request->only(array_keys($rules)));

        return response()->json([
            'message' => 'Το προφίλ ενημερώθηκε επιτυχώς.',
            'user'    => $user->fresh(),
        ]);
    }
}
