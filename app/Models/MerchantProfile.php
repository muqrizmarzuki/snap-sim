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

    protected $hidden = ['private_key', 'client_secret'];

    public function savedRequests(): HasMany
    {
        return $this->hasMany(SavedRequest::class);
    }
}
