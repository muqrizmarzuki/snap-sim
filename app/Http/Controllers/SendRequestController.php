<?php

namespace App\Http\Controllers;

use App\Models\MerchantProfile;
use App\Services\SnapSignatureService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SendRequestController extends Controller
{
    public function __construct(private SnapSignatureService $signatureService) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $this->validateRequest($request);

        try {
            [$timestamp, $externalId, $bodyJson, $signature, $profile] = $this->buildSignedRequest($validated);

            $headers = $this->signatureService->buildHeaders(
                $profile->toArray(), $signature, $timestamp, $externalId
            );

            $response = Http::timeout(120)
                ->withoutVerifying()
                ->withHeaders($headers)
                ->withBody($bodyJson, 'application/json')
                ->post($validated['url']);

            return response()->json($response->json() ?? json_decode($response->body(), true));
        } catch (\Throwable $e) {
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $this->validateRequest($request);

        try {
            [$timestamp, $externalId, $bodyJson, $signature, $profile] = $this->buildSignedRequest($validated);

            $headers = $this->signatureService->buildHeaders(
                $profile->toArray(), $signature, $timestamp, $externalId
            );

            return response()->json([
                'url'     => $validated['url'],
                'headers' => $headers,
                'body'    => json_decode($bodyJson, true),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    private function validateRequest(Request $request): array
    {
        return $request->validate([
            'url'                 => 'required|url',
            'body'                => 'nullable|array',
            'signature_type'      => 'required|in:asymmetric,symmetric',
            'merchant_profile_id' => 'required|exists:merchant_profiles,id',
            'access_token'        => 'required_if:signature_type,symmetric|nullable|string',
        ]);
    }

    private function buildSignedRequest(array $validated): array
    {
        $profile    = MerchantProfile::findOrFail($validated['merchant_profile_id']);
        $timestamp  = Carbon::now()->format('Y-m-d\TH:i:sP');
        $externalId = (string)(Carbon::now()->timestamp * 1000);
        $bodyJson   = json_encode($validated['body'] ?? [], JSON_UNESCAPED_SLASHES);

        $parsedUrl    = parse_url($validated['url']);
        $relativePath = $parsedUrl['path'] ?? '/';

        $signature = match ($validated['signature_type']) {
            'asymmetric' => $this->signatureService->signAsymmetric(
                $profile->client_key,
                $profile->private_key,
                $timestamp
            ),
            'symmetric' => $this->signatureService->signSymmetric(
                'POST',
                $relativePath,
                $validated['access_token'],
                $bodyJson,
                $profile->client_secret,
                $timestamp
            ),
        };

        return [$timestamp, $externalId, $bodyJson, $signature, $profile];
    }
}
