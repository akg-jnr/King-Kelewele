# King Kelewele

[Open the hosted shop](https://kingkelewele.store)

King Kelewele is a PHP and SQLite ordering system for a food shop in Berekuso, Ghana. Customers can choose meals, customize a combo, request a delivery call and follow their order from payment to collection or delivery. The hosted class demonstration simulates payment. Use sample details when trying it.

## Source layout

Keep these directories together when extracting the ZIP.

- `public_html/` is the web root. It contains the front controller, styles, scripts, photos and Apache configuration.
- `king-shop/` holds the PHP application, views, database schema, migrations, configuration template, setup command and background worker. Keep this directory outside the public web root.

The database is created during installation. The submission excludes account records, orders, private server settings, credentials, logs, backups, development tools and automated tests.

## Run a local demonstration

1. Install PHP CLI 8.2 or later with PDO SQLite, SQLite 3.35 or later, sessions, JSON and cURL. For owner photo uploads, enable Fileinfo and GD with WebP. Check PHP with `php -v` and its extensions with `php -m`.
2. Extract the ZIP into a writable directory. Inside `king-shop`, duplicate `hosting.example.php` and name the copy `hosting.php`. Keep the supplied URL and demo mode. The hosted bootstrap validates this URL. Leave mail and SMS disabled for local evaluation.
3. Open a terminal in the extracted folder containing both directories. Run the following commands one at a time.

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

NB: Verified-files.json just confirms that the code here matches what is on the live server
