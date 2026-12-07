# Attribute integration

## Usage

Add attribute values to an Eloquent model with the provided concern:

```php
use Illuminate\Database\Eloquent\Model;
use Misaf\VendraAttribute\Concerns\HasAttributeValues;

final class Product extends Model
{
    use HasAttributeValues;
}
```

Alternatively, a model may extend `Misaf\VendraAttribute\Models\AttributableModel`.

Create an attribute definition:

```php
use Misaf\VendraAttribute\Models\Attribute;

$weight = Attribute::query()->create([
    'name' => 'Weight',
    'description' => 'Shipping weight',
    'unit' => 'kg',
    'active' => true,
]);
```

Assign a value to any attributable model:

```php
$product->attributeValues()->create([
    'attribute_id' => $weight->id,
    'value' => '1.2',
]);
```

Load values with their definitions:

```php
$product->load('attributeValues.attribute');

foreach ($product->attributeValues as $attributeValue) {
    $name = $attributeValue->attribute->name;
    $value = $attributeValue->value;
    $unit = $attributeValue->attribute->unit;
}
```

When Tagger is installed, create tags of the reserved `attribute` type.

## Tenant Awareness

The package never depends on a concrete tenant provider. Both `Attribute` and `AttributeValue` use the resolver-driven tenancy support from `misaf/vendra-support`.

- With the default null resolver, records are global and the migrations omit `tenant_id`.
- When a tenant provider binds an available resolver, migrations add `tenant_id`, and models are scoped and stamped automatically.

Do not assign `tenant_id` manually.

## Filament

Attribute definitions are managed in the shared `Catalog` cluster. By default,
the plugin is registered on the `admin` panel.

Configure panels, the navigation group, and available units in `config/vendra-attribute.php` after publishing the configuration.

## Seeding Permissions

```bash
php artisan vendra-attribute:seed
```

When tenancy is enabled, an optional tenant ID or slug may be supplied:

```bash
php artisan vendra-attribute:seed tenant-slug
```

## Integration boundary

`EloquentAttributeResolver` implements Support’s `AttributeResolver` and
applies the configured tenant column even for a custom model without a tenant scope.
A tenantless caller sees platform rows. Empty catalogs and missing tables fall
back silently. Unexpected failures are reported before falling back.
