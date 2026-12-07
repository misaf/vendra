# Tag management and integration

## Configuration

`config/vendra-tagger.php` exposes two integration options:

```php
return [
    'panels' => ['admin'],
    'navigation_group' => 'vendra-support::navigation.groups.Content',
];
```

`panels` accepts one panel ID or an array of IDs. `navigation_group` accepts a translation key or literal label and can also be overridden through `TaggerPlugin::navigationGroup()`.

Tenant awareness is not configured here. When a tenant provider binds an available `TenantResolver`, the package adds and scopes `tenant_id`; otherwise it operates without tenant ownership.

## Usage

Create a tag:

```php
use Misaf\VendraTagger\Models\Tagger;

$tag = Tagger::findOrCreate('Featured', type: 'content', locale: 'en');
```

Create a tag with an explicit translated slug:

```php
$tag = Tagger::query()->create([
    'name' => ['en' => 'Featured products'],
    'slug' => ['en' => 'hand-picked'],
    'type' => 'content',
]);
```

Load ordered tags by type:

```php
$tags = Tagger::withType('content')->get();
```

Attach tags to an Eloquent model using Spatie's trait:

```php
use Illuminate\Database\Eloquent\Model;
use Spatie\Tags\HasTags;

final class Article extends Model
{
    use HasTags;
}

$article->attachTag('Featured', 'content');
```

### Vendra consumer integrations

Tagger binds the shared Support `TagResolver`. Product, User, Blog, Affiliate, Attribute, and FAQ detect that capability and enable their tag relations and Filament fields without depending on this package.

Create tags with the consumer's reserved type (`product`, `user`, `blog`, `affiliate`, `attribute`, or `faq`):

```php
$tag = Tagger::findOrCreate('Featured', type: 'product', locale: 'en');
```

Do not add Product imports or dependencies to Tagger. Shared relationship metadata belongs to `misaf/vendra-support`.

## Filament

By default, tag management is available on the `admin` panel in the shared Content navigation group. The resource supports translated name and slug editing, filtering, sorting, and drag-and-drop position updates. Names and slugs are validated within the current tenant and tag type; the type itself may be reused by any number of tags.
