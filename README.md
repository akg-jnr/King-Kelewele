# King Kelewele

I built this website for King Kelewele, a food shop in Berekuso, Ghana. Customers can order food for pickup or delivery, kitchen staff can track orders, and the owner can check sales and manage staff.

## Place a test order

[kingkelewele.store](https://kingkelewele.store) uses **Paystack test mode** while the business waits for approval. You can get a real email receipt, but you won’t be charged and the shop won’t prepare or deliver food.

1. Sign in or register and verify your email. To try sign-in codes, turn on **Settings → Two-factor authentication** and sign in again.
2. Between 6 pm and 1 am Ghana time, add a meal to your bag and choose pickup or delivery.
3. Choose **Test Paystack checkout** and use [Paystack’s test details](https://paystack.com/docs/payments/test-payments/).
4. Open **Orders**. Check that the payment reference matches the one on your receipt.

## Run it on your computer

You’ll need PHP 8.2+ with PDO SQLite and SQLite 3.35+. Email and SMS are off locally.

- The **private submission** includes `king-shop/hosting.php` for Paystack test payments. You’ll need PHP cURL and internet access.
- The **GitHub copy** simulates payments by default. Choose **Demo checkout → Simulate successful payment**.

Run these commands one at a time from the project folder. The owner is the admin. Choose separate passwords of 12–72 characters for the owner and staff accounts. The terminal shows each password as you type.

```sh
cd king-shop
test -f hosting.php || cp hosting.example.php hosting.php
php setup.php owner owner@example.com
php setup.php staff staff@example.com
php -S 127.0.0.1:8081 -t ../public_html
```

Open [the local shop](http://127.0.0.1:8081/). Next time, just run the last command from `king-shop/`.

## Check the order as staff and owner

For a local order, register with a different email and a Ghanaian mobile number. Once you’ve placed an order, keep the customer page open and sign in as staff in an Incognito window.

- **Kitchen staff** — Select **Kitchen → Refresh status**. Once payment is confirmed, mark the order **Preparing**, then **Ready**. For pickup, mark it **Collected**.
- **Owner** — Sign out of the staff account and sign in as the owner. Check the sale on the dashboard. To test locally outside opening hours, change the hours under **Fulfilment settings**.

For delivery, staff normally call to confirm a landmark and agree on a GH₵5 or GH₵10 fee. They record it after delivery. During a test, don’t call anyone or collect money.

## Database files

[setup.php](king-shop/setup.php) creates the database from [schema.sql](king-shop/schema.sql) and the [migrations](king-shop/migrations/). You don’t need to import [database.sql](database.sql). It’s a copy for review with the tables, starter menu and opening hours. It contains no accounts or orders.

Local orders stay on your computer. Each copy of the shop saves its database in `king-shop/data/`.

| Setup | Database |
| --- | --- |
| Hosted test orders and existing accounts | `king2-demo.sqlite` on the server |
| Local Paystack tests | `king2-test.sqlite` |
| Local simulated payments | `king2-demo.sqlite` on your computer |
| Future real sales | `king2-live.sqlite` |

## Settings

Keep `king-shop/hosting.php` and `king-shop/data/` out of Git, public downloads and `public_html/`. Anyone with the test key can access test transactions.

- **Enable Paystack in the GitHub copy** — Before setup, copy `king-shop/hosting.example.php` to `king-shop/hosting.php`. Set `KK_MODE=test` and `KK_URL=http://127.0.0.1:8081`. Enter your test secret under `PAYSTACK_SECRET`.
- **Hosted payments** — The site uses `KK_MODE=test` and `KK_TEST_USE_PREVIEW_DB=1`. The Paystack test webhook is `https://kingkelewele.store/index.php?p=hook`. Wait for Paystack to activate the business before accepting real payments. Pause checkout before switching keys or databases.
- **Email** — Configure PHP mail and set `KK_MAIL_ENABLED=1`. Run `php tools/operations.php work` from `king-shop/` to send queued emails and check pending payments.
