<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedRequest extends Model
{
    protected $fillable = [
        'name', 'url', 'body', 'signature_type', 'access_token', 'merchant_profile_id',
    ];

    protected $hidden = ['access_token'];

    protected $casts = [
        'body' => 'array',
    ];

    public function merchantProfile(): BelongsTo
    {
        return $this->belongsTo(MerchantProfile::class);
    }
}
