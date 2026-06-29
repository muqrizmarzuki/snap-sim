<?php

namespace App\Http\Controllers;

use App\Models\SavedRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavedRequestController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            SavedRequest::with('merchantProfile:id,name')->orderBy('name')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'                => 'required|string|max:255',
            'url'                 => 'required|url',
            'body'                => 'nullable|array',
            'signature_type'      => 'required|in:asymmetric,symmetric',
            'access_token'        => 'nullable|string',
            'merchant_profile_id' => 'nullable|exists:merchant_profiles,id',
        ]);

        $saved = SavedRequest::create($validated);

        return response()->json($saved, 201);
    }

    public function update(Request $request, SavedRequest $savedRequest): JsonResponse
    {
        $validated = $request->validate([
            'name'                => 'sometimes|string|max:255',
            'url'                 => 'sometimes|url',
            'body'                => 'nullable|array',
            'signature_type'      => 'sometimes|in:asymmetric,symmetric',
            'access_token'        => 'nullable|string',
            'merchant_profile_id' => 'nullable|exists:merchant_profiles,id',
        ]);

        $savedRequest->update($validated);

        return response()->json($savedRequest);
    }

    public function destroy(SavedRequest $savedRequest): JsonResponse
    {
        $savedRequest->delete();

        return response()->json(null, 204);
    }
}
