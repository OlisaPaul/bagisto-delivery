# Understanding This Codebase

## 1. What this system is

This repository is a **modular monolith** built on **Laravel 11** and **Bagisto 2.3.x**. It runs as one deployable application, one database, and one web process, but most business features live in separate in-repo packages under `packages/Webkul/*`.

Architecturally, it is:

- **Laravel application shell** for bootstrapping, config, middleware, console, and environment handling.
- **Bagisto package ecosystem** for ecommerce behavior: catalog, checkout, sales, customer, admin, shipping, payment, theme, etc.
- **Package-oriented MVC + repository + event-driven extensions**:
  - controllers handle HTTP,
  - repositories handle persistence,
  - models define relationships,
  - service providers self-register routes/views/migrations/listeners,
  - events and view render hooks connect modules indirectly.

The codebase is not organized around `app/` the way a typical Laravel app is. The real application lives mostly in the Webkul packages.

Key entry files:
- `bootstrap/app.php`
- `bootstrap/providers.php`
- `composer.json`
- `config/concord.php`

---

## 2. Major folders and responsibility

- `app/`
  - Thin project-level overrides only.
  - Contains custom cookie middleware and `AppServiceProvider`.
  - Files: `app/Providers/AppServiceProvider.php`, `app/Http/Middleware/EncryptCookies.php`

- `bootstrap/`
  - Laravel 11 application bootstrap and provider registration.
  - Global middleware is adjusted here.
  - Files: `bootstrap/app.php`, `bootstrap/providers.php`

- `config/`
  - Laravel config plus Bagisto-specific config like themes, Concord modules, repository cache, OpenAI, queues, services.
  - Important files: `config/themes.php`, `config/concord.php`, `config/queue.php`, `config/services.php`

- `routes/`
  - Almost empty at project level.
  - Real HTTP routes come from package service providers.
  - Files: `routes/web.php`, `routes/console.php`

- `packages/Webkul/`
  - The actual application.
  - Each package is a self-contained module with `Providers`, `Routes`, `Models`, `Repositories`, `Resources`, and often `Listeners`, `Jobs`, `Helpers`, `Config`.
  - Core packages to learn first: `Core`, `Theme`, `Shop`, `Admin`, `Product`, `Checkout`, `Sales`, `Customer`, `Shipping`, `Payment`, `NigeriaDelivery`.

- `resources/`
  - Project-level assets and views, but Bagisto’s active themes mostly point to `resources/themes/*` and `resources/admin-themes/*`.

- `database/`
  - Root seeder only delegates into installer seeding.
  - File: `database/seeders/DatabaseSeeder.php`

- `public/`, `storage/`, `vendor/`
  - Standard Laravel runtime/output/dependency directories.

---

## 3. How the app boots and how requests flow

### Bootstrap flow

1. `artisan` or the web entrypoint loads Composer.
2. Laravel is configured in `bootstrap/app.php`.
3. Providers from `bootstrap/providers.php` are loaded.
4. Each package provider registers routes, views, config, listeners, commands, migrations, bindings.
5. Request middleware runs.
6. Package route files resolve the controller.
7. Controllers call repositories/services/facades.
8. Events fire and listeners do secondary work.
9. Blade views render through Bagisto theme/view systems.

### Important boot-time behavior

- `routes/web.php` is effectively unused.
- `ShopServiceProvider` and `AdminServiceProvider` load their own route files.
- `CoreServiceProvider` overrides Laravel defaults like exception handler, maintenance middleware, blade compiler.
- `CanInstall` middleware redirects the entire app to installer routes until installation is complete.
- Concord modules in `config/concord.php` register package models and proxies.

Files involved:
- `packages/Webkul/Shop/src/Providers/ShopServiceProvider.php`
- `packages/Webkul/Admin/src/Providers/AdminServiceProvider.php`
- `packages/Webkul/Core/src/Providers/CoreServiceProvider.php`
- `packages/Webkul/Installer/src/Http/Middleware/CanInstall.php`

Things to be careful about:
- Routes are scattered across packages, not centralized.
- Some behavior is injected by listeners and view render events, so a controller is often not the whole story.
- Maintenance mode is customized per channel/admin path.

---

## 4. Core building blocks you need to understand first

### A. `core()` and `Core`

What it is:
- Bagisto’s global application helper/facade for channel, locale, currency, config, dates, pricing.

Why it exists:
- To centralize Bagisto’s multi-channel and multi-locale behavior.

How it works:
- `core()` comes from `packages/Webkul/Core/src/Http/helpers.php`.
- The concrete implementation is `packages/Webkul/Core/src/Core.php`.
- It resolves current channel by hostname, current locale by request/session/channel, and current currency by request/session/channel.
- It is also the gateway to system config through `core()->getConfigData(...)`.

Files involved:
- `packages/Webkul/Core/src/Http/helpers.php`
- `packages/Webkul/Core/src/Core.php`

Things to be careful about:
- Channel, locale, and currency are request-sensitive.
- A lot of code depends on `core()` implicitly, so behavior changes by hostname/session/config.

### B. Repository layer

What it is:
- Most persistence goes through repositories instead of raw model access.

Why it exists:
- Bagisto standardizes data access and adds repository cache behavior.

How it works:
- Base repository is `packages/Webkul/Core/src/Eloquent/Repository.php`.
- Package repositories extend it and declare `model()`.
- Common helpers: `findOneByField`, `findOneWhere`, `scopeQuery`, `with`.

Files involved:
- `packages/Webkul/Core/src/Eloquent/Repository.php`

Things to be careful about:
- Repository events trigger cache cleaning.
- Many business flows use repositories plus events, not just repositories alone.

### C. Concord modules and proxies

What it is:
- Bagisto uses Konekt Concord to register package models/contracts/proxies.

Why it exists:
- To allow package-level model indirection and override-friendly architecture.

How it works:
- Module providers are listed in `config/concord.php`.
- `CoreModuleServiceProvider` extends Concord’s base module provider.
- Many models are referenced through `*Proxy::modelClass()` or contracts rather than concrete classes.

Files involved:
- `config/concord.php`
- `packages/Webkul/Core/src/Providers/CoreModuleServiceProvider.php`

Things to be careful about:
- A repository may declare a contract, not a model class.
- A model relationship may point to a proxy, not a concrete class.

### D. Theme and view render events

What it is:
- The storefront/admin rendering system and extension hook system.

Why it exists:
- To let modules inject markup into views without directly editing the Blade file.

How it works:
- Theme helpers live in `packages/Webkul/Theme/src/Http/helpers.php`.
- Theme selection is handled by `packages/Webkul/Shop/src/Http/Middleware/Theme.php` and `packages/Webkul/Theme/src/Themes.php`.
- `view_render_event('event.name')` dispatches a string event through `packages/Webkul/Theme/src/ViewRenderEventManager.php`.

Things to be careful about:
- A Blade file can have runtime-injected content from unrelated packages.
- Theme asset resolution goes through Bagisto’s Vite/theme layer, not plain Laravel asset conventions.

---

## 5. Storefront

What it is:
- The customer-facing shop UI and its API endpoints.

Why it exists:
- Product browsing, cart, account, checkout, search, CMS, compare, subscriptions.

How it works:
- Routes are loaded from the shop package via `packages/Webkul/Shop/src/Providers/ShopServiceProvider.php`.
- Middleware group `shop` applies theme, locale, and currency.
- Route files are split into storefront, customer, checkout, and API files.

Files involved:
- `packages/Webkul/Shop/src/Routes/web.php`
- `packages/Webkul/Shop/src/Routes/store-front-routes.php`
- `packages/Webkul/Shop/src/Routes/customer-routes.php`
- `packages/Webkul/Shop/src/Routes/checkout-routes.php`
- `packages/Webkul/Shop/src/Routes/api.php`

Things to be careful about:
- `Route::fallback(...)` is the product/category URL resolver, so “random storefront URLs” are not random; they are routed through the proxy controller.
- Cache middleware is used on many storefront pages.
- Storefront API and storefront HTML routes coexist in the same package.

### Important workflow: product/category page resolution

Where request starts:
- Any unmatched storefront URL hits the fallback route in `packages/Webkul/Shop/src/Routes/store-front-routes.php`

How it works:
- `packages/Webkul/Shop/src/Http/Controllers/ProductsCategoriesProxyController.php` inspects the path.
- It tries category by slug.
- Then product by slug, using database or elastic search mode.
- Then category/product URL rewrite tables.
- If nothing matches, it aborts 404.

Things to be careful about:
- SEO URLs are not defined as explicit route patterns.
- URL rewrite data in Marketing package affects storefront routing.

---

## 6. Admin

What it is:
- The internal back office for catalog, customers, marketing, settings, sales, reporting.

Why it exists:
- Operational control of the ecommerce system.

How it works:
- Admin routes are loaded by `packages/Webkul/Admin/src/Providers/AdminServiceProvider.php`.
- The admin route prefix is `config('app.admin_url')`, not hardcoded.
- The main route aggregator is `packages/Webkul/Admin/src/Routes/web.php`.

Files involved:
- `packages/Webkul/Admin/src/Routes/web.php`
- `packages/Webkul/Admin/src/Routes/sales-routes.php`

Things to be careful about:
- The admin is not a separate app; it shares models, events, and most services with the storefront.
- Maintenance mode explicitly exempts admin URLs.

---

## 7. Catalog and data model foundation

What it is:
- Product, category, attribute-family, price/inventory indexing, search integration.

Why it exists:
- This is the domain backbone of the shop.

How it works:
- `Product` is heavily dynamic: many product fields are not fixed DB columns but attribute values resolved at runtime.
- `Category` is hierarchical using nested-set behavior.
- `Channel` controls hostname, locale, currency, root category, maintenance behavior.

Files involved:
- `packages/Webkul/Product/src/Models/Product.php`
- `packages/Webkul/Category/src/Models/Category.php`
- `packages/Webkul/Core/src/Models/Channel.php`

Things to be careful about:
- `Product::getAttribute()` is overridden. Accessing `$product->name`, `$product->url_key`, etc. may resolve from attribute values, not physical columns.
- Category translations and channel/locale fallbacks affect displayed data.
- Product search/index behavior can be queue-backed and event-driven.

---

## 8. Customer, cart, checkout, and order creation

### Customer

What it is:
- Customer auth, profile, addresses, orders, wishlist, reviews, subscriptions.

Files involved:
- `packages/Webkul/Customer/src/Models/Customer.php`
- `packages/Webkul/Shop/src/Routes/customer-routes.php`

Things to be careful about:
- Customer auth uses the `customer` guard.
- Customers are tied to channel and customer group.

### Cart

What it is:
- Session/customer-backed shopping cart domain object.

Why it exists:
- It is the working state before an order is created.

How it works:
- The facade `Cart` resolves to `packages/Webkul/Checkout/src/Cart.php`.
- It initializes from logged-in customer or session cart ID.
- It creates/updates cart items, addresses, shipping method, payment method, coupon code.
- `collectTotals()` recalculates item tax, shipping tax, discounts, totals.

Files involved:
- `packages/Webkul/Checkout/src/Cart.php`
- `packages/Webkul/Checkout/src/Models/Cart.php`
- `packages/Webkul/Checkout/src/Models/CartAddress.php`

Things to be careful about:
- Cart state lives partly in DB and partly in session.
- Saving addresses resets shipping method.
- Tax and shipping totals are recalculated frequently and can mutate item pricing.

### Main checkout workflow

Where request starts:
- HTML page: `packages/Webkul/Shop/src/Http/Controllers/OnepageController.php`
- API flow: `packages/Webkul/Shop/src/Http/Controllers/API/OnepageController.php`

Step-by-step:
1. Customer adds products via `packages/Webkul/Shop/src/Http/Controllers/API/CartController.php`, which calls `Cart::addProduct(...)`.
2. Address API stores billing/shipping through `Cart::saveAddresses(...)`.
3. Shipping methods are collected through `packages/Webkul/Shipping/src/Shipping.php`.
4. Payment methods are resolved through `packages/Webkul/Payment/src/Payment.php`.
5. `storeOrder()` validates cart state.
6. The cart is transformed into order payload by `packages/Webkul/Sales/src/Transformers/OrderResource.php`.
7. `packages/Webkul/Sales/src/Repositories/OrderRepository.php` creates the order, addresses, payment, and items inside a transaction.
8. `checkout.order.save.after` fires.
9. Cart is deactivated and success page is shown.

Things to be careful about:
- Side effects happen after order creation through event listeners.
- `OrderRepository::createOrderIfNotThenRetry()` retries recursively on exceptions.
- Guest checkout rules depend on cart contents, not just global config.

---

## 9. Sales lifecycle after order creation

What it is:
- Post-order operations: invoice, shipment, refund, cancel, status updates.

Why it exists:
- This is the operational sales pipeline after checkout.

How it works:
- Orders are stored in `packages/Webkul/Sales/src/Models/Order.php`.
- Admin sales controllers call repositories.
- Invoice/shipment/refund repositories update totals and order status, and dispatch events.

Files involved:
- `packages/Webkul/Admin/src/Http/Controllers/Sales/OrderController.php`
- `packages/Webkul/Sales/src/Repositories/OrderRepository.php`
- `packages/Webkul/Sales/src/Repositories/InvoiceRepository.php`
- `packages/Webkul/Sales/src/Repositories/ShipmentRepository.php`
- `packages/Webkul/Sales/src/Repositories/RefundRepository.php`

Things to be careful about:
- Inventory updates happen during invoice/shipment/refund flows.
- Order status is computed, not just manually assigned.
- Child items of composite products are handled separately.

---

## 10. Custom package: Nigeria delivery

This is the most important custom business logic in this repository.

### What it is

A custom shipping/delivery module that:
- registers a `nigeria_delivery` shipping carrier,
- estimates delivery price from Kwik or Sendbox,
- creates delivery records after order placement,
- sends SMS updates through Termii,
- exposes admin delivery management and storefront order tracking.

### Why it exists

To extend standard Bagisto checkout/sales with a Nigeria-focused last-mile delivery workflow.

### How it works

- Service provider: `packages/Webkul/NigeriaDelivery/src/Providers/NigeriaDeliveryServiceProvider.php`
- It injects a carrier config at runtime.
- It binds `CourierInterface` to either `KwikCourier` or `SendboxCourier` based on config.
- It loads admin and shop routes.
- It subscribes to order events.

### Main workflow: shipping-rate estimation

Where request starts:
- Checkout address flow eventually calls `Shipping::collectRates()`.

Files/functions involved:
- `packages/Webkul/Shipping/src/Shipping.php`
- `packages/Webkul/NigeriaDelivery/src/Carriers/NigeriaDelivery.php`
- `packages/Webkul/NigeriaDelivery/src/Services/Courier/KwikCourier.php`
- `packages/Webkul/NigeriaDelivery/src/Services/Courier/SendboxCourier.php`
- `packages/Webkul/NigeriaDelivery/src/Helpers/Geocoder.php`

Data flow:
1. Checkout collects shipping rates for every configured carrier.
2. `NigeriaDelivery::calculate()` reads store config and current cart shipping address.
3. It geocodes the destination city/state.
4. It builds courier-specific pickup/delivery payloads.
5. It requests an estimated price from Kwik or Sendbox.
6. It returns a `CartShippingRate` object to the checkout flow.

Things to be careful about:
- The carrier config is set in PHP during boot, not only from static config files.
- Geocoding is not external; it uses a hardcoded Nigerian city map with Lagos fallback.

### Main workflow: delivery creation after order

Where request starts:
- `OrderRepository` dispatches `checkout.order.save.after`.

Files/functions involved:
- `packages/Webkul/Sales/src/Repositories/OrderRepository.php`
- `packages/Webkul/NigeriaDelivery/src/Listeners/OrderEventSubscriber.php`
- `packages/Webkul/NigeriaDelivery/src/Services/DeliveryService.php`
- `packages/Webkul/NigeriaDelivery/src/Repositories/DeliveryRepository.php`
- `packages/Webkul/NigeriaDelivery/src/Models/Delivery.php`

Data flow:
1. Order is created.
2. Event subscriber receives the order.
3. If it has a shipping address, `DeliveryService::assignRider()` runs.
4. It builds courier payload from order data and order items.
5. It calls `createDelivery(...)` on the selected courier.
6. It stores a row in `deliveries`.
7. It sends an SMS confirmation with Termii.

Things to be careful about:
- This flow is event-driven, not called directly from checkout controller.
- A delivery record can be created in `pending` or `failed` state depending on courier API outcome.

### Main workflow: admin delivery management and customer tracking

Files involved:
- `packages/Webkul/NigeriaDelivery/src/Routes/admin-routes.php`
- `packages/Webkul/NigeriaDelivery/src/Routes/shop-routes.php`
- `packages/Webkul/NigeriaDelivery/src/Http/Controllers/Admin/DeliveryController.php`
- `packages/Webkul/NigeriaDelivery/src/Http/Controllers/Shop/TrackingController.php`

Things to be careful about:
- Delivery status is separate from order status.
- Tracking page builds its own delivery timeline from the delivery record.

### Hidden complexity here

- There are **two similarly named packages**:
  - active: `packages/Webkul/NigeriaDelivery/src/Providers/NigeriaDeliveryServiceProvider.php`
  - legacy/inactive-looking: `packages/Webkul/NigerianDelivery/src/Providers/NigerianDeliveryServiceProvider.php`
- Only `NigeriaDelivery` is registered in bootstrap providers. `NigerianDelivery` looks like an older package still present in the repo/autoload space.

---

## 11. Payment and external integrations

### Active/custom integrations visible in code

- Flutterwave payment:
  - `packages/Webkul/Payment/src/Payment/Flutterwave.php`
  - `packages/Webkul/Shop/src/Http/Controllers/FlutterwaveController.php`

- Nigeria delivery couriers:
  - `packages/Webkul/NigeriaDelivery/src/Services/Courier/KwikCourier.php`
  - `packages/Webkul/NigeriaDelivery/src/Services/Courier/SendboxCourier.php`

- SMS:
  - `packages/Webkul/NigeriaDelivery/src/Services/Notification/TermiiService.php`

- Social login providers:
  - configured in `config/services.php`

- OpenAI / Magic AI:
  - `config/openai.php`
  - `packages/Webkul/Shop/src/Http/Controllers/OnepageController.php`
  - used to generate checkout success messaging

### Webhooks

- Flutterwave webhook endpoint exists in `packages/Webkul/Shop/src/Routes/checkout-routes.php` and is handled by `packages/Webkul/Shop/src/Http/Controllers/FlutterwaveController.php`

### Queues

- Default queue connection is `database` in `config/queue.php`
- Queue-backed jobs exist for product indexing, catalog rule indexing, sitemap processing, marketing search terms, import workflows.

### Cron/scheduled commands

Scheduled in service providers, not in one central scheduler file:
- `invoice:cron` in `packages/Webkul/Core/src/Providers/CoreServiceProvider.php`
- `campaign:process` in `packages/Webkul/Marketing/src/Providers/MarketingServiceProvider.php`
- `indexer:index --type=price` in `packages/Webkul/Product/src/Providers/ProductServiceProvider.php`
- `product:price-rule:index` in `packages/Webkul/CatalogRule/src/Providers/CatalogRuleServiceProvider.php`

---

## 12. Data layer: key models and relationships

Most important relationships a new developer should know:

- `Channel`
  - has locales, currencies, inventory sources, root category
- `Category`
  - nested tree, translated, belongs to many products
- `Product`
  - belongs to attribute family, categories, channels
  - has attribute values, flats, inventories, variants, media, reviews
- `Customer`
  - belongs to group/channel
  - has addresses, carts, orders, wishlist items, reviews
- `Cart`
  - has items, billing address, shipping address, shipping rates, payment
- `Order`
  - belongs to cart/customer/channel
  - has items, addresses, payment, invoices, shipments, refunds, transactions
- `Delivery`
  - belongs to order

Important files:
- `packages/Webkul/Core/src/Models/Channel.php`
- `packages/Webkul/Category/src/Models/Category.php`
- `packages/Webkul/Product/src/Models/Product.php`
- `packages/Webkul/Customer/src/Models/Customer.php`
- `packages/Webkul/Checkout/src/Models/Cart.php`
- `packages/Webkul/Sales/src/Models/Order.php`
- `packages/Webkul/NigeriaDelivery/src/Models/Delivery.php`

Things to be careful about:
- Some attributes are translated.
- Some attributes are dynamic EAV-style values.
- Some relationships use proxies/contracts rather than concrete models.

---

## 13. “If you don’t know this, you’ll be confused” list

- The top-level Laravel app is thin; the real app is in `packages/Webkul/*`.
- `routes/web.php` being empty is normal here.
- Product pages and category pages are resolved by a fallback proxy controller.
- `core()` is everywhere and controls channel/locale/currency/config behavior.
- Product data is partly EAV-like and dynamically resolved.
- Events use string names like `checkout.order.save.after`, not typed event classes.
- Views can be modified indirectly through `view_render_event(...)`.
- Scheduled tasks are registered inside package service providers.
- There is legacy-looking delivery code under both `NigeriaDelivery` and `NigerianDelivery`.

---

## 14. Critical files to understand first

Read these first, in this order:

1. `composer.json`
2. `bootstrap/app.php`
3. `bootstrap/providers.php`
4. `config/concord.php`
5. `packages/Webkul/Core/src/Core.php`
6. `packages/Webkul/Shop/src/Providers/ShopServiceProvider.php`
7. `packages/Webkul/Admin/src/Providers/AdminServiceProvider.php`
8. `packages/Webkul/Checkout/src/Cart.php`
9. `packages/Webkul/Sales/src/Repositories/OrderRepository.php`
10. `packages/Webkul/NigeriaDelivery/src/Providers/NigeriaDeliveryServiceProvider.php`

---

## 15. New developer questions, answered from the code

- “Where do storefront routes live?”
  - In the Shop package route files, loaded by `packages/Webkul/Shop/src/Providers/ShopServiceProvider.php`.

- “Where do admin routes live?”
  - In the Admin package route files, loaded by `packages/Webkul/Admin/src/Providers/AdminServiceProvider.php`.

- “How is an order created?”
  - Checkout API validates cart state, transforms the cart through `packages/Webkul/Sales/src/Transformers/OrderResource.php`, then persists via `packages/Webkul/Sales/src/Repositories/OrderRepository.php`.

- “Where is shipping price calculated?”
  - In `packages/Webkul/Shipping/src/Shipping.php`, which instantiates configured carriers like `packages/Webkul/NigeriaDelivery/src/Carriers/NigeriaDelivery.php`.

- “Where does delivery assignment happen?”
  - In the `checkout.order.save.after` event subscriber at `packages/Webkul/NigeriaDelivery/src/Listeners/OrderEventSubscriber.php`, which calls `packages/Webkul/NigeriaDelivery/src/Services/DeliveryService.php`.

- “Why does product data feel magical?”
  - Because `packages/Webkul/Product/src/Models/Product.php` overrides attribute access and resolves many fields from attribute-value records.

- “Why can’t I find all side effects from one controller?”
  - Because Bagisto relies heavily on string events, listeners, queued jobs, and view render events.
