<?php

declare(strict_types=1);

namespace Misaf\VendraMultimediaApi\State;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Misaf\VendraSupport\Contracts\TenantResolver;
use Spatie\MediaLibrary\HasMedia;

final readonly class CustomerMediaAccess
{
    public const string COLLECTION = 'customer-uploads';

    public const string DISK = 'local';

    public function __construct(private TenantResolver $tenants) {}

    public function customer(?Authenticatable $customer): Model&HasMedia
    {
        $tenantId = $this->tenants->currentId();

        abort_unless($customer instanceof Model && $customer instanceof HasMedia && $tenantId !== null, 404);

        $customerTenantId = $customer->getRawOriginal($this->tenants->foreignKey());
        abort_unless(
            (is_int($customerTenantId) || is_string($customerTenantId)) && (string) $customerTenantId === (string) $tenantId,
            404,
        );

        return $customer;
    }
}
