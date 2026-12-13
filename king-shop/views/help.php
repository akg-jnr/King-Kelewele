<?php //Actual webpage content was done by me and AI assisted me in structuring the HTML for the page. so about 25% of the code was AI assisted.
$policy=$s->one('SELECT notice,days FROM privacy_policy WHERE id=1');
?>
<div class="shop-help">
<small>KING KELEWELE</small>
<h2>Shop help and policies</h2>
<p>Need help with an order? Call <a href="tel:+233248031185">024 803 1185</a> or <a href="tel:+233592730054">059 273 0054</a>. For written enquiries, email <a href="mailto:orders@kingkelewele.store">orders@kingkelewele.store</a>.</p>
<div class="help-index">
<a href="#faq">FAQs</a><a href="#delivery">Pickup and delivery</a><a href="#allergens">Allergens</a>
<a href="#privacy">Privacy</a><a href="#terms">Terms</a><a href="#refunds">Cancellations and refunds</a>
</div>
<section id="faq">
<h3>Frequently asked questions</h3>
<details><summary>When can I order?</summary>
<?php if (checkoutPreviewAvailable()): ?>
<p>While Paystack activation is pending, call the shop to order. You can <a href="?p=menu">build a bag</a> and preview checkout at any time. A sample receipt records no payment and sends no ticket to the kitchen.</p>
<?php elseif (checkoutPaused()): ?>
<p>Online ordering is paused. Call the shop to ask about pickup and delivery.</p>
<?php elseif (mode()==='test'): ?>
<p>Use Paystack test details during opening hours. Verified test payments appear in the test kitchen. No money or food changes hands. Register a new customer account for this test shop.</p>
<?php elseif (mode()!=='live'): ?>
<p>This demonstration simulates checkout. No payment or delivery takes place.</p>
<?php else: ?>
<p>Online checkout is available during kitchen hours for items in stock.</p>
<?php endif ?>
<p>See <a href="?p=visit">Find us</a> for today’s hours and directions.</p></details>
<details><summary>How do I get a receipt?</summary>
<p>Verify your email in <a href="?p=account">Settings</a>. After a confirmed food payment, allow a few minutes for the shop receipt. Check your spam folder and compare the order number with the one under Orders.</p>
<?php if (checkoutPreviewAvailable()): ?><p>To try email delivery, sign in as a customer, add a meal to your bag, select Preview checkout and choose Email my sample receipt.</p><?php endif ?></details>
<details><summary>My payment is pending. Should I pay again?</summary>
<p>Check Orders first. If available, select Check or resume payment. If you were debited and the status stays pending, call us with the order number before trying again. Keep your PIN and one-time codes private.</p></details>
<details><summary>Can I switch from pickup to delivery?</summary>
<p>Open Orders and look for Request delivery by phone. If you don’t see the option, call us to check whether we can change the arrangement.</p></details>
</section>
<section id="delivery">
<h3>Pickup and delivery</h3>
<p><strong>Pickup.</strong> Choose your branch before checkout and wait for the Ready status. Bring your order number to the <a href="?p=visit">pickup point</a>. There is no delivery fee for pickup.</p>
<p><strong>Delivery.</strong> Choose the delivery call option and give us a number we can reach. We call to confirm your location, agree on the fee and discuss timing before dispatch.</p>
<p>The online total covers food only. The delivery fee is <strong>GH₵5 or GH₵10</strong> depending on distance. Pay the agreed fee separately when you receive your food. To confirm the full cost before buying, call the shop first.</p>
</section>
<section id="allergens">
<h3>Allergen information</h3>
<p>Groundnuts are peanuts. We offer them with food and handle them in our kitchen. Choosing “No groundnuts” removes the topping, but we cannot guarantee that your food will be free of peanut traces.</p>
<p>If you have a food allergy, <a href="tel:+233248031185">call before ordering</a> to ask about ingredients and preparation. Menu filters group products by type. They do not check for allergens.</p>
</section>
<section id="privacy">
<h3>Privacy policy</h3>
<p>King Kelewele uses your name, email and phone number to manage your account, send security messages and receipts, and contact you about orders. Date of birth is optional. We also store your order history and any saved checkout preferences.</p>
<p>We use a session cookie for sign-in and your bag. We log limited information about sign-in attempts to protect accounts. Kitchen staff can see details needed to fulfil orders, including the agreed delivery location. Approved reviews are public, so leave personal information out of your review.</p>
<p>For online payments we send Paystack the order reference, amount, currency and customer email. Paystack handles payment credentials. Our shop stores the payment reference and status. Email and SMS providers process the contact details needed to deliver requested messages.</p>
<?php if ($policy): ?>
<p><?=e($policy['notice'])?></p>
<p>The shop clears completed order contact details after <?=e($policy['days'])?> days. This does not erase your account or order history.</p>
<?php else: ?>
<p>Account and order details are stored separately. Changing your saved phone number does not update earlier orders. Contact us about how long a record is kept.</p>
<?php endif ?>
<p>Use <a href="?p=account">Settings</a> to update your information. For a copy, correction or deletion request, email <a href="mailto:orders@kingkelewele.store">orders@kingkelewele.store</a>. Please leave passwords and payment codes out of your message.</p>
</section>
<section id="terms">
<h3>Terms and conditions</h3>
<p>King Kelewele serves Berekuso, Ghana. Check <a href="?p=visit">Find us</a> for branch addresses and opening hours. Menu prices are in Ghana cedis. Availability and offers can change. The highest applicable discount is shown in your bag.</p>
<p>Review your items, quantities, branch, contact number and <a href="#delivery">delivery costs</a> before paying. Edit your bag or leave checkout if you don’t want to proceed. Call us before paying if you need a particular collection or delivery time.</p>
<p>Live online payments use Paystack for cards or Mobile Money. The kitchen receives the order after payment confirmation. Check Orders for progress and keep your receipt for your records. A preview or simulated order does not authorise food preparation or delivery.</p>
</section>
<section id="refunds">
<h3>Cancellations and refunds</h3>
<p>To cancel, report a missing or incorrect item, or ask about a refund, call <a href="tel:+233248031185">024 803 1185</a> or <a href="tel:+233592730054">059 273 0054</a> promptly. Have your order number ready and tell us what happened.</p>
<p>Staff review each request individually, taking into account the issue and how far preparation or delivery has progressed. Ask the shop to confirm the outcome. You can check a recorded refund status under Orders. This policy does not limit your rights under applicable law.</p>
</section>
<a class="btn" href="?p=menu">Back to the menu</a>
</div>
