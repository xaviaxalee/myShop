# ShopMobile

A multi-vendor shop in PHP and MySQL with Paystack payments, a vendor area, an admin panel and an installable web app (PWA).

## Setup

1. Put the folder under your web root, for example `htdocs/ecommerce-app`. Links are relative (`pages/profile.php`), so any folder name works. If you rename it, update the URLs in `.env`.
2. Create a database and import `database.sql` (new databases only).
3. Edit `.env`: database login, `APP_URL`, Paystack keys and callback URL. On a live site use `APP_ENV=production` and `APP_DEBUG=false`.
4. Open `admin/setup-admin.php` and create the admin account. It closes once one exists.
5. Make `assets/uploads/` writable.

Requires PHP 8.0+ with `pdo_mysql`, `curl`, `mbstring` and `gd`, plus MySQL or MariaDB. `.htaccess` rules apply to Apache; on Nginx, block `.env`, `.sql` and `.log` files yourself.

## Installable app and offline view

- Installing needs HTTPS (`localhost` is fine for testing).
- Android and desktop Chrome or Edge show an **Install app** banner. On iPhone, use Share, then Add to Home Screen.
- Offline, visitors see the saved catalogue (latest 10 products) with search.
- Account, cart, order, vendor and admin pages are never cached, so private data is not kept by the service worker.
- After changing `offline.html` or the icons, bump `VERSION` in `sw.js`.

Files: `manifest.webmanifest`, `sw.js`, `offline.html`, `assets/js/pwa.js`, `assets/icons/`.

## Before launch

- [ ] Test a payment end to end with Paystack test keys
- [ ] Test install and offline mode on a real Android phone and iPhone
- [ ] Replace the sample products, prices and placeholder icon
- [ ] Set up database and upload backups

## Next version

### Must have (money and trust)
- **Paystack webhook** with signature check, so paid orders are confirmed even if the buyer closes the browser. It should also handle stock running out between checkout and payment.
- **Retry payment** for pending orders, and expire abandoned ones.
- **Password reset.**
- **SMTP email** (for example PHPMailer) for verification and order updates.
- **Login rate limiting.**
- **CSRF tokens** on every form. The current protection checks the request's origin.
- **Vendor payout screen** in Admin to approve or reject withdrawals and mark earnings paid.
- Credit vendor earnings when an admin marks an order paid by hand.

### Customer experience
- Delivery fees by state and city, with order tracking
- Reviews and ratings from verified buyers
- Wishlist, recently viewed and product variants (size, colour)
- Several images per product
- Discount codes and timed flash sales
- WhatsApp order updates and support button
- Bank transfer, USSD and pay on delivery options

### App
- Push notifications for order status and offers
- Offline cart that syncs when the connection returns
- Larger offline catalogue with categories
- An "update available" prompt

### Vendors and admin
- Sales charts, low-stock alerts and CSV product import
- Staff roles and an activity log

### Code health
- Build Tailwind into one CSS file instead of loading it from the CDN
- Make the base path configurable
- Automated tests and database migrations
- Compress uploaded images and create thumbnails
- Finish or remove the PayPal code and the duplicate `payment/payment-gateway.php`
- Privacy policy and account deletion that keeps required financial records
