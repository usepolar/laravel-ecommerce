# Changelog

All notable changes to `laravel-ecommerce` will be documented in this file.

## 0.2.5

### Fixed

- Pressing fast the buttons for the quantity in the cart zoomed the page on a phone.

## 0.2.4

### Added

- The payments in Stripe have the id and the code of the order and the email of the customer as metadata (`order_id`, `code` and `email`), to find them there and in its reports.

### Changed

- The country is the first field of the shipping address.
- The second line of the address asks for the apartment: "Apartment, suite, etc. (optional)".

## 0.2.3

### Fixed

- Firefox left a black outline around the buttons of Apple Pay and Google Pay after closing the window of Apple Pay.

## 0.2.2

### Changed

- The checkout always shows Apple Pay and Google Pay in the browsers that support them, also to customers without a card saved there. Apple Pay on a computer, outside Safari, is paid with an iPhone.
- The space for their buttons is there from the start, so the form no longer moves when they appear.

## 0.2.1

To update an app, see the [upgrade guide](UPGRADE.md): your privacy policy has to mention the new cookie.

### Changed

- The cart is kept for 30 days since the last visit, in its own encrypted cookie, and no longer depends on the session. Change the days with `cart_lifetime` in the config.
- What the customer writes in the checkout stays in their browser until they pay, and is forgotten when they close the tab.

### Fixed

- The checkout no longer shows the email and the address of a payment that was started before, which somebody else could see on a shared computer.
- The checkout showed the first country as chosen, but asked for it when paying.

## 0.2.0

Almost everything has changed. To update an app, follow the [upgrade guide](UPGRADE.md).

### Added

- The checkout is a single page, with express checkout: Apple Pay and Google Pay.
- Two pages with Flux to manage the orders, for those who pass the `manage-shop` gate.
- The email of a new order has a button to mark it as shipped, without logging in.
- The orders can be filtered by status, date and amount.
- Components for the home page of the admin: sales, orders to ship, best sellers, low stock and, with Flux Pro, a chart.
- The currency and the countries you ship to are in the config.
- The orders keep the name of each product as it was sold.
- The emails to the customers say where to write if they have questions, and the replies to the email of a new order go to the customer.
- The cart and the checkout work with the keyboard and with screen readers.
- A skill for Laravel Boost.

### Changed

- It needs PHP 8.3, Laravel 12 or 13, Livewire 4 and Tailwind CSS 4.
- The cart has its own class, `Cart`, and the status of an order is an enum, `OrderStatus`.
- A cart has up to 999 units of each product.
- The webhook needs its signing secret, except in local.
- The names of the components and of the routes start with `ecommerce`.

### Removed

- The Nova resources.

### Fixed

- The subtotal of the checkout was always 0.
- The price and the stock were not checked again before paying, and the products hidden while in a cart were still charged.
- Asking for more units than the stock, or lowering a quantity to 0, showed an error page.
- Two changes at once in a cart could leave a wrong total.
- The unlimited stock went down with each order, and selling too many units made the stock unlimited.
- A repeated Stripe event sent a shipped order back to paid.
- An error in the stock or in an email could leave a paid order without them.
- The card and the error of each payment were not saved.
- A customer could write links in the emails, in their name or address.

## 0.1.3

- The package is `polar/laravel-ecommerce`, not `usepolar/laravel-ecommerce`. Its code and namespace do not change.

## 0.1.2

- The package is `usepolar/laravel-ecommerce`, not `wearefar/laravel-ecommerce`. Its code and namespace do not change.

## 0.1.1

- The page of the shop is in the config, `shop_route`.
- Fixed: the webhook did not read its secret from the config of the package.
- Fixed: the payments were not published with the migrations, and their status was not shown well in Nova.

## 0.1.0

- Initial release.
