<?php

namespace Tests\Feature;

use App\Models\MerchantProfile;
use App\Models\SavedRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchantProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_merchant_profile(): void
    {
        $profile = MerchantProfile::create([
            'name' => 'Test Merchant', 'base_url' => 'https://api.sandbox.fiuu.com',
            'api_version' => 'v1.0', 'partner_id' => 'test_partner',
            'channel_id' => '95221', 'client_key' => 'test_client_key',
            'private_key' => 'fake-pem-content', 'client_secret' => 'secret123',
        ]);
        $this->assertDatabaseHas('merchant_profiles', ['name' => 'Test Merchant']);
        $this->assertEquals('v1.0', $profile->api_version);
    }

    public function test_can_create_saved_request_linked_to_profile(): void
    {
        $profile = MerchantProfile::create([
            'name' => 'Test', 'base_url' => 'https://example.com',
            'api_version' => 'v1.0', 'partner_id' => 'p1', 'channel_id' => 'c1',
        ]);
        $saved = SavedRequest::create([
            'name' => 'Create QR',
            'url' => 'https://example.com/v1.0/qr/qr-mpm-generate',
            'body' => ['partnerReferenceNo' => 'REF001'],
            'signature_type' => 'symmetric',
            'merchant_profile_id' => $profile->id,
        ]);
        $this->assertDatabaseHas('saved_requests', ['name' => 'Create QR']);
        $this->assertEquals($profile->id, $saved->merchant_profile_id);
    }

    public function test_list_merchant_profiles(): void
    {
        MerchantProfile::create([
            'name' => 'Staging', 'base_url' => 'https://staging.example.com',
            'api_version' => 'v1.0', 'partner_id' => 'p1', 'channel_id' => 'c1',
        ]);

        $response = $this->getJson('/api/merchant-profiles');

        $response->assertOk()->assertJsonCount(1)->assertJsonFragment(['name' => 'Staging']);
    }

    public function test_create_merchant_profile_via_api(): void
    {
        $response = $this->postJson('/api/merchant-profiles', [
            'name' => 'New Merchant',
            'base_url' => 'https://api.example.com',
            'api_version' => 'v1.0',
            'partner_id' => 'partner1',
            'channel_id' => '12345',
            'client_key' => 'ck_123',
            'private_key' => '-----BEGIN PRIVATE KEY-----',
            'client_secret' => 'cs_abc',
        ]);

        $response->assertCreated()->assertJsonFragment(['name' => 'New Merchant']);
        $this->assertDatabaseHas('merchant_profiles', ['name' => 'New Merchant']);
    }

    public function test_update_merchant_profile_via_api(): void
    {
        $profile = MerchantProfile::create([
            'name' => 'Old Name', 'base_url' => 'https://example.com',
            'api_version' => 'v1.0', 'partner_id' => 'p1', 'channel_id' => 'c1',
        ]);

        $response = $this->putJson("/api/merchant-profiles/{$profile->id}", ['name' => 'New Name']);

        $response->assertOk()->assertJsonFragment(['name' => 'New Name']);
        $this->assertDatabaseHas('merchant_profiles', ['name' => 'New Name']);
    }

    public function test_delete_merchant_profile_via_api(): void
    {
        $profile = MerchantProfile::create([
            'name' => 'To Delete', 'base_url' => 'https://example.com',
            'api_version' => 'v1.0', 'partner_id' => 'p1', 'channel_id' => 'c1',
        ]);

        $this->deleteJson("/api/merchant-profiles/{$profile->id}")->assertNoContent();
        $this->assertDatabaseMissing('merchant_profiles', ['id' => $profile->id]);
    }
}
