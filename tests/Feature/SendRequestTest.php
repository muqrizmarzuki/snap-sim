<?php

namespace Tests\Feature;

use App\Models\MerchantProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SendRequestTest extends TestCase
{
    use RefreshDatabase;

    private function makeProfile(array $overrides = []): MerchantProfile
    {
        $config = ['digest_alg' => 'sha256', 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $res = openssl_pkey_new($config);
        openssl_pkey_export($res, $privateKeyPem);

        return MerchantProfile::create(array_merge([
            'name'          => 'Test Merchant',
            'base_url'      => 'https://api.sandbox.fiuu.com',
            'api_version'   => 'v1.0',
            'partner_id'    => 'test_partner',
            'channel_id'    => '95221',
            'client_key'    => 'test_client_key',
            'private_key'   => $privateKeyPem,
            'client_secret' => 'my_secret',
        ], $overrides));
    }

    public function test_preview_returns_signed_headers_without_sending(): void
    {
        $profile = $this->makeProfile();

        $response = $this->postJson('/api/request/preview', [
            'url'                 => 'https://api.sandbox.fiuu.com/v1.0/access-token/b2b',
            'body'                => ['grantType' => 'client_credentials'],
            'signature_type'      => 'asymmetric',
            'merchant_profile_id' => $profile->id,
        ]);

        $response->assertOk()
            ->assertJsonStructure(['url', 'headers', 'body'])
            ->assertJsonPath('headers.X-PARTNER-ID', 'test_partner')
            ->assertJsonPath('headers.CHANNEL-ID', '95221');

        // Confirm no real HTTP call was made
        Http::assertNothingSent();
    }

    public function test_preview_includes_signature_in_headers(): void
    {
        $profile = $this->makeProfile();

        $response = $this->postJson('/api/request/preview', [
            'url'                 => 'https://api.sandbox.fiuu.com/v1.0/access-token/b2b',
            'body'                => ['grantType' => 'client_credentials'],
            'signature_type'      => 'asymmetric',
            'merchant_profile_id' => $profile->id,
        ]);

        $response->assertOk();
        $headers = $response->json('headers');
        $this->assertArrayHasKey('X-SIGNATURE', $headers);
        $this->assertNotEmpty($headers['X-SIGNATURE']);
    }

    public function test_preview_symmetric_requires_access_token(): void
    {
        $profile = $this->makeProfile();

        $response = $this->postJson('/api/request/preview', [
            'url'                 => 'https://api.sandbox.fiuu.com/v1.0/qr/qr-mpm-generate',
            'body'                => ['partnerReferenceNo' => 'REF001'],
            'signature_type'      => 'symmetric',
            'merchant_profile_id' => $profile->id,
            // no access_token
        ]);

        $response->assertStatus(422)->assertJsonPath('errors.access_token.0', fn($v) => str_contains($v, 'required'));
    }

    public function test_send_request_calls_target_url(): void
    {
        Http::fake(['https://api.sandbox.fiuu.com/*' => Http::response(['responseCode' => '00'], 200)]);

        $profile = $this->makeProfile();

        $response = $this->postJson('/api/request', [
            'url'                 => 'https://api.sandbox.fiuu.com/v1.0/access-token/b2b',
            'body'                => ['grantType' => 'client_credentials'],
            'signature_type'      => 'asymmetric',
            'merchant_profile_id' => $profile->id,
        ]);

        $response->assertOk()->assertJsonFragment(['responseCode' => '00']);
        Http::assertSentCount(1);
    }
}
