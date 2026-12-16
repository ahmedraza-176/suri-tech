# Suri's Tech Website
## Client Feature and Operations Guide

### 1. Overview

Suri's Tech is an online store for laptops, computers, components, and accessories. Customers can browse products, manage a shopping cart, place orders, save PC configurations, request a review of a used device, and contact the store for product or repair support.

The site uses Pakistani Rupees (PKR) for product and PC-build prices. Store content such as products, categories, brands, stock, and homepage banners is managed through the administration area.

### 2. Customer-Facing Features

#### Homepage and navigation

- Homepage banner slides, category carousel, featured products, latest products, and brand listings.
- Responsive navigation for desktop and mobile, including category dropdowns and a mobile menu.
- Storefront typography uses Manrope.
- Category and brand navigation is data-driven. Active categories and brands are managed in the admin area. SSD menu links are based on product attributes, so relevant values appear after those attributes are entered for products.
- The homepage includes quick access to the PC builder, device-selling requests, repair support, and contact options.

#### Product discovery

- Search the catalog by keyword.
- Browse products by category and brand.
- Filter by condition: new, used, or refurbished.
- Sort by recommended order, price (low to high or high to low), popularity, name (A–Z or Z–A), highest rated, recently added, or oldest.
- Product cards show key pricing and availability information when that data has been entered.

#### Product details

Product pages can show images, description, price and sale price, stock availability, condition, warranty, specifications, related products, customer reviews, and product questions and answers.

Product information is organized in **Details**, **Reviews**, and **Questions** tabs. Each product displays only its own specifications, with related products below the specifications in the Details tab. Manufacturer reference URLs saved as HTTPS specifications are clickable.

Customers can:

- Add an available product to their cart.
- Use **Checkout** to continue directly to checkout with the selected quantity. If the product is already in the cart, its existing quantity is reused rather than added again. Customers are asked to sign in first if needed.
- Save products to a wishlist when signed in.
- Ask the store about a product through WhatsApp.
- Submit a product question.
- Submit a star-rated review when signed in. Reviews are subject to admin approval before publication.

#### Cart, checkout, and orders

- The cart supports quantity changes and item removal.
- Checkout collects the customer's name, email, phone number, and delivery address, and displays the selected items and order total.
- The checkout validates product availability and stock before an order is processed.
- Delivery coverage is all Pakistan. Admins must configure a separate fee for each city they serve, including Karachi, Lahore, Islamabad, or any other city. Checkout blocks orders from cities without a configured rate, unless free shipping applies. When free shipping is enabled and the order reaches the configured minimum, the shipping fee is Rs. 0; when disabled, the city's configured fee is charged.
- The customer-facing checkout presents **Cash on Delivery** and **Bank Transfer**. Bank transfer can be enabled only for a configured, verified account under **Admin > Payment Settings**. Test accounts are marked **TEST ONLY — NOT FOR REAL PAYMENTS**, displayed for demonstration, and cannot be selected to place an order. Instructions and the order total are repeated on the confirmation screen for enabled transfers.
- Checkout requires customers to acknowledge the unboxing-video requirement and accept the store policies. Bank-transfer customers must also confirm that the payment account is registered under the full name on their order. The acknowledgements are stored with the order and visible to administrators in the order details.
- Bank transfer does not accept TapTap Send or third-party remittance payments. Customers should reconfirm availability and pricing for any item marked “On Order Only” before sending payment.
- Signed-in customers can view their order history, order status, and payment status in their account.
- Customers need an account to use checkout and account-based features such as the wishlist and order history.

#### Customer account

- Create an account with a name, email address, password, and optional phone number.
- Sign in with an email address and password, followed by an email one-time passcode (OTP).
- Update account information and change the account password.
- Request a password reset by email.
- Review order history, cart, wishlist, saved PC builds, and submitted device requests.
- Google sign-in is available only when the site's Google OAuth credentials are configured.

#### PC Builder

Customers can create a custom configuration by selecting from these component groups:

- Processor
- Motherboard
- RAM
- Storage
- Graphics card
- Power supply
- PC case
- CPU cooler
- Monitor

The builder calculates an estimated total using current product prices and applicable sale prices. Customers can clear selections, name a build, download a PDF, print it, or share it on WhatsApp. Saving a build requires a customer account.

**Compatibility limitation:** the builder totals prices but does not automatically verify hardware compatibility, such as CPU/motherboard socket, RAM type, or power requirements. Customers should confirm compatibility before purchase.

#### Sell a used device

Signed-in customers can submit a laptop, desktop PC, or other device for review. The form collects brand, model, selected specifications, condition, expected price, contact phone, and a description. Customers can attach up to 10 JPG, PNG, or WEBP photos, with a 5 MB limit per photo.

Customers can review the status of their submissions. Admin staff can review the device details and photos, record notes, set an offer price, and update the request status. A submitted request is a review request; it is not an automatic sale or guaranteed offer.

#### Repair and support

The homepage offers repair support through WhatsApp or the contact form. Customers can describe the device and issue and ask for guidance. Listed service areas include laptop and desktop repair, screen replacement, RAM/SSD upgrades, cleaning and overheating, and Windows/software issues.

The site describes a process of contacting the store, checking the device, explaining repair options, proceeding with the customer's approval, and arranging pickup. Repair inquiries are handled through the support contact channels rather than the online product-order workflow.

#### Contact and store information

- The About page provides store information.
- The Contact page accepts customer messages and contact details.
- The Returns & Warranty page explains return and exchange eligibility, warranty conditions, order cancellation, and Cash on Delivery terms.
- Contact phone numbers support a country calling-code selector, defaulting to Pakistan (+92), and are stored in international format.
- Store contact and social links are available through the site footer.

### 3. Administration Features

The password-protected admin area provides tools for routine store operations. Access should be limited to authorized staff.

#### Dashboard and activity

- View summary counts for products, customers, orders, sales, pending orders, out-of-stock products, pending reviews, and unread messages.
- Review recent orders and recently registered customers.
- Review visitor activity and user activity.
- Review customer registration, login, and logout notifications, and mark them as read.

#### Catalog and homepage content

- Create and update products, including product name, SKU, category, brand, condition, warranty, descriptions, prices, sale prices, stock, status, featured flag, product attributes, and images.
- Paste multiple product specifications at once in **Name: Value** format or as tab-separated two-column rows. On edit, the paste field is prefilled with saved specifications so staff can update them in place. Changed pasted content replaces the saved set; if the text is unchanged, the individual-row editor remains available.
- Create and update categories and brands, including their active status and images/logos where available.
- Manage homepage hero slides, including headings, descriptions, images, button text/links, ordering, and active status.
- Keep category, brand, and product attribute data current so the storefront menus and filters can display relevant options.

#### Orders and customers

- Search and review orders, including customer and order details.
- Update order and payment statuses.
- View customer records and manage customer account status.
- Manage all-Pakistan delivery settings: per-city fees, free-shipping enable/disable, and the minimum order threshold. Checkout recalculates the fee using the saved settings and requires a configured city rate when shipping is chargeable.

#### Customer engagement

- Review and approve or hide product reviews.
- Review product questions and add answers, with visibility controls.
- Review contact messages and update their status.
- Manage WhatsApp contact settings used by storefront contact and inquiry links.

#### Sales tools and saved builds

- Create and manage discount coupon records, including discount type/value, minimum order, usage limits, active status, and date range.
- Review saved PC builds and their selected products.
- Review customer device requests, view submitted photos, record notes/offers, and update request status.
- Manage admin accounts and update admin profile/password settings, subject to the available role permissions.

### 4. Typical Workflows

#### Customer purchase

1. Browse or search the catalog, then use category, brand, condition, or sorting controls.
2. Open a product page to review its specifications, price, condition, warranty (if listed), and stock status.
3. Add the product to the cart or use **Checkout** to continue directly to checkout with the selected quantity.
4. Sign in or create an account, complete delivery details, and select an available payment method.
5. Review the order status later from the customer account.

#### Add or update a product

1. Create or confirm the category and brand.
2. Add the product with accurate price, stock, condition, warranty, images, and specifications.
3. Mark it available and optionally featured.
4. Confirm it appears in the catalog and relevant category/brand/attribute navigation.

#### Handle a device request

1. Open Device Requests in the admin area.
2. Review the customer's specifications, description, and photos.
3. Record an offer and internal notes if appropriate.
4. Update the status so the request can be followed up.

### 5. Configuration and Launch Notes

These items should be confirmed before accepting live orders:

1. **Bank transfer details:** on existing installations, apply `config/migrations/20261204_add_bank_transfer_test_mode.sql` after `config/migrations/20261204_add_checkout_payment_settings.sql`. A clearly labeled sample account is provided for testing and cannot receive orders. Replace it with verified business account details, uncheck **Test account**, and explicitly enable bank transfers under Admin > Payment Settings before accepting real payments.
2. **Delivery charges:** add a fee for every city you serve, then review the free-shipping toggle and minimum threshold in Admin > Shipping Settings before launch.
3. **Coupons:** coupon rules can be managed and validated by the order-processing code, but the current customer checkout form does not show a coupon-code entry field. Do not advertise customer coupon redemption until the entry flow is available and tested.
4. **Other payment methods:** the standard checkout screen currently offers Cash on Delivery and Bank Transfer. Do not advertise card or other online payment methods unless they are enabled and tested in the live checkout.
5. **Checkout acknowledgements and policies:** review the wording and current store policies before launch. The checkout requires the acknowledgements described above and stores them with new orders.
6. **Email delivery:** customer login OTP and password-reset flows depend on correctly configured email delivery. Test these flows with the production email settings.
7. **Product and menu data:** dynamic storefront options depend on active, correctly linked catalog records. For example, an SSD type needs to be entered as a product attribute before it can appear as an attribute-based menu option.
8. **PC compatibility:** the PC Builder is a price/configuration aid, not a compatibility checker. Make this clear to customers and verify parts manually.

### 6. Scope Notes

This guide describes features visible in the current application source. Availability of email, Google sign-in, WhatsApp links, and payment options depends on deployment configuration. Store inventory, prices, policies, and payment instructions should be reviewed and maintained by the business before launch.
    