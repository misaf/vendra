# Package catalog

Each package README covers installation and usage. The [2.x split workflow](../.github/workflows/split-packages.yml) lists the packages it publishes to standalone repositories.

| Area | Packages |
| --- | --- |
| Foundation | [Support](../packages/vendra-support/README.md), [API](../packages/vendra-api/README.md), [Tenant](../packages/vendra-tenant/README.md), [Testing](../packages/vendra-testing/README.md) |
| Standalone dependencies | [Email Validation](https://github.com/misaf/laravel-email-verification), [Emailable Driver](https://github.com/misaf/laravel-email-verification-emailable) |
| Catalog and sales | [Product](../packages/vendra-product/README.md), [Attribute](../packages/vendra-attribute/README.md), [Currency](../packages/vendra-currency/README.md), [Cart](../packages/vendra-cart/README.md), [Transaction](../packages/vendra-transaction/README.md), [Subscription](../packages/vendra-subscription/README.md) |
| Content and marketing | [Blog](../packages/vendra-blog/README.md), [Custom Page](../packages/vendra-custom-page/README.md), [FAQ](../packages/vendra-faq/README.md), [Multimedia](../packages/vendra-multimedia/README.md), [Tagger](../packages/vendra-tagger/README.md), [Newsletter](../packages/vendra-newsletter/README.md), [Affiliate](../packages/vendra-affiliate/README.md) |
| Customers and access | [User](../packages/vendra-user/README.md), [User Profile](../packages/vendra-user-profile/README.md), [Address](../packages/vendra-address/README.md), [Phone](../packages/vendra-phone/README.md), [Document](../packages/vendra-document/README.md), [Verification](../packages/vendra-verification/README.md), [Permission](../packages/vendra-permission/README.md), [Socialite](../packages/vendra-socialite/README.md) |
| Operations and localization | [Activity Log](../packages/vendra-activity-log/README.md), [Developer Logins](../packages/vendra-developer-logins/README.md) (development only), [Language](../packages/vendra-language/README.md), [Localization](../packages/vendra-localization/README.md) |
| Platform | [Console](../packages/vendra-console/README.md), [Reseller](../packages/vendra-reseller/README.md), [Store](../packages/vendra-store/README.md) |
| Sales and fulfillment | [Order](../packages/vendra-order/README.md), [Delivery](../packages/vendra-delivery/README.md), [Inquiry](../packages/vendra-inquiry/README.md), [Wishlist](../packages/vendra-wishlist/README.md) |
| API Platform modules | [Affiliate API](../packages/vendra-affiliate-api/README.md), [Attribute API](../packages/vendra-attribute-api/README.md), [Blog API](../packages/vendra-blog-api/README.md), [Cart API](../packages/vendra-cart-api/README.md), [Custom Page API](../packages/vendra-custom-page-api/README.md), [FAQ API](../packages/vendra-faq-api/README.md), [Multimedia API](../packages/vendra-multimedia-api/README.md), [Product API](../packages/vendra-product-api/README.md), [Delivery API](../packages/vendra-delivery-api/README.md), [Inquiry API](../packages/vendra-inquiry-api/README.md), [Newsletter API](../packages/vendra-newsletter-api/README.md), [Order API](../packages/vendra-order-api/README.md), [Wishlist API](../packages/vendra-wishlist-api/README.md) |

Domain packages use tenant contracts from [Vendra Support](../packages/vendra-support/README.md).
[Vendra Tenant](../packages/vendra-tenant/README.md) implements those contracts, and
[Vendra Store](../packages/vendra-store/README.md) provides the concrete tenant model
in the host. API packages expose domain behavior over API Platform. The host serves OpenAPI
at `/api/docs` and uses the [`window.api` fetch client](../resources/js/bootstrap.js).

The 2.x split workflow publishes 41 of the 49 packages in this catalog.
Delivery, Delivery API, Inquiry, Inquiry API, Order, Order API, Wishlist, and
Wishlist API are outside that workflow's matrix. Their READMEs describe setup in
a Laravel host where the package is available to Composer.
