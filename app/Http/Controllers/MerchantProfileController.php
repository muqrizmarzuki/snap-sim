<?php

namespace App\Http\Controllers;

use App\Models\MerchantProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantProfileController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            MerchantProfile::select('id', 'name', 'base_url', 'api_version', 'partner_id', 'channel_id', 'client_key', 'client_secret', 'created_at', 'updated_at')
                ->orderBy('name')
                ->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'base_url'      => 'required|url',
            'api_version'   => 'required|string|max:20',
            'partner_id'    => 'required|string|max:255',
            'channel_id'    => 'required|string|max:255',
            'client_key'    => 'nullable|string',
            'private_key'   => 'nullable|string',
            'client_secret' => 'nullable|string',
        ]);

        $profile = MerchantProfile::create($validated);

        return response()->json($profile, 201);
    }

    public function update(Request $request, MerchantProfile $merchantProfile): JsonResponse
    {
        $validated = $request->validate([
            'name'          => 'sometimes|string|max:255',
            'base_url'      => 'sometimes|url',
            'api_version'   => 'sometimes|string|max:20',
            'partner_id'    => 'sometimes|string|max:255',
            'channel_id'    => 'sometimes|string|max:255',
            'client_key'    => 'nullable|string',
            'private_key'   => 'nullable|string',
            'client_secret' => 'nullable|string',
        ]);

        $merchantProfile->update($validated);

        return response()->json($merchantProfile);
    }

    public function destroy(MerchantProfile $merchantProfile): JsonResponse
    {
        $merchantProfile->delete();

        return response()->json(null, 204);
    }
}
