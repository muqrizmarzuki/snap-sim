<?php

namespace App\Services;

class SnapSignatureService
{
    public function signAsymmetric(string $clientKey, string $privateKeyPem, string $timestamp): string
    {
        $stringToSign = $clientKey . '|' . $timestamp;
        $signature = '';
        openssl_sign($stringToSign, $signature, $privateKeyPem, OPENSSL_ALGO_SHA256);
        return base64_encode($signature);
    }

    public function signSymmetric(
        string $method,
        string $relativePath,
        string $accessToken,
        string $body,
        string $clientSecret,
        string $timestamp
    ): string {
        $bodyHash = strtolower(hash('sha256', $body));
        $stringToSign = strtoupper($method) . ':' . $relativePath . ':' . $accessToken . ':' . $bodyHash . ':' . $timestamp;
        return base64_encode(hash_hmac('sha512', $stringToSign, $clientSecret, true));
    }

    public function buildHeaders(array $profileData, string $signature, string $timestamp, string $externalId): array
    {
        return [
            'Content-Type'   => 'application/json',
            'Accept'         => 'application/json',
            'X-TIMESTAMP'    => $timestamp,
            'X-SIGNATURE'    => $signature,
            'CHANNEL-ID'     => $profileData['channel_id'],
            'X-PARTNER-ID'   => $profileData['partner_id'],
            'X-EXTERNAL-ID'  => $externalId,
        ];
    }
}
