<?php

namespace Tests\Feature;

use App\Models\MerchantProfile;
use App\Models\SavedRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_saved_requests(): void
    {
        SavedRequest::create([
            'name' => 'My QR Test', 'url' => 'https://example.com/v1.0/qr/qr-mpm-generate',
            'body' => [], 'signature_type' => 'symmetric',
        ]);

        $this->getJson('/api/saved-requests')->assertOk()->assertJsonCount(1);
    }

    public function test_create_saved_request_via_api(): void
    {
        $response = $this->postJson('/api/saved-requests', [
            'name' => 'Create QR',
            'url' => 'https://example.com/v1.0/qr/qr-mpm-generate',
            'body' => ['partnerReferenceNo' => 'REF001'],
            'signature_type' => 'symmetric',
        ]);

        $response->assertCreated()->assertJsonFragment(['name' => 'Create QR']);
    }

    public function test_update_saved_request(): void
    {
        $saved = SavedRequest::create([
            'name' => 'Old', 'url' => 'https://example.com/path',
            'body' => [], 'signature_type' => 'symmetric',
        ]);

        $this->putJson("/api/saved-requests/{$saved->id}", ['name' => 'Updated'])
            ->assertOk()->assertJsonFragment(['name' => 'Updated']);
    }

    public function test_delete_saved_request(): void
    {
        $saved = SavedRequest::create([
            'name' => 'To Delete', 'url' => 'https://example.com/path',
            'body' => [], 'signature_type' => 'symmetric',
        ]);

        $this->deleteJson("/api/saved-requests/{$saved->id}")->assertNoContent();
        $this->assertDatabaseMissing('saved_requests', ['id' => $saved->id]);
    }
}
