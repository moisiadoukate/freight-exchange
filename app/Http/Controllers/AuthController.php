<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        try {
            $rules = [
                'name'     => 'required|string|max:255',
                'email'    => 'required|email|unique:users',
                'password' => 'required|min:8',
                'role'     => 'required|in:sender,carrier',
            ];

            if ($request->role === 'sender') {
                $rules['company_name']    = 'required|string|max:255';
                $rules['tax_number']      = 'required|string|max:20';
                $rules['tax_office']      = 'required|string|max:100';
                $rules['company_address'] = 'required|string|max:255';
                $rules['company_city']    = 'required|string|max:100';
                $rules['phone']           = 'required|string|max:20';
                $rules['contact_email']   = 'nullable|email';
                $rules['website']         = 'nullable|string|max:255';
                $rules['business_type']   = 'nullable|string|max:100';
            }

            if ($request->role === 'carrier') {
                $rules['phone']           = 'required|string|max:20';
                $rules['license_number']  = 'required|string|max:50';
                $rules['vehicle_types']    = 'required|string|max:255';
                $rules['vehicle_features'] = 'nullable|string|max:255';
            }

            $request->validate($rules);

        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation error',
                'errors'  => $e->errors(),
            ], 422);
        }

        $user = User::create([
            'name'            => $request->name,
            'email'           => $request->email,
            'password'        => Hash::make($request->password),
            'role'            => $request->role,
            'company_name'    => $request->company_name,
            'tax_number'      => $request->tax_number,
            'tax_office'      => $request->tax_office,
            'company_address' => $request->company_address,
            'company_city'    => $request->company_city,
            'phone'           => $request->phone,
            'contact_email'   => $request->contact_email,
            'website'         => $request->website,
            'business_type'   => $request->business_type,
            'license_number'  => $request->license_number,
            'vehicle_types'    => $request->vehicle_types,
            'vehicle_features' => $request->vehicle_features,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Registration successful',
            'user'    => $user,
            'token'   => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user'    => $user,
            'token'   => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully'
        ]);
    }
}