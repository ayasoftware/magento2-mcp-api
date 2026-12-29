# Magento 2 MCP API

Additional REST API endpoints for Magento 2 MCP Server that extend Magento's native capabilities: indexers, caches, coupons, SEO and product reviews.

## Version

**Current Version:** 1.6.0

## Installation

```bash
composer require ayasoftware/magento2-mcp-api
php bin/magento module:enable Ayasoftware_McpApi
php bin/magento setup:upgrade
php bin/magento setup:di:compile   # production mode only
php bin/magento cache:flush
```

## Connect your store to the Magento Store Assistant (1.4.0+)

The module installs an integration named **Ayasoftware Store Assistant**:

1. In the Magento admin, go to **System > Extensions > Integrations**.
2. Click **Activate** next to **Ayasoftware Store Assistant**, then **Allow**.
3. In the window that opens, sign in to (or create) your Ayasoftware account and click **Connect store**.

That's it: no token to copy, and no need to enable "Allow OAuth Access Tokens to be used as
standalone Bearer tokens", because the Store Assistant signs its requests with OAuth 1.0a.
To disconnect, delete the integration in Magento or remove the store in your dashboard.
If the window says the request expired, click **Reauthorize** on the integration.

### Choose what the Store Assistant can access (1.6.0+)

By default the integration has **All** resources, so every Store Assistant tool works.
Magento does not let you edit an integration that a module installs, so the module has its
own setting: **Stores > Configuration > Ayasoftware > Store Assistant (MCP API) > Store
Assistant Access**.

- **Resource Access: All** (default) gives full API access, as before.
- **Resource Access: Custom** shows Magento's resource tree. Untick what the Store Assistant
  should not read or change (for example Customers or Sales) and save. The change applies at
  once, without reconnecting the store, and `setup:upgrade` keeps it.

A tool that needs a resource you unticked fails with a message naming the missing Magento
permission. Switching back to All restores full access.

## Features

### Indexer Management
Advanced indexer operations beyond Magento's default REST API.

### Coupon Management
Update individual coupon properties (not available in Magento's default REST API).

### Product Reviews (1.5.0+)
List, read, create, update, approve, reject and delete product reviews over REST.
Magento Open Source has no REST API for reviews. This was the separate
`ayasoftware/magento2-review-api` package until 1.5.0, which merged it in: one
module now covers every Store Assistant tool. See "Upgrading from magento2-review-api".

### Cache Management
Flush or clean caches over REST. Magento exposes cache management through the
CLI and admin only, with no REST route at all, so an API client has no way to
clear a cache without this module.

## Layout

- `composer.json`
- `src/registration.php`
- `src/etc/module.xml`
- `src/etc/acl.xml`
- `src/etc/di.xml`
- `src/etc/webapi.xml`
- `src/etc/integration.xml` (the Ayasoftware Store Assistant integration)
- `src/etc/adminhtml/system.xml`, `src/etc/config.xml`, `src/Model/StoreAssistantAccess.php` (Store Assistant Access setting, applied by `src/Setup/Recurring.php` and `src/Observer/`)
- `src/Plugin/KeepStoreAssistantIntegration.php` (keeps the integration through `setup:upgrade`)
- `src/Api/IndexerManagementInterface.php`
- `src/Model/IndexerManagement.php`
- `src/Api/CouponManagementInterface.php`
- `src/Model/CouponManagement.php`
- `src/etc/fieldset.xml` and `src/Review/` (product reviews, merged from magento2-review-api)

## Endpoints

### Product Reviews (1.5.0+)

Same URLs, responses and ACL resource (`Ayasoftware_ReviewApi::reviews`) as
magento2-review-api 2.0.0.

- `GET /V1/reviews` - Search reviews (`searchCriteria`)
- `GET /V1/reviews/:reviewId` - Get one review
- `POST /V1/reviews` - Create a review, with optional ratings
- `PUT /V1/reviews/:id` - Update a review; send `status_id` (or `review_status`) 2 to approve, 3 to reject
- `DELETE /V1/reviews/:reviewId` - Delete a review
- `GET /V1/products/:sku/reviews` - Reviews of one product. Returns `items`, `requested_sku`,
  `resolved_sku`, `resolved_from_configurable_child` and `message`: for a configurable
  product's variation SKU with no reviews of its own, the configurable parent's reviews are
  returned, because Magento attaches reviews to the parent.

### Indexer Management

- `POST /V1/mg_indexer_reindex` - Reindex all indexers
- `GET /V1/mg_indexer_info` - Get info for all indexers
- `GET /V1/mg_indexer_info/:indexerId` - Get info for specific indexer
- `POST /V1/mg_indexer_reindex/:indexerId` - Reindex specific indexer
- `POST /V1/mg_indexer_reindex_search` - Reindex search index only
- `GET /V1/mg_indexer_status` - Get status for all indexers
- `GET /V1/mg_indexer_status/:indexerId` - Get status for specific indexer
- `POST /V1/mg_indexer_reindex_invalid` - Reindex only the indexers Magento has marked invalid

### Cache Management

- `POST /V1/mg_cache_flush` - Flush every cache storage (equivalent to `bin/magento cache:flush`)
- `POST /V1/mg_cache_clean` - Clean named cache types, body `{"types": ["config", "layout"]}`
- `GET /V1/mg_cache_info` - List the cache types this store knows about and whether each is enabled

#### Flush Cache Example

```bash
curl -X POST "https://your-store.com/rest/V1/mg_cache_flush"   -H "Authorization: Bearer your-access-token"   -H "Content-Type: application/json"   -d '{}'
```

Cleaning an unknown type is rejected, and the response lists the valid types.

### Coupon Management

- `PUT /V1/mg_coupon/:couponId` - Update coupon properties

#### Update Coupon Example

```bash
curl -X PUT "https://your-store.com/rest/V1/mg_coupon/123" \
  -H "Authorization: Bearer your-access-token" \
  -H "Content-Type: application/json" \
  -d '{
    "couponData": {
      "code": "SUMMER2026",
      "usage_limit": 1000,
      "usage_per_customer": 5,
      "expiration_date": "2026-08-31"
    }
  }'
```

**Updatable Fields:**
- `code` - Coupon code string
- `usage_limit` - Maximum number of times coupon can be used
- `usage_per_customer` - Maximum uses per customer
- `times_used` - Current usage count
- `expiration_date` - Expiration date (Y-m-d format)
- `is_primary` - Whether this is the primary coupon for the rule

## Upgrading to 1.6.0

```bash
composer require ayasoftware/magento2-mcp-api:^1.6
php bin/magento setup:upgrade
php bin/magento setup:di:compile   # production mode only
php bin/magento cache:flush
```

Up to 1.5.0, every `setup:upgrade` made Magento delete and recreate the "Ayasoftware Store
Assistant" integration, which disconnected the store. 1.6.0 stops that, but in production mode
its fix only takes effect after `setup:di:compile`, so the upgrade to 1.6.0 itself can still
reset the integration one last time. If System > Extensions > Integrations shows it as
**Reset** or **Inactive** afterwards, click **Activate** (or **Reauthorize**), then **Allow**, and
click **Connect store** in the window that opens. Later upgrades keep the connection.

## Upgrading from magento2-review-api

1.5.0 declares that it replaces `ayasoftware/magento2-review-api`, so Composer removes that
package when you upgrade:

```bash
composer require ayasoftware/magento2-mcp-api:^1.5
php bin/magento setup:upgrade
php bin/magento setup:di:compile   # production mode only
php bin/magento cache:flush
```

`setup:upgrade` drops `Ayasoftware_ReviewApi` from `app/etc/config.php`. If you installed
review-api by copying it into `app/code/Ayasoftware/ReviewApi`, delete that folder and run
`setup:upgrade` again. Leaving it in place does no harm (both modules serve the same routes and
share one ACL tree), but there is no reason to keep it. Integrations granted "Review Management"
keep that access: the ACL resource id is unchanged.

## Changelog

### 1.6.0

- **Store Assistant Access setting** (Stores > Configuration > Ayasoftware > Store Assistant
  (MCP API)): keep **All** (default) or choose **Custom** and tick the resources the
  "Ayasoftware Store Assistant" integration may use, in the same tree as Magento's role editor.
  Applied on save and on every `setup:upgrade`, which no longer resets the integration to All
  when Custom is chosen. Stores that don't change the setting keep full access.
- **Fix: setup:upgrade no longer disconnects the store.** Magento deleted and recreated the
  "Ayasoftware Store Assistant" integration on every `setup:upgrade` (for any extension),
  because its granted resources never match integration.xml, so the merchant had to click
  Reauthorize and connect again. The existing integration is now kept and updated in place.

### 1.5.0

- **Product reviews merged in** from `ayasoftware/magento2-review-api` 2.0.0: `/V1/reviews`
  (search, get, create, update, delete) and `/V1/products/:sku/reviews`, with the same URLs,
  responses and ACL resource. Classes moved to `Ayasoftware\McpApi\Review\`.
- `composer.json` replaces `ayasoftware/magento2-review-api`, so the two cannot be installed
  side by side through Composer, and upgrading removes the old package.
- Requires `magento/module-review` and `magento/module-configurable-product` (both part of
  every Magento 2.4 install).

### 1.3.1

Republishes 1.3.0 unchanged. The 1.3.0 tag was moved to a different commit
after release, and Packagist keeps published versions immutable, so the code
is reissued here under a new version. No functional difference from 1.3.0.

### 1.3.0

- **Added cache management**: `mg_cache_flush`, `mg_cache_clean` and `mg_cache_info`.
  Magento has no REST route for caches, so API clients previously had no way to
  clear one.
- **Added `mg_indexer_reindex_invalid`** to rebuild only the indexers Magento has
  marked invalid.
- **Fixed indexer identity.** `indexer_id` was read from the indexer collection's
  array key, which is a row number rather than the indexer id. Every by-id
  lookup therefore reported the indexer missing, and listings returned ids like
  "0" and "1". Responses now carry the real id, such as `catalog_product_price`.
- **Fixed indexer status**, which was read through `getData('status')` and always
  came back as an empty string. It now uses `getStatus()`.

Both fixes change the shape of existing responses, which is why this is a minor
version rather than a patch.

## License

MIT
