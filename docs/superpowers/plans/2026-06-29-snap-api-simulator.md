# SNAP API Simulator Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Enhance the existing API tester into a full SNAP API simulator with merchant profile management, hardcoded SNAP endpoint collections with form-field params, saved requests, asymmetric/symmetric signature selection, and request preview.

**Architecture:** Laravel 12 backend serves a single Blade page. Two new DB tables (merchant_profiles, saved_requests) back CRUD JSON APIs. A new SnapSignatureService handles both RSA and HMAC signing. The frontend (vanilla JS + Tailwind CDN) renders a sidebar collection tree, merchant switcher, form-field body params, and Preview/Response tabs.

**Tech Stack:** PHP 8.2+, Laravel 12, SQLite, PHPUnit 11, Tailwind CSS (CDN), vanilla JS

## Global Constraints

- PHP minimum: 8.2
- Laravel minimum: 12.0
- DB default: SQLite (already at `database/database.sqlite`)
- All API routes are under `/api/` prefix (configured in `bootstrap/app.php`)
- No npm build step — Tailwind loaded via CDN in Blade view
- All endpoints are POST method (per SNAP standard)
- Asymmetric string-to-sign: `{clientKey}|{X-TIMESTAMP}`
- Symmetric string-to-sign: `{METHOD}:{relativePath}:{accessToken}:{lowercase(hex(sha256(body)))}:{X-TIMESTAMP}`
- Active branch: `feature/snap-api-simulator`

---

## File Map

| File | Action | Responsibility |
|---|---|---|
| `database/migrations/*_create_merchant_profiles_table.php` | Create | merchant_profiles schema |
| `database/migrations/*_create_saved_requests_table.php` | Create | saved_requests schema |
| `app/Models/MerchantProfile.php` | Create | Eloquent model for merchant_profiles |
| `app/Models/SavedRequest.php` | Create | Eloquent model for saved_requests |
| `app/Services/SnapSignatureService.php` | Create | Asymmetric + symmetric signing logic, header builder |
| `config/snap_collections.php` | Create | Hardcoded SNAP endpoint definitions with param schemas |
| `app/Http/Controllers/MerchantProfileController.php` | Create | CRUD JSON API for merchant profiles |
| `app/Http/Controllers/SavedRequestController.php` | Create | CRUD JSON API for saved requests |
| `app/Http/Controllers/SendRequestController.php` | Modify | Use SnapSignatureService, add preview action, support both sig types |
| `app/Http/Controllers/SnapCollectionController.php` | Create | Returns snap_collections config as JSON |
| `routes/api.php` | Modify | Add new routes for all controllers |
| `resources/views/welcome.blade.php` | Modify | Full UI rewrite with sidebar, tabs, form fields |
| `tests/Feature/MerchantProfileTest.php` | Create | CRUD tests for merchant profiles |
| `tests/Feature/SavedRequestTest.php` | Create | CRUD tests for saved requests |
| `tests/Feature/SendRequestTest.php` | Create | Tests for send + preview with both sig types |
| `tests/Unit/SnapSignatureServiceTest.php` | Create | Unit tests for signing logic |

---

## Task 1: Migrations and Models

**Files:**
- Create: `database/migrations/2026_06_29_000001_create_merchant_profiles_table.php`
- Create: `database/migrations/2026_06_29_000002_create_saved_requests_table.php`
- Create: `app/Models/MerchantProfile.php`
- Create: `app/Models/SavedRequest.php`
- Test: `tests/Feature/MerchantProfileTest.php` (schema assertions only)

**Interfaces:**
- Produces: `MerchantProfile` model with fillable: `name`, `base_url`, `api_version`, `partner_id`, `channel_id`, `client_key`, `private_key`, `client_secret`
- Produces: `SavedRequest` model with fillable: `name`, `url`, `body`, `signature_type`, `access_token`, `merchant_profile_id`

- [ ] **Step 1: Create merchant_profiles migration**

```php
// database/migrations/2026_06_29_000001_create_merchant_profiles_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('merchant_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('base_url');
            $table->string('api_version')->default('v1.0');
            $table->string('partner_id');
            $table->string('channel_id');
            $table->string('client_key')->nullable();
            $table->text('private_key')->nullable();
            $table->string('client_secret')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_profiles');
    }
};
```

- [ ] **Step 2: Create saved_requests migration**

```php
// database/migrations/2026_06_29_000002_create_saved_requests_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('saved_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url');
            $table->json('body')->nullable();
            $table->enum('signature_type', ['asymmetric', 'symmetric'])->default('symmetric');
            $table->text('access_token')->nullable();
            $table->foreignId('merchant_profile_id')->nullable()->constrained('merchant_profiles')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_requests');
    }
};
```

- [ ] **Step 3: Run migrations**

```bash
cd /var/www/html/snap-sim && php artisan migrate
```

Expected output: `Running migrations... merchant_profiles ... DONE, saved_requests ... DONE`

- [ ] **Step 4: Create MerchantProfile model**

```php
// app/Models/MerchantProfile.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MerchantProfile extends Model
{
    protected $fillable = [
        'name', 'base_url', 'api_version',
        'partner_id', 'channel_id',
        'client_key', 'private_key', 'client_secret',
    ];

    public function savedRequests(): HasMany
    {
        return $this->hasMany(SavedRequest::class);
    }
}
```

- [ ] **Step 5: Create SavedRequest model**

```php
// app/Models/SavedRequest.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedRequest extends Model
{
    protected $fillable = [
        'name', 'url', 'body', 'signature_type', 'access_token', 'merchant_profile_id',
    ];

    protected $casts = [
        'body' => 'array',
    ];

    public function merchantProfile(): BelongsTo
    {
        return $this->belongsTo(MerchantProfile::class);
    }
}
```

- [ ] **Step 6: Write schema test**

```php
// tests/Feature/MerchantProfileTest.php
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
```

- [ ] **Step 7: Run test**

```bash
cd /var/www/html/snap-sim && php artisan test tests/Feature/MerchantProfileTest.php
```

Expected: 2 tests, 2 passed

- [ ] **Step 8: Commit**

```bash
git add database/migrations/2026_06_29_000001_create_merchant_profiles_table.php \
        database/migrations/2026_06_29_000002_create_saved_requests_table.php \
        app/Models/MerchantProfile.php \
        app/Models/SavedRequest.php \
        tests/Feature/MerchantProfileTest.php
git commit -m "feat: add merchant_profiles and saved_requests migrations and models"
```

---

## Task 2: SnapSignatureService

**Files:**
- Create: `app/Services/SnapSignatureService.php`
- Test: `tests/Unit/SnapSignatureServiceTest.php`

**Interfaces:**
- Produces: `SnapSignatureService::signAsymmetric(string $clientKey, string $privateKeyPem, string $timestamp): string` — returns base64 signature
- Produces: `SnapSignatureService::signSymmetric(string $method, string $relativePath, string $accessToken, string $body, string $clientSecret, string $timestamp): string` — returns base64 signature
- Produces: `SnapSignatureService::buildHeaders(array $profileData, string $signature, string $timestamp, string $externalId): array` — returns headers array

- [ ] **Step 1: Write failing tests**

```php
// tests/Unit/SnapSignatureServiceTest.php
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
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
cd /var/www/html/snap-sim && php artisan test tests/Unit/SnapSignatureServiceTest.php
```

Expected: FAIL — `App\Services\SnapSignatureService not found`

- [ ] **Step 3: Implement SnapSignatureService**

```php
// app/Services/SnapSignatureService.php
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
```

- [ ] **Step 4: Run tests to verify they pass**

```bash
cd /var/www/html/snap-sim && php artisan test tests/Unit/SnapSignatureServiceTest.php
```

Expected: 4 tests, 4 passed

- [ ] **Step 5: Commit**

```bash
git add app/Services/SnapSignatureService.php tests/Unit/SnapSignatureServiceTest.php
git commit -m "feat: add SnapSignatureService with asymmetric and symmetric signing"
```

---

## Task 3: Snap Collections Config

**Files:**
- Create: `config/snap_collections.php`
- Create: `app/Http/Controllers/SnapCollectionController.php`
- Test: inline assertion in Task 7 route tests

**Interfaces:**
- Produces: `config('snap_collections')` — array of collection groups each with `name` and `endpoints[]`
- Produces: `GET /api/snap-collections` returns the config as JSON

- [ ] **Step 1: Create config/snap_collections.php**

```php
// config/snap_collections.php
<?php

return [
    [
        'name' => 'Access Token',
        'endpoints' => [
            [
                'name' => 'Generate B2B Token',
                'path' => '/{version}/access-token/b2b',
                'service_code' => null,
                'default_signature_type' => 'asymmetric',
                'params' => [
                    ['key' => 'grantType', 'label' => 'Grant Type', 'type' => 'string', 'default' => 'client_credentials', 'required' => true],
                ],
            ],
        ],
    ],
    [
        'name' => 'QR',
        'endpoints' => [
            [
                'name' => 'Generate QR',
                'path' => '/{version}/qr/qr-mpm-generate',
                'service_code' => 47,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',          'label' => 'Partner Service ID',    'type' => 'string', 'default' => '',          'required' => true],
                    ['key' => 'partnerReferenceNo',         'label' => 'Partner Reference No',  'type' => 'string', 'default' => '',          'required' => true],
                    ['key' => 'amount.value',               'label' => 'Amount Value',          'type' => 'string', 'default' => '10000.00',  'required' => true],
                    ['key' => 'amount.currency',            'label' => 'Currency',              'type' => 'string', 'default' => 'IDR',       'required' => true],
                    ['key' => 'feeType',                    'label' => 'Fee Type',              'type' => 'string', 'default' => 'OUR',       'required' => false],
                    ['key' => 'additionalInfo.paymentType', 'label' => 'Payment Type',          'type' => 'string', 'default' => 'DYNAMIC',   'required' => false],
                ],
            ],
            [
                'name' => 'Query QR',
                'path' => '/{version}/qr/qr-mpm-query',
                'service_code' => 51,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',        'label' => 'Partner Service ID',          'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'partnerReferenceNo',       'label' => 'Partner Reference No',        'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'originalPartnerReferenceNo','label' => 'Original Partner Reference', 'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'serviceCode',              'label' => 'Service Code',                'type' => 'string', 'default' => '51', 'required' => true],
                    ['key' => 'transactionDate',          'label' => 'Transaction Date',            'type' => 'string', 'default' => '',  'required' => true],
                ],
            ],
            [
                'name' => 'Refund QR',
                'path' => '/{version}/qr/qr-mpm-refund',
                'service_code' => 78,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',          'label' => 'Partner Service ID',    'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'partnerReferenceNo',         'label' => 'Partner Reference No',  'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'originalPartnerReferenceNo', 'label' => 'Original Reference',    'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'refundAmount.value',         'label' => 'Refund Amount',         'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'refundAmount.currency',      'label' => 'Refund Currency',       'type' => 'string', 'default' => 'IDR', 'required' => true],
                    ['key' => 'reason',                     'label' => 'Reason',                'type' => 'string', 'default' => '', 'required' => false],
                ],
            ],
        ],
    ],
    [
        'name' => 'Direct Debit',
        'endpoints' => [
            [
                'name' => 'Payment H2H',
                'path' => '/{version}/debit/payment-host-to-host',
                'service_code' => 54,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',       'label' => 'Partner Service ID',  'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'partnerReferenceNo',      'label' => 'Partner Reference No','type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'bankCardToken',           'label' => 'Bank Card Token',     'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'amount.value',            'label' => 'Amount Value',        'type' => 'string', 'default' => '0.00','required' => true],
                    ['key' => 'amount.currency',         'label' => 'Currency',            'type' => 'string', 'default' => 'IDR', 'required' => true],
                    ['key' => 'remark',                  'label' => 'Remark',              'type' => 'string', 'default' => '',    'required' => false],
                    ['key' => 'additionalInfo.deviceId', 'label' => 'Device ID',           'type' => 'string', 'default' => '',    'required' => false],
                    ['key' => 'additionalInfo.channel',  'label' => 'Channel',             'type' => 'string', 'default' => 'app', 'required' => false],
                ],
            ],
            [
                'name' => 'Check Status',
                'path' => '/{version}/debit/status',
                'service_code' => 55,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',          'label' => 'Partner Service ID',         'type' => 'string', 'default' => '',  'required' => true],
                    ['key' => 'partnerReferenceNo',         'label' => 'Partner Reference No',       'type' => 'string', 'default' => '',  'required' => true],
                    ['key' => 'originalPartnerReferenceNo', 'label' => 'Original Partner Reference', 'type' => 'string', 'default' => '',  'required' => true],
                    ['key' => 'serviceCode',                'label' => 'Service Code',               'type' => 'string', 'default' => '55','required' => true],
                    ['key' => 'transactionDate',            'label' => 'Transaction Date',           'type' => 'string', 'default' => '',  'required' => true],
                ],
            ],
            [
                'name' => 'Refund',
                'path' => '/{version}/debit/refund',
                'service_code' => 58,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',          'label' => 'Partner Service ID',    'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'partnerReferenceNo',         'label' => 'Partner Reference No',  'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'originalPartnerReferenceNo', 'label' => 'Original Reference',    'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'refundAmount.value',         'label' => 'Refund Amount',         'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'refundAmount.currency',      'label' => 'Refund Currency',       'type' => 'string', 'default' => 'IDR', 'required' => true],
                    ['key' => 'reason',                     'label' => 'Reason',                'type' => 'string', 'default' => '',    'required' => false],
                ],
            ],
            [
                'name' => 'Unbinding',
                'path' => '/{version}/debit/unbinding',
                'service_code' => 56,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',   'label' => 'Partner Service ID',  'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'partnerReferenceNo',  'label' => 'Partner Reference No','type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'bankCardToken',       'label' => 'Bank Card Token',     'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'chargeToken',         'label' => 'Charge Token',        'type' => 'string', 'default' => '', 'required' => false],
                ],
            ],
        ],
    ],
    [
        'name' => 'Virtual Account',
        'endpoints' => [
            [
                'name' => 'Create VA',
                'path' => '/{version}/transfer-va/create-va',
                'service_code' => 27,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',        'label' => 'Partner Service ID',   'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'partnerReferenceNo',       'label' => 'Partner Reference No', 'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'virtualAccountName',       'label' => 'VA Name',              'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'virtualAccountEmail',      'label' => 'VA Email',             'type' => 'string', 'default' => '',    'required' => false],
                    ['key' => 'virtualAccountPhone',      'label' => 'VA Phone',             'type' => 'string', 'default' => '',    'required' => false],
                    ['key' => 'totalAmount.value',        'label' => 'Total Amount',         'type' => 'string', 'default' => '0.00','required' => true],
                    ['key' => 'totalAmount.currency',     'label' => 'Currency',             'type' => 'string', 'default' => 'IDR', 'required' => true],
                    ['key' => 'expiredDate',              'label' => 'Expired Date',         'type' => 'string', 'default' => '',    'required' => false],
                    ['key' => 'additionalInfo.channel',   'label' => 'Channel',              'type' => 'string', 'default' => '',    'required' => false],
                ],
            ],
            [
                'name' => 'Check Status VA',
                'path' => '/{version}/transfer-va/status',
                'service_code' => 26,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',   'label' => 'Partner Service ID',   'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'partnerReferenceNo',  'label' => 'Partner Reference No', 'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'serviceCode',         'label' => 'Service Code',         'type' => 'string', 'default' => '26', 'required' => true],
                    ['key' => 'virtualAccountNo',    'label' => 'Virtual Account No',   'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'inquiryRequestId',    'label' => 'Inquiry Request ID',   'type' => 'string', 'default' => '', 'required' => false],
                ],
            ],
        ],
    ],
];
```

- [ ] **Step 2: Create SnapCollectionController**

```php
// app/Http/Controllers/SnapCollectionController.php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class SnapCollectionController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(config('snap_collections'));
    }
}
```

- [ ] **Step 3: Commit**

```bash
git add config/snap_collections.php app/Http/Controllers/SnapCollectionController.php
git commit -m "feat: add snap_collections config and SnapCollectionController"
```

---

## Task 4: MerchantProfileController + SavedRequestController

**Files:**
- Create: `app/Http/Controllers/MerchantProfileController.php`
- Create: `app/Http/Controllers/SavedRequestController.php`
- Test: `tests/Feature/MerchantProfileTest.php` (extend existing)
- Test: `tests/Feature/SavedRequestTest.php`

**Interfaces:**
- Consumes: `MerchantProfile` model (Task 1), `SavedRequest` model (Task 1)
- Produces: `GET /api/merchant-profiles` → `[{id, name, base_url, api_version, partner_id, channel_id, client_key, client_secret}]` (private_key omitted from list for security)
- Produces: `POST /api/merchant-profiles` → created profile JSON
- Produces: `PUT /api/merchant-profiles/{id}` → updated profile JSON
- Produces: `DELETE /api/merchant-profiles/{id}` → 204
- Produces: same CRUD shape for `/api/saved-requests`

- [ ] **Step 1: Write failing feature tests**

```php
// tests/Feature/MerchantProfileTest.php  (replace file contents)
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
```

```php
// tests/Feature/SavedRequestTest.php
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
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
cd /var/www/html/snap-sim && php artisan test tests/Feature/MerchantProfileTest.php tests/Feature/SavedRequestTest.php
```

Expected: multiple failures — controllers not found

- [ ] **Step 3: Implement MerchantProfileController**

```php
// app/Http/Controllers/MerchantProfileController.php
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
            MerchantProfile::select('id','name','base_url','api_version','partner_id','channel_id','client_key','client_secret','created_at','updated_at')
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
```

- [ ] **Step 4: Implement SavedRequestController**

```php
// app/Http/Controllers/SavedRequestController.php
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
```

- [ ] **Step 5: Add routes to routes/api.php**

```php
// routes/api.php  (full file replacement)
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SendRequestController;
use App\Http\Controllers\MerchantProfileController;
use App\Http\Controllers\SavedRequestController;
use App\Http\Controllers\SnapCollectionController;

Route::post('/request', [SendRequestController::class, 'index']);
Route::post('/request/preview', [SendRequestController::class, 'preview']);

Route::get('/snap-collections', [SnapCollectionController::class, 'index']);

Route::get('/merchant-profiles', [MerchantProfileController::class, 'index']);
Route::post('/merchant-profiles', [MerchantProfileController::class, 'store']);
Route::put('/merchant-profiles/{merchantProfile}', [MerchantProfileController::class, 'update']);
Route::delete('/merchant-profiles/{merchantProfile}', [MerchantProfileController::class, 'destroy']);

Route::get('/saved-requests', [SavedRequestController::class, 'index']);
Route::post('/saved-requests', [SavedRequestController::class, 'store']);
Route::put('/saved-requests/{savedRequest}', [SavedRequestController::class, 'update']);
Route::delete('/saved-requests/{savedRequest}', [SavedRequestController::class, 'destroy']);
```

- [ ] **Step 6: Run tests**

```bash
cd /var/www/html/snap-sim && php artisan test tests/Feature/MerchantProfileTest.php tests/Feature/SavedRequestTest.php
```

Expected: 9 tests, 9 passed

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/MerchantProfileController.php \
        app/Http/Controllers/SavedRequestController.php \
        tests/Feature/MerchantProfileTest.php \
        tests/Feature/SavedRequestTest.php \
        routes/api.php
git commit -m "feat: add MerchantProfileController and SavedRequestController with CRUD routes"
```

---

## Task 5: Update SendRequestController

**Files:**
- Modify: `app/Http/Controllers/SendRequestController.php`
- Test: `tests/Feature/SendRequestTest.php`

**Interfaces:**
- Consumes: `SnapSignatureService` (Task 2), `MerchantProfile` model (Task 1)
- Consumes request payload: `{url, body, signature_type, merchant_profile_id, access_token}`
- Produces: `POST /api/request` → forwards signed request, returns response JSON
- Produces: `POST /api/request/preview` → returns `{url, headers, body}` without sending

- [ ] **Step 1: Write failing tests**

```php
// tests/Feature/SendRequestTest.php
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
```

- [ ] **Step 2: Run tests to verify they fail**

```bash
cd /var/www/html/snap-sim && php artisan test tests/Feature/SendRequestTest.php
```

Expected: FAIL — preview method not found, validation errors

- [ ] **Step 3: Rewrite SendRequestController**

```php
// app/Http/Controllers/SendRequestController.php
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
```

- [ ] **Step 4: Run tests**

```bash
cd /var/www/html/snap-sim && php artisan test tests/Feature/SendRequestTest.php
```

Expected: 4 tests, 4 passed

- [ ] **Step 5: Run full test suite to check for regressions**

```bash
cd /var/www/html/snap-sim && php artisan test
```

Expected: all tests pass

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/SendRequestController.php tests/Feature/SendRequestTest.php
git commit -m "feat: update SendRequestController with asymmetric/symmetric signing and preview action"
```

---

## Task 6: Frontend — Full UI Rewrite

**Files:**
- Modify: `resources/views/welcome.blade.php`

**Interfaces:**
- Consumes: `GET /api/snap-collections`, `GET /api/merchant-profiles`, `GET /api/saved-requests`
- Consumes: `POST /api/merchant-profiles`, `PUT /api/merchant-profiles/{id}`, `DELETE /api/merchant-profiles/{id}`
- Consumes: `POST /api/saved-requests`, `DELETE /api/saved-requests/{id}`
- Consumes: `POST /api/request`, `POST /api/request/preview`

- [ ] **Step 1: Replace welcome.blade.php**

```html
<!-- resources/views/welcome.blade.php -->
<html>
<head>
    <meta charset="UTF-8" />
    <link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin="" />
    <link rel="stylesheet" as="style" onload="this.rel='stylesheet'"
        href="https://fonts.googleapis.com/css2?display=swap&family=Noto+Sans:wght@400;500;700;900&family=Space+Grotesk:wght@400;500;700" />
    <title>SNAP API Simulator</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <style>
        body { font-family: "Space Grotesk", "Noto Sans", sans-serif; }
        .sidebar-item { transition: background 0.15s; }
        .sidebar-item:hover { background: #29382f; }
        .sidebar-item.active { background: #1e6d3f; }
        .tab-btn.active { border-bottom: 3px solid white; color: white; }
        .tab-btn { border-bottom: 3px solid transparent; color: #9db8a9; }
        pre { white-space: pre-wrap; word-break: break-all; }
        .modal-backdrop { background: rgba(0,0,0,0.7); }
    </style>
</head>
<body class="bg-[#111814] text-white min-h-screen">

<!-- HEADER -->
<div class="flex items-center justify-between px-6 py-3 border-b border-[#3c5345]">
    <h1 class="text-lg font-bold tracking-wide">SNAP API Simulator</h1>
    <div class="flex items-center gap-3">
        <span class="text-[#9db8a9] text-sm">Merchant:</span>
        <select id="merchant-select" class="bg-[#29382f] text-white border-none rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]">
            <option value="">-- Select Profile --</option>
        </select>
        <button onclick="openProfileModal(null)" class="px-3 py-2 bg-[#29382f] hover:bg-[#3c5345] rounded-lg text-sm">+ New</button>
        <button onclick="editCurrentProfile()" class="px-3 py-2 bg-[#29382f] hover:bg-[#3c5345] rounded-lg text-sm">Edit</button>
        <button onclick="deleteCurrentProfile()" class="px-3 py-2 bg-red-900 hover:bg-red-800 rounded-lg text-sm">Delete</button>
    </div>
</div>

<!-- MAIN LAYOUT -->
<div class="flex h-[calc(100vh-57px)]">

    <!-- SIDEBAR -->
    <div class="w-72 flex-shrink-0 border-r border-[#3c5345] overflow-y-auto bg-[#0d1410]">
        <div id="collections-tree" class="p-3"></div>
        <div class="border-t border-[#3c5345] p-3">
            <p class="text-[#9db8a9] text-xs font-semibold uppercase tracking-wider mb-2">Saved Requests</p>
            <div id="saved-list"></div>
            <button onclick="saveCurrentRequest()" class="mt-2 w-full px-3 py-2 bg-[#29382f] hover:bg-[#14b758] hover:text-[#111814] rounded-lg text-sm transition-colors">
                + Save Current Request
            </button>
        </div>
    </div>

    <!-- MAIN PANEL -->
    <div class="flex-1 flex flex-col overflow-hidden">

        <!-- URL BAR -->
        <div class="flex items-center gap-3 px-6 py-3 border-b border-[#3c5345]">
            <span class="bg-[#14b758] text-[#111814] font-bold text-xs px-2 py-1 rounded">POST</span>
            <input id="request-url" type="text" placeholder="Enter request URL"
                class="flex-1 bg-[#29382f] text-white placeholder:text-[#9db8a9] rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
            <button onclick="sendRequest()" id="send-btn"
                class="px-5 py-2 bg-[#14b758] text-[#111814] font-bold text-sm rounded-lg hover:bg-[#10a04c] transition-colors">
                Send
            </button>
        </div>

        <!-- SIGNATURE TYPE ROW -->
        <div class="flex items-center gap-6 px-6 py-2 border-b border-[#3c5345] bg-[#0d1410]">
            <span class="text-[#9db8a9] text-xs font-semibold uppercase tracking-wider">Signature:</span>
            <label class="flex items-center gap-2 cursor-pointer text-sm">
                <input type="radio" name="sig-type" value="asymmetric" id="sig-asymmetric" class="accent-[#14b758]" />
                Asymmetric (RSA)
            </label>
            <label class="flex items-center gap-2 cursor-pointer text-sm">
                <input type="radio" name="sig-type" value="symmetric" id="sig-symmetric" class="accent-[#14b758]" checked />
                Symmetric (HMAC)
            </label>
            <div id="access-token-row" class="flex items-center gap-2 flex-1">
                <span class="text-[#9db8a9] text-xs">Access Token:</span>
                <input id="access-token-input" type="text" placeholder="Bearer token for symmetric signing"
                    class="flex-1 bg-[#29382f] text-white placeholder:text-[#9db8a9] rounded px-3 py-1 text-xs focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
            </div>
        </div>

        <!-- TABS -->
        <div class="flex border-b border-[#3c5345] px-6">
            <button class="tab-btn active px-4 py-3 text-sm font-medium" onclick="switchTab('body', this)">Body</button>
            <button class="tab-btn px-4 py-3 text-sm font-medium" onclick="switchTab('preview', this)">Preview</button>
            <button class="tab-btn px-4 py-3 text-sm font-medium" onclick="switchTab('response', this)">Response</button>
        </div>

        <!-- TAB PANELS -->
        <div class="flex-1 overflow-y-auto px-6 py-4">

            <!-- BODY TAB -->
            <div id="tab-body">
                <!-- form-fields mode (hardcoded endpoints) -->
                <div id="body-form-mode">
                    <div id="param-fields" class="grid grid-cols-2 gap-4"></div>
                </div>
                <!-- raw JSON mode (saved requests) -->
                <div id="body-raw-mode" class="hidden">
                    <textarea id="request-body" oninput="autoResize(this)" placeholder='{"key": "value"}'
                        class="w-full bg-[#29382f] text-white placeholder:text-[#9db8a9] rounded-xl p-4 font-mono text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758] min-h-48 resize-none"></textarea>
                </div>
            </div>

            <!-- PREVIEW TAB -->
            <div id="tab-preview" class="hidden">
                <div id="preview-status" class="text-[#9db8a9] text-sm mb-3"></div>
                <div id="preview-content" class="bg-[#29382f] rounded-xl p-4 font-mono text-sm"></div>
            </div>

            <!-- RESPONSE TAB -->
            <div id="tab-response" class="hidden">
                <div id="response-status" class="mb-2 text-sm"></div>
                <div id="response-body" class="bg-[#29382f] rounded-xl p-4 font-mono text-sm min-h-36 whitespace-pre-wrap break-words"></div>
            </div>
        </div>
    </div>
</div>

<!-- PROFILE MODAL -->
<div id="profile-modal" class="hidden fixed inset-0 modal-backdrop flex items-center justify-center z-50">
    <div class="bg-[#1a2b1f] rounded-2xl p-6 w-[560px] max-h-[90vh] overflow-y-auto border border-[#3c5345]">
        <h2 id="profile-modal-title" class="text-lg font-bold mb-4">New Merchant Profile</h2>
        <div class="flex flex-col gap-3">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs text-[#9db8a9] mb-1 block">Name *</label>
                    <input id="pm-name" type="text" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
                </div>
                <div>
                    <label class="text-xs text-[#9db8a9] mb-1 block">API Version *</label>
                    <input id="pm-version" type="text" value="v1.0" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
                </div>
            </div>
            <div>
                <label class="text-xs text-[#9db8a9] mb-1 block">Base URL *</label>
                <input id="pm-base-url" type="text" placeholder="https://api.sandbox.fiuu.com" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs text-[#9db8a9] mb-1 block">Partner ID *</label>
                    <input id="pm-partner-id" type="text" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
                </div>
                <div>
                    <label class="text-xs text-[#9db8a9] mb-1 block">Channel ID *</label>
                    <input id="pm-channel-id" type="text" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
                </div>
            </div>
            <div>
                <label class="text-xs text-[#9db8a9] mb-1 block">Client Key (asymmetric)</label>
                <input id="pm-client-key" type="text" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
            </div>
            <div>
                <label class="text-xs text-[#9db8a9] mb-1 block">Client Secret (symmetric)</label>
                <input id="pm-client-secret" type="text" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
            </div>
            <div>
                <label class="text-xs text-[#9db8a9] mb-1 block">Private Key PEM (asymmetric)</label>
                <textarea id="pm-private-key" rows="5" placeholder="-----BEGIN PRIVATE KEY-----&#10;...&#10;-----END PRIVATE KEY-----"
                    class="w-full bg-[#29382f] text-white placeholder:text-[#9db8a9] rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-[#14b758] resize-none"></textarea>
            </div>
        </div>
        <div class="flex gap-3 mt-5 justify-end">
            <button onclick="closeProfileModal()" class="px-4 py-2 bg-[#29382f] hover:bg-[#3c5345] rounded-lg text-sm">Cancel</button>
            <button onclick="saveProfile()" class="px-4 py-2 bg-[#14b758] text-[#111814] font-bold rounded-lg text-sm hover:bg-[#10a04c]">Save Profile</button>
        </div>
    </div>
</div>

<!-- SAVE REQUEST MODAL -->
<div id="save-modal" class="hidden fixed inset-0 modal-backdrop flex items-center justify-center z-50">
    <div class="bg-[#1a2b1f] rounded-2xl p-6 w-80 border border-[#3c5345]">
        <h2 class="text-lg font-bold mb-4">Save Request</h2>
        <label class="text-xs text-[#9db8a9] mb-1 block">Request Name *</label>
        <input id="save-name" type="text" placeholder="e.g. Create QR - Staging"
            class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
        <div class="flex gap-3 mt-4 justify-end">
            <button onclick="closeSaveModal()" class="px-4 py-2 bg-[#29382f] hover:bg-[#3c5345] rounded-lg text-sm">Cancel</button>
            <button onclick="confirmSave()" class="px-4 py-2 bg-[#14b758] text-[#111814] font-bold rounded-lg text-sm">Save</button>
        </div>
    </div>
</div>

<script>
// =====================================================================
// STATE
// =====================================================================
let state = {
    collections: [],
    profiles: [],
    savedRequests: [],
    activeProfileId: localStorage.getItem('activeProfileId') ? parseInt(localStorage.getItem('activeProfileId')) : null,
    activeEndpoint: null,   // { name, path, default_signature_type, params }
    isRawMode: false,
    editingProfileId: null,
};

// =====================================================================
// INIT
// =====================================================================
async function init() {
    await Promise.all([loadCollections(), loadProfiles(), loadSavedRequests()]);
    restoreLastState();
}

async function loadCollections() {
    const res = await fetch('/api/snap-collections');
    state.collections = await res.json();
    renderCollectionsTree();
}

async function loadProfiles() {
    const res = await fetch('/api/merchant-profiles');
    state.profiles = await res.json();
    renderProfileSelect();
}

async function loadSavedRequests() {
    const res = await fetch('/api/saved-requests');
    state.savedRequests = await res.json();
    renderSavedList();
}

function restoreLastState() {
    const lastUrl = localStorage.getItem('lastUrl');
    if (lastUrl) document.getElementById('request-url').value = lastUrl;
    const lastBody = localStorage.getItem('lastBody');
    if (lastBody) document.getElementById('request-body').value = lastBody;
    const lastSigType = localStorage.getItem('lastSigType') || 'symmetric';
    document.querySelector(`input[name="sig-type"][value="${lastSigType}"]`).checked = true;
    toggleAccessTokenRow(lastSigType);
    const lastToken = localStorage.getItem('lastAccessToken');
    if (lastToken) document.getElementById('access-token-input').value = lastToken;
}

// =====================================================================
// RENDER
// =====================================================================
function renderProfileSelect() {
    const sel = document.getElementById('merchant-select');
    sel.innerHTML = '<option value="">-- Select Profile --</option>';
    state.profiles.forEach(p => {
        const opt = document.createElement('option');
        opt.value = p.id;
        opt.textContent = p.name;
        if (p.id === state.activeProfileId) opt.selected = true;
        sel.appendChild(opt);
    });
    sel.addEventListener('change', () => {
        state.activeProfileId = parseInt(sel.value) || null;
        localStorage.setItem('activeProfileId', state.activeProfileId ?? '');
    });
}

function renderCollectionsTree() {
    const tree = document.getElementById('collections-tree');
    tree.innerHTML = '';
    state.collections.forEach(col => {
        const header = document.createElement('div');
        header.className = 'flex items-center justify-between px-2 py-1 cursor-pointer select-none';
        header.innerHTML = `
            <span class="text-[#9db8a9] text-xs font-semibold uppercase tracking-wider">${col.name}</span>
            <svg class="w-3 h-3 text-[#9db8a9] col-arrow transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>`;
        const list = document.createElement('div');
        list.className = 'mb-2';
        col.endpoints.forEach(ep => {
            const item = document.createElement('div');
            item.className = 'sidebar-item flex items-center gap-2 px-3 py-2 rounded-lg cursor-pointer text-sm';
            item.dataset.endpoint = JSON.stringify(ep);
            item.innerHTML = `
                <span class="text-[#14b758] text-xs font-bold w-8 shrink-0">POST</span>
                <span class="truncate">${ep.name}</span>
                ${ep.service_code ? `<span class="ml-auto text-[#9db8a9] text-xs shrink-0">SC:${ep.service_code}</span>` : ''}`;
            item.addEventListener('click', () => loadEndpoint(ep, item));
            list.appendChild(item);
        });
        header.addEventListener('click', () => list.classList.toggle('hidden'));
        tree.appendChild(header);
        tree.appendChild(list);
    });
}

function renderSavedList() {
    const el = document.getElementById('saved-list');
    el.innerHTML = '';
    if (state.savedRequests.length === 0) {
        el.innerHTML = '<p class="text-[#9db8a9] text-xs px-2 py-1">No saved requests</p>';
        return;
    }
    state.savedRequests.forEach(req => {
        const item = document.createElement('div');
        item.className = 'sidebar-item flex items-center justify-between px-3 py-2 rounded-lg cursor-pointer text-sm group';
        item.innerHTML = `
            <span class="truncate">${req.name}</span>
            <button class="hidden group-hover:block text-red-400 hover:text-red-300 text-xs px-1" onclick="deleteSavedRequest(event, ${req.id})">✕</button>`;
        item.addEventListener('click', (e) => { if (!e.target.matches('button')) loadSavedRequest(req); });
        el.appendChild(item);
    });
}

// =====================================================================
// ENDPOINT LOADING
// =====================================================================
function loadEndpoint(ep, clickedEl) {
    state.activeEndpoint = ep;
    state.isRawMode = false;

    // update sidebar active state
    document.querySelectorAll('.sidebar-item').forEach(el => el.classList.remove('active'));
    clickedEl.classList.add('active');

    // set URL
    const profile = getActiveProfile();
    if (profile) {
        const path = ep.path.replace('{version}', profile.api_version);
        document.getElementById('request-url').value = profile.base_url.replace(/\/$/, '') + path;
    } else {
        document.getElementById('request-url').value = ep.path;
    }

    // set signature type
    document.querySelector(`input[name="sig-type"][value="${ep.default_signature_type}"]`).checked = true;
    toggleAccessTokenRow(ep.default_signature_type);

    // render form fields
    renderParamFields(ep.params);
    document.getElementById('body-form-mode').classList.remove('hidden');
    document.getElementById('body-raw-mode').classList.add('hidden');
    switchTab('body', document.querySelector('.tab-btn'));
    clearPreviewAndResponse();
}

function loadSavedRequest(req) {
    state.activeEndpoint = null;
    state.isRawMode = true;
    document.querySelectorAll('.sidebar-item').forEach(el => el.classList.remove('active'));
    document.getElementById('request-url').value = req.url;
    document.getElementById('request-body').value = JSON.stringify(req.body || {}, null, 2);
    document.querySelector(`input[name="sig-type"][value="${req.signature_type}"]`).checked = true;
    toggleAccessTokenRow(req.signature_type);
    if (req.access_token) document.getElementById('access-token-input').value = req.access_token;
    document.getElementById('body-form-mode').classList.add('hidden');
    document.getElementById('body-raw-mode').classList.remove('hidden');
    switchTab('body', document.querySelector('.tab-btn'));
    clearPreviewAndResponse();
}

function renderParamFields(params) {
    const container = document.getElementById('param-fields');
    container.innerHTML = '';
    params.forEach(param => {
        const wrapper = document.createElement('div');
        wrapper.innerHTML = `
            <label class="text-xs text-[#9db8a9] mb-1 block">${param.label}${param.required ? ' <span class="text-red-400">*</span>' : ''}</label>
            <input type="text" data-param-key="${param.key}" value="${param.default || ''}"
                placeholder="${param.default || param.label}"
                class="w-full bg-[#29382f] text-white placeholder:text-[#9db8a9] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />`;
        container.appendChild(wrapper);
    });
}

// =====================================================================
// BUILD BODY FROM FORM FIELDS
// =====================================================================
function getBodyFromFields() {
    if (state.isRawMode) {
        const raw = document.getElementById('request-body').value.trim();
        return raw ? JSON.parse(raw) : {};
    }
    const inputs = document.querySelectorAll('[data-param-key]');
    const body = {};
    inputs.forEach(input => {
        setNestedValue(body, input.dataset.paramKey, input.value);
    });
    return body;
}

function setNestedValue(obj, dotPath, value) {
    const parts = dotPath.split('.');
    let cur = obj;
    for (let i = 0; i < parts.length - 1; i++) {
        if (!cur[parts[i]]) cur[parts[i]] = {};
        cur = cur[parts[i]];
    }
    cur[parts[parts.length - 1]] = value;
}

// =====================================================================
// SEND REQUEST
// =====================================================================
async function sendRequest() {
    const profile = getActiveProfile();
    if (!profile) { alert('Please select a merchant profile first.'); return; }

    let body;
    try { body = getBodyFromFields(); } catch(e) { showError('response', 'Invalid JSON: ' + e.message); return; }

    const payload = buildPayload(body, profile);
    setStatus('response', 'Sending...', 'yellow');
    switchTab('response', document.querySelectorAll('.tab-btn')[2]);

    try {
        const res = await fetch('/api/request', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        setStatus('response', res.ok ? '✅ Success' : '❌ Error ' + res.status, res.ok ? 'green' : 'red');
        document.getElementById('response-body').innerHTML = highlightJSON(data);
        localStorage.setItem('lastUrl', document.getElementById('request-url').value);
        localStorage.setItem('lastSigType', getSignatureType());
        localStorage.setItem('lastAccessToken', document.getElementById('access-token-input').value);
    } catch(e) {
        showError('response', e.message);
    }
}

// =====================================================================
// PREVIEW
// =====================================================================
async function loadPreview() {
    const profile = getActiveProfile();
    if (!profile) {
        document.getElementById('preview-status').textContent = 'Select a merchant profile to preview';
        return;
    }
    let body;
    try { body = getBodyFromFields(); } catch(e) { document.getElementById('preview-status').textContent = 'Invalid JSON: ' + e.message; return; }

    document.getElementById('preview-status').textContent = 'Generating preview...';

    try {
        const payload = buildPayload(body, profile);
        const res = await fetch('/api/request/preview', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (data.error) { document.getElementById('preview-status').textContent = '❌ ' + data.message; return; }
        document.getElementById('preview-status').textContent = '';
        renderPreview(data);
    } catch(e) {
        document.getElementById('preview-status').textContent = '❌ ' + e.message;
    }
}

function renderPreview(data) {
    const el = document.getElementById('preview-content');
    const headerLines = Object.entries(data.headers).map(([k,v]) => `<span class="text-[#51b9fe]">${k}</span>: <span class="text-[#ac915c]">${escapeHTML(v)}</span>`).join('\n');
    el.innerHTML = `
        <div class="mb-3">
            <span class="text-[#9db8a9] text-xs uppercase tracking-wider">URL</span>
            <div class="text-[#14b758] mt-1">${escapeHTML(data.url)}</div>
        </div>
        <div class="mb-3">
            <span class="text-[#9db8a9] text-xs uppercase tracking-wider">Headers</span>
            <pre class="mt-1 text-xs">${headerLines}</pre>
        </div>
        <div>
            <span class="text-[#9db8a9] text-xs uppercase tracking-wider">Body</span>
            <pre class="mt-1 text-xs">${highlightJSON(data.body)}</pre>
        </div>`;
}

// =====================================================================
// TABS
// =====================================================================
function switchTab(name, btn) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    ['body','preview','response'].forEach(t => {
        document.getElementById('tab-' + t).classList.toggle('hidden', t !== name);
    });
    if (name === 'preview') loadPreview();
}

// =====================================================================
// PROFILE MODAL
// =====================================================================
function openProfileModal(profile) {
    state.editingProfileId = profile ? profile.id : null;
    document.getElementById('profile-modal-title').textContent = profile ? 'Edit Profile' : 'New Merchant Profile';
    document.getElementById('pm-name').value         = profile?.name         || '';
    document.getElementById('pm-base-url').value     = profile?.base_url     || '';
    document.getElementById('pm-version').value      = profile?.api_version  || 'v1.0';
    document.getElementById('pm-partner-id').value   = profile?.partner_id   || '';
    document.getElementById('pm-channel-id').value   = profile?.channel_id   || '';
    document.getElementById('pm-client-key').value   = profile?.client_key   || '';
    document.getElementById('pm-client-secret').value= profile?.client_secret|| '';
    document.getElementById('pm-private-key').value  = '';
    document.getElementById('profile-modal').classList.remove('hidden');
}

function closeProfileModal() {
    document.getElementById('profile-modal').classList.add('hidden');
}

function editCurrentProfile() {
    const profile = getActiveProfile();
    if (!profile) { alert('Select a profile to edit.'); return; }
    openProfileModal(profile);
}

async function deleteCurrentProfile() {
    const profile = getActiveProfile();
    if (!profile) { alert('Select a profile to delete.'); return; }
    if (!confirm(`Delete profile "${profile.name}"?`)) return;
    await fetch(`/api/merchant-profiles/${profile.id}`, { method: 'DELETE', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    state.activeProfileId = null;
    localStorage.removeItem('activeProfileId');
    await loadProfiles();
}

async function saveProfile() {
    const data = {
        name:          document.getElementById('pm-name').value.trim(),
        base_url:      document.getElementById('pm-base-url').value.trim(),
        api_version:   document.getElementById('pm-version').value.trim(),
        partner_id:    document.getElementById('pm-partner-id').value.trim(),
        channel_id:    document.getElementById('pm-channel-id').value.trim(),
        client_key:    document.getElementById('pm-client-key').value.trim(),
        client_secret: document.getElementById('pm-client-secret').value.trim(),
    };
    const pk = document.getElementById('pm-private-key').value.trim();
    if (pk) data.private_key = pk;

    const url    = state.editingProfileId ? `/api/merchant-profiles/${state.editingProfileId}` : '/api/merchant-profiles';
    const method = state.editingProfileId ? 'PUT' : 'POST';

    const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(data),
    });
    if (res.ok) {
        const saved = await res.json();
        if (!state.editingProfileId) state.activeProfileId = saved.id;
        closeProfileModal();
        await loadProfiles();
    } else {
        const err = await res.json();
        alert('Error: ' + JSON.stringify(err.errors || err.message));
    }
}

// =====================================================================
// SAVE REQUEST
// =====================================================================
function saveCurrentRequest() {
    document.getElementById('save-name').value = state.activeEndpoint?.name || '';
    document.getElementById('save-modal').classList.remove('hidden');
}

function closeSaveModal() {
    document.getElementById('save-modal').classList.add('hidden');
}

async function confirmSave() {
    const name = document.getElementById('save-name').value.trim();
    if (!name) { alert('Enter a name.'); return; }
    let body;
    try { body = getBodyFromFields(); } catch(e) { alert('Invalid JSON body.'); return; }

    const data = {
        name,
        url:                document.getElementById('request-url').value,
        body,
        signature_type:     getSignatureType(),
        access_token:       document.getElementById('access-token-input').value || null,
        merchant_profile_id: state.activeProfileId || null,
    };

    const res = await fetch('/api/saved-requests', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(data),
    });
    if (res.ok) { closeSaveModal(); await loadSavedRequests(); }
    else { const err = await res.json(); alert('Error: ' + JSON.stringify(err.errors || err.message)); }
}

async function deleteSavedRequest(e, id) {
    e.stopPropagation();
    if (!confirm('Delete this saved request?')) return;
    await fetch(`/api/saved-requests/${id}`, { method: 'DELETE', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    await loadSavedRequests();
}

// =====================================================================
// HELPERS
// =====================================================================
function getActiveProfile() {
    return state.profiles.find(p => p.id === state.activeProfileId) || null;
}

function getSignatureType() {
    return document.querySelector('input[name="sig-type"]:checked').value;
}

function buildPayload(body, profile) {
    const payload = {
        url:                 document.getElementById('request-url').value.trim(),
        body,
        signature_type:      getSignatureType(),
        merchant_profile_id: profile.id,
    };
    if (getSignatureType() === 'symmetric') {
        payload.access_token = document.getElementById('access-token-input').value.trim();
    }
    return payload;
}

function toggleAccessTokenRow(sigType) {
    document.getElementById('access-token-row').classList.toggle('hidden', sigType === 'asymmetric');
}

document.querySelectorAll('input[name="sig-type"]').forEach(radio => {
    radio.addEventListener('change', () => toggleAccessTokenRow(radio.value));
});

function clearPreviewAndResponse() {
    document.getElementById('preview-content').innerHTML = '';
    document.getElementById('preview-status').textContent = '';
    document.getElementById('response-body').innerHTML = '';
    document.getElementById('response-status').textContent = '';
}

function setStatus(tab, msg, color) {
    const el = document.getElementById(tab + '-status');
    el.textContent = msg;
    el.className = 'mb-2 text-sm ' + (color === 'green' ? 'text-green-400' : color === 'red' ? 'text-red-400' : 'text-yellow-400');
}

function showError(tab, msg) {
    setStatus(tab, '❌ ' + msg, 'red');
    document.getElementById(tab + '-body').textContent = msg;
}

function autoResize(textarea) {
    textarea.style.height = 'auto';
    textarea.style.height = textarea.scrollHeight + 'px';
}

function escapeHTML(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function highlightJSON(json) {
    if (typeof json !== 'string') json = JSON.stringify(json, null, 2);
    json = escapeHTML(json);
    return json
        .replace(/(&quot;(.*?)&quot;)(?=\s*:)/g, '<span style="color:#51b9fe;">$1</span>')
        .replace(/:\s?&quot;(.*?)&quot;/g, ': <span style="color:#ac915c;">&quot;$1&quot;</span>')
        .replace(/:\s?(\d+\.?\d*)/g, ': <span style="color:#ac915c;">$1</span>')
        .replace(/:\s?(true|false|null)/g, ': <span style="color:#facc15;">$1</span>');
}

// =====================================================================
// ADD CSRF TOKEN TO ALL FETCH REQUESTS
// =====================================================================
const csrfToken = document.cookie.split(';').find(c => c.trim().startsWith('XSRF-TOKEN='));

// =====================================================================
// BOOT
// =====================================================================
document.addEventListener('DOMContentLoaded', init);
</script>
</body>
</html>
```

- [ ] **Step 2: Verify CSRF is handled (Laravel API routes with Sanctum use cookies)**

Open `bootstrap/app.php` and confirm API routes don't have CSRF middleware (they don't by default in Laravel 12 — API routes use `api` middleware group which excludes CSRF). No change needed.

- [ ] **Step 3: Start server and verify in browser**

```bash
cd /var/www/html/snap-sim && php artisan serve --port=8000
```

Open `http://localhost:8000` and verify:
- Sidebar shows 4 collections (Access Token, QR, Direct Debit, Virtual Account) with correct endpoint names
- Clicking an endpoint fills URL and shows form fields
- "+ New" profile button opens modal
- Merchant select dropdown works
- Tabs switch between Body / Preview / Response

- [ ] **Step 4: Commit**

```bash
git add resources/views/welcome.blade.php
git commit -m "feat: rewrite frontend with sidebar collections, merchant profiles, form params, and preview tab"
```

---

## Task 7: Final Integration Test

**Files:**
- No new files — verify the full flow end-to-end

- [ ] **Step 1: Run full test suite**

```bash
cd /var/www/html/snap-sim && php artisan test
```

Expected: all tests pass (Unit + Feature)

- [ ] **Step 2: Verify snap-collections endpoint**

```bash
curl -s http://localhost:8000/api/snap-collections | php -r "echo count(json_decode(file_get_contents('php://stdin'))); echo ' collections\n';"
```

Expected: `4 collections`

- [ ] **Step 3: Create a test profile via API**

```bash
curl -s -X POST http://localhost:8000/api/merchant-profiles \
  -H "Content-Type: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  -d '{"name":"Test Sandbox","base_url":"https://api.sandbox.fiuu.com","api_version":"v1.0","partner_id":"sya_Dev","channel_id":"95221","client_key":"my_client_key","client_secret":"my_secret"}' | python3 -m json.tool
```

Expected: JSON with `id` field and `name: "Test Sandbox"`

- [ ] **Step 4: Commit**

```bash
git add -A
git commit -m "chore: final integration verified — SNAP API Simulator complete"
```

---

## Self-Review Checklist

**Spec coverage:**
- ✅ Two DB migrations (merchant_profiles, saved_requests) — Task 1
- ✅ MerchantProfileController CRUD — Task 4
- ✅ SavedRequestController CRUD — Task 4
- ✅ SnapSignatureService (asymmetric + symmetric) — Task 2
- ✅ SendRequestController updated with both sig types + preview — Task 5
- ✅ config/snap_collections.php with all endpoints and param schemas — Task 3
- ✅ All API routes — Task 4, 5
- ✅ Frontend sidebar with collection tree — Task 6
- ✅ Merchant profile switcher — Task 6
- ✅ Form-field body params for hardcoded endpoints — Task 6
- ✅ Raw JSON mode for saved requests — Task 6
- ✅ Preview tab — Task 6
- ✅ Response tab with highlighted JSON — Task 6
- ✅ localStorage caching of active profile + last state — Task 6
- ✅ Save current request button — Task 6
- ✅ Delete saved request — Task 6
- ✅ Access token field shown/hidden based on sig type — Task 6

**No placeholders found.**

**Type consistency:** `MerchantProfile`, `SavedRequest` model names used consistently. `SnapSignatureService` method names (`signAsymmetric`, `signSymmetric`, `buildHeaders`) are consistent across Task 2 and Task 5.
