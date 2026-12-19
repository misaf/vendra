<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\PersonalAccessToken;
use Misaf\VendraSupport\Tenancy\TenantAwareness;

/**
 * @property int $store_id
 * @property int $personal_access_token_id
 * @property string $session_hash
 * @property string $access_token
 * @property-read PersonalAccessToken|null $credential
 */
#[Fillable(['store_id', 'personal_access_token_id', 'session_hash', 'access_token'])]
#[Hidden(['session_hash', 'access_token'])]
final class StorefrontCustomerSession extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['access_token' => 'encrypted'];
    }

    /** @return BelongsTo<PersonalAccessToken, $this> */
    public function credential(): BelongsTo
    {
        return $this->belongsTo(PersonalAccessToken::class, 'personal_access_token_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function forStorefrontSession(Builder $query, string $sessionId): Builder
    {
        return $query->where('store_id', TenantAwareness::currentId())
            ->where('session_hash', hash('sha256', $sessionId));
    }
}
