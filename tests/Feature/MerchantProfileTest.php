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
            'name' => 'Test Merchant',
            'base_url' => 'https://api.sandbox.fiuu.com',
            'api_version' => 'v1.0',
            'partner_id' => 'test_partner',
            'channel_id' => '95221',
            'client_key' => 'test_client_key',
            'private_key' => 'fake-pem-content',
            'client_secret' => 'secret123',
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
        $this->assertEquals(['partnerReferenceNo' => 'REF001'], $saved->body);
    }
}
