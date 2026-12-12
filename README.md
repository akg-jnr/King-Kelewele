# King Kelewele

[Open the hosted shop](https://kingkelewele.store)

King Kelewele is a PHP and SQLite ordering system for a food shop in Berekuso, Ghana. Customers can choose meals, customize a combo, request a delivery call and follow their order from payment to collection or delivery. Online ordering is paused on the hosted shop while Paystack reviews the business. For coursework, use the local demonstration below with sample details. Once online ordering opens, Paystack checkout on the live shop takes real payments.

## Source layout

Keep these two directories together.

- `public_html/` is the web root. It contains the front controller, styles, scripts, photos and Apache configuration.
- `king-shop/` holds the PHP application, views, database schema, migrations, configuration template, setup command and background worker. Keep this directory outside the public web root.

The database is created during installation. The submission excludes account records, orders, private server settings, credentials, logs, backups, development tools and automated tests.

## Run a local demonstration

1. Install PHP CLI 8.2 or later with PDO SQLite, SQLite 3.35 or later, sessions, JSON and cURL. For owner photo uploads, enable Fileinfo and GD with WebP. Check PHP with `php -v` and its extensions with `php -m`.
2. Open the project in a writable directory. Inside `king-shop`, duplicate `hosting.example.php` and name the copy `hosting.php`. Keep the supplied URL and demo mode. The hosted bootstrap validates this URL. Leave mail and SMS disabled for local evaluation.
3. Open a terminal in the project folder containing both directories. Run the following commands one at a time.

```sh
cd king-shop
php setup.php
php tools/operations.php health
php setup.php owner owner@example.com
php setup.php staff kitchen@example.com
php -S 127.0.0.1:8000 -t ../public_html
```

Choose separate passwords of 12 to 72 plain characters when prompted. The setup prompt shows each password on screen. Run the two account creation commands only once per fresh database. These are example addresses for your own installation. The hosted website uses separate credentials.

4. Open [the local shop](http://127.0.0.1:8000/) in Chrome. Use this loopback address because the hosted application marks session cookies as secure. The PHP development server ignores Apache redirects. Stop it with Ctrl+C.
5. Register a customer using a different email and a Ghana mobile number. Use separate browser profiles for the customer, kitchen and owner if you want to demonstrate all three roles at once. Local accounts work without mail. Verification links, emailed invitations, forgotten-password links, receipts and sign-in codes require configured delivery services.

## Demonstrate an order

1. Check the current hours under **Find us**. A fresh installation accepts orders from 6 pm to 1 am Ghana time. To demonstrate checkout outside these hours, sign in as the owner and adjust the local branch's hours under **Fulfilment settings**.
2. Add a meal to the bag and select pickup or a call to arrange delivery. Choose **Demo checkout**, then **Simulate successful payment** under Orders.
3. Sign in as kitchen staff. Open the queue, confirm order details and update preparation status. For delivery, call the customer to agree on the location and a fee of GH₵5 or GH₵10. Record the agreement before dispatch. Confirm receipt of the food before recording the separate fee collection.
4. Return to the customer account to review a completed order. The owner can moderate reviews, manage prices and offers, and download sales reports.

## Account settings

Customers can update personal details, checkout preferences and passwords. Changing the sign-in email requires the current password and confirmation at the new address. A verified customer can enable an extra sign-in code after password verification. Adding SMS requires confirmation of the mobile number. Updating a delivery contact does not redirect sign-in messages.

Owners can invite kitchen staff, request password resets and revoke or restore access under **Staff management**. Public registration always creates a customer.

## Hosting and Paystack

The hosted checkout uses Ghana cedis. The server sends the food total in pesewas to Paystack for card or Mobile Money payment. The kitchen calls to confirm the delivery location and quote the separate fee. Customers pay that fee on receipt.

### Preparing the live shop

- Keep `king-shop/hosting.php` and `king-shop/data/` private and outside the web root. Never commit a real key. The supplied example starts in demo mode.
- Create `king-shop/data/checkout.paused` to stop new checkouts, retries and simulated payments. Customers can still browse and sign in. Use the same pause during any future payment maintenance.
- For the first launch from demo mode, run `php tools/prepare-live.php` inside `king-shop`. On shared hosting with the scheduled worker, you can instead create the empty file `data/prepare-live.request`. Check `data/prepare-live.json` for a successful result. Both methods refuse to replace an existing live database.
- This creates `data/king2-live.sqlite` with the current owner and staff accounts, their access and sign-in settings, menu, branch availability and hours. Customers must register again. Demo orders, payments, offers, reviews and account links stay in the preview. Changes made in the preview after preparation do not sync automatically.
- Keep the scheduled job running `sh "$HOME/king-shop/worker.sh"` for receipts, notifications and reconciliation. Email receipts require a verified customer email and working mail delivery.

### Enabling payments after Paystack allows activation of the business

1. In the [Paystack dashboard](https://dashboard.paystack.com/), select **Live Mode**. Set the live webhook URL to `https://kingkelewele.store/index.php?p=hook`. The app sends `https://kingkelewele.store/index.php?p=orders` as the callback.
2. Leave checkout paused. Back up the private settings. In `king-shop/hosting.php` set `PAYSTACK_SECRET` to the live server key beginning with `sk_live_` and `KK_MODE` to `live` in the same save. If using a separate webhook signing secret, set `PAYSTACK_WEBHOOK_SECRET` to the corresponding live `whsec_` value. Leave that field empty only for the legacy signature that uses the API secret. The shop needs no public key in the browser.
3. Run `php tools/operations.php health` or check the scheduled worker log. Sign in as owner again and check staff access, prices, branch availability and hours in the live database. Reapply any changes made since preparation, especially revoked staff access. Check the live webhook configuration before accepting orders.
4. Rename `data/checkout.paused` to `data/checkout.paused.off` when ready to accept real payments. Confirm an authorised purchase in Paystack, the kitchen queue and the verified customer's inbox. To stop accepting orders again, restore the pause file. Leave the live database and worker in place for existing transactions.

The shop verifies the transaction with Paystack and matches the order reference, amount, currency, payment mode and successful status before recording a payment. Returning to the shop alone cannot mark an order paid.

See [Paystack webhooks](https://paystack.com/docs/payments/webhooks/) and [transaction verification](https://paystack.com/docs/payments/verify-payments/).
