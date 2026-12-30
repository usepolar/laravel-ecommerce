# Laravel Ecommerce

A small shop for Laravel apps, with Livewire, Flux and Stripe. The README explains how it is used.

## Commands

```bash
vendor/bin/pest tests/Unit                    # No database, no Stripe
vendor/bin/pest tests/Feature/CartTest.php    # Only what you change
composer test                                 # Everything, before a commit
vendor/bin/pint                               # After changing PHP
```

The feature tests use the real Stripe in test mode, with the `STRIPE_SECRET` of `phpunit.xml`. They are skipped without it. Never use a live key, and don't write a fake Stripe.

## Where things are

- `src/Cart.php`: the order until it is paid. The only place that changes its products and totals.
- `src/Models/Order.php`: the order, and what happens when it is paid or shipped.
- `src/Http/Controllers/StripeWebhookController.php`: the only one that marks an order as paid.
- `resources/views/components/checkout/stripe.blade.php`: the JavaScript of the payment. It finds the Livewire components and the elements by name or id.
- `resources/views/admin/orders`: the pages of the orders, single-file components with Flux.
- `resources/views/admin/dashboard`: components for the home page of the admin. Only `sales-chart` may use Flux Pro.
- `resources/boost`: the skill for the apps that install the package. Update it when the public API changes.

## Rules

- Follow the conventions of Laravel, and look at how Cashier does it when in doubt.
- Amounts are integers in cents. Show them with `format_price()`.
- The defaults of the config are neutral: nothing of a specific shop.
- `env()` only in the config, and only for secrets and what changes between environments.
- The package has no CSS. Use only the classes that Tailwind has by default.
- Every text goes through `__()`, in English, with its translation in `resources/lang/ca.json` and `es.json`, in alphabetical order.
- What a customer writes goes in the emails as HTML, never as Markdown.
- Comments are short, up to 80 characters wide, and say what the code can't.
- What breaks an app that updates goes in UPGRADE.md, with how to fix it.
- Commit messages have one line, in English.
