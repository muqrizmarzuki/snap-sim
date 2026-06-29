<?php

namespace Tests\Unit;

use App\Services\SnapSignatureService;
use Tests\TestCase;

class SnapSignatureServiceTest extends TestCase
{
    private SnapSignatureService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SnapSignatureService();
    }

    public function test_asymmetric_signature_is_base64_encoded(): void
    {
        // Generate a real RSA key pair for testing
        $config = ['digest_alg' => 'sha256', 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $res = openssl_pkey_new($config);
        openssl_pkey_export($res, $privateKeyPem);

        $signature = $this->service->signAsymmetric('test_client_key', $privateKeyPem, '2026-06-29T12:00:00+07:00');

        $this->assertNotEmpty($signature);
        $this->assertNotFalse(base64_decode($signature, true));
    }

    public function test_asymmetric_string_to_sign_format(): void
    {
        $config = ['digest_alg' => 'sha256', 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $res = openssl_pkey_new($config);
        openssl_pkey_export($res, $privateKeyPem);
        $pubKeyDetails = openssl_pkey_get_details(openssl_pkey_get_public(openssl_pkey_get_details($res)['key']));

        $clientKey = 'my_client_key';
        $timestamp = '2026-06-29T12:00:00+07:00';

        $signature = $this->service->signAsymmetric($clientKey, $privateKeyPem, $timestamp);

        // Verify that signature was made over "{clientKey}|{timestamp}"
        $expectedStringToSign = $clientKey . '|' . $timestamp;
        $decodedSig = base64_decode($signature);
        $pubKey = openssl_pkey_get_details($res)['key'];
        $verified = openssl_verify($expectedStringToSign, $decodedSig, $pubKey, OPENSSL_ALGO_SHA256);
        $this->assertEquals(1, $verified);
    }

    public function test_symmetric_signature_is_hmac_sha512_base64(): void
    {
        $clientSecret = 'my_secret_key';
        $body = '{"partnerReferenceNo":"REF001"}';
        $signature = $this->service->signSymmetric(
            'POST',
            '/v1.0/qr/qr-mpm-generate',
            'some_access_token',
            $body,
            $clientSecret,
            '2026-06-29T12:00:00+07:00'
        );

        $bodyHash = strtolower(hash('sha256', $body));
        $stringToSign = 'POST:/v1.0/qr/qr-mpm-generate:some_access_token:' . $bodyHash . ':2026-06-29T12:00:00+07:00';
        $expected = base64_encode(hash_hmac('sha512', $stringToSign, $clientSecret, true));

        $this->assertEquals($expected, $signature);
    }

    public function test_build_headers_returns_required_snap_headers(): void
    {
        $profileData = ['partner_id' => 'sya_Dev', 'channel_id' => '95221'];
        $headers = $this->service->buildHeaders($profileData, 'sig123', '2026-06-29T12:00:00+07:00', '1751234567000');

        $this->assertEquals('application/json', $headers['Content-Type']);
        $this->assertEquals('application/json', $headers['Accept']);
        $this->assertEquals('2026-06-29T12:00:00+07:00', $headers['X-TIMESTAMP']);
        $this->assertEquals('sig123', $headers['X-SIGNATURE']);
        $this->assertEquals('95221', $headers['CHANNEL-ID']);
        $this->assertEquals('sya_Dev', $headers['X-PARTNER-ID']);
        $this->assertEquals('1751234567000', $headers['X-EXTERNAL-ID']);
    }
}
