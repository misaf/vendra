<?php

declare(strict_types=1);

namespace Misaf\VendraCart\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Misaf\VendraSupport\Tenancy\BelongsToTenant;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $token_hash
 * @property string $currency_code
 * @property list<array{productId: int, quantity: int}> $lines
 * @property Carbon $expires_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['token_hash', 'currency_code', 'lines', 'expires_at'])]
#[Hidden(['tenant_id', 'token_hash'])]
final class CartHandoff extends Model
{
    use BelongsToTenant;
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'lines' => 'array',
            'expires_at' => 'datetime',
        ];
    }
}
