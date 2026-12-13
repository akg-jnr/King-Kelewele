<?php
//AI use: AI did about 10% of this work by suggesting code with better time complexity and then debugging errors in syntax and semantics.
function receiptItemLines(array $quote, int $total): array {
    $amount = static fn($pesewas) => 'GHS '.number_format($pesewas/100,2);
    $lines = [];
    foreach ($quote['items'] as $item) {
        $lines[] = $item['qty'].' x '.$item['name'].' at '.$amount($item['price']).' each = '.$amount($item['qty']*$item['price']);
    }
    $lines[] = '';
    $lines[] = 'Subtotal '.$amount($quote['sum']);
    if ($quote['pct']) {
        $lines[] = 'Discount ('.$quote['pct'].'%) -'.$amount($quote['sum']-$total);
    }
    return $lines;
}

function sampleReceiptText(array $quote, array $branch, string $method, string $reference): string {
    return implode("\n", [
        'King Kelewele | SAMPLE RECEIPT',
        'Preview reference '.$reference,
        'Checkout preview only. No order was placed and no money was collected.',
        $branch['name'].' · '.$branch['address'],
        $method==='delivery' ? 'Delivery by phone arrangement' : 'Pickup at the shop',
        '',
        ...receiptItemLines($quote,$quote['total']),
        'Food total GHS '.number_format($quote['total']/100,2),
        'Amount charged GHS 0.00',
        '',
        $method==='delivery'
            ? 'For a real order, we call to confirm your location and agree a GHS 5 or GHS 10 fee. You pay it separately when the food arrives. No delivery or call is scheduled.'
            : 'No food will be prepared for this preview.',
        'For live orders, the shop verifies payment with Paystack before issuing a paid receipt.'
    ]);
}

function sendSampleReceipt(Store $s, int $uid, string $method, string $digest): string {
    $recipient=$s->one("SELECT u.email FROM users u JOIN verified_users v ON v.user_id=u.id WHERE u.id=? AND u.role='customer'",$uid);
    if (!$recipient) throw new DomainException('Verify your email in Settings before requesting a sample receipt.');
    $branch=$s->one('SELECT * FROM branches WHERE active=1 AND id=?',$_SESSION['branch']??0);
    $quote=$s->quote();
    if (!$branch || !$quote['items'] || in_array(0,array_column($quote['items'],'active')) ||
        !hash_equals(hash('sha256',json_encode([$quote,$branch,$method])),$digest)) {
        throw new DomainException('Your bag changed. Preview checkout again to check the total.');
    }
    if (getenv('KK_MAIL_ENABLED')!=='1') throw new DomainException('Email delivery is turned off.');
    $bucket='sample-receipt|'.$uid;
    $now=time();
    $s->run('DELETE FROM attempts WHERE ip=? AND stamp<=?',$bucket,$now-60);
    $saved=$s->run('INSERT INTO attempts(ip,stamp) SELECT ?,? WHERE NOT EXISTS (SELECT 1 FROM attempts WHERE ip=?)',$bucket,$now,$bucket);
    if (!$saved->rowCount()) throw new DomainException('Please wait one minute before requesting another sample receipt.');
    $reference='SAMPLE-'.strtoupper(bin2hex(random_bytes(4)));
    if (!sendShopMail($recipient['email'],'King Kelewele | Sample receipt '.$reference.' - no charge',sampleReceiptText($quote,$branch,$method,$reference))) {
        throw new DomainException('Sample receipt could not be sent. Try again in a minute.');
    }
    return $reference;
}

function receiptText(array $order): string {
    $quote = json_decode($order['items'],true,512,JSON_THROW_ON_ERROR);
    $amount = static fn($pesewas) => 'GHS '.number_format($pesewas/100,2);
    $lines = [
        (mode()==='test' ? 'King Kelewele | TEST RECEIPT #' : 'King Kelewele | Food payment receipt #').$order['id'],
        $order['branch'],
        'Paid '.$order['paid'].' GMT',
        'Reference '.$order['ref'],
        ''
    ];
    $lines = array_merge($lines,receiptItemLines($quote,$order['total']));
    if (mode()==='test') {
        $lines[] = 'Paystack test total '.$amount($order['total']);
        $lines[] = 'Amount charged GHS 0.00';
        $lines[] = 'Test payment confirmed. No money changed hands. No food, pickup or delivery is due.';
        return implode("\n",$lines);
    }
    $lines[] = 'Food payment received '.$amount($order['total']);
    $lines[] = '';
    $lines[] = 'If you request delivery, we will call to agree the location and fee. Pay the delivery fee separately when you receive your food.';
    return implode("\n",$lines);
}

// A browser return and the scheduled worker may both see the same payment.
function processReceipts(Store $s, callable $send, ?int $orderId=null): void {
    if (mode()==='demo') return;
    $orders = $s->all('SELECT o.*,u.email FROM receipt_queue q
        JOIN orders o ON o.id=q.order_id
        JOIN users u ON u.id=o.user
        JOIN verified_users v ON v.user_id=u.id
        WHERE q.retry_after<=? AND o.paid IS NOT NULL'.
        ($orderId===null ? '' : ' AND q.order_id=?').
        ' ORDER BY q.retry_after,q.order_id LIMIT 100', ...($orderId===null ? [time()] : [time(),$orderId]));
    foreach ($orders as $order) {
        $id = $order['id'];
        $now=time();
        $claim=$s->run('UPDATE receipt_queue SET retry_after=? WHERE order_id=? AND retry_after<=?',$now+300,$id,$now);
        if (!$claim->rowCount()) continue;
        try {
            $subject=mode()==='test'?'King Kelewele test payment receipt #':'King Kelewele receipt #';
            if ($send($order['email'],$subject.$id,receiptText($order))) {
                $s->run('DELETE FROM receipt_queue WHERE order_id=?',$id);
            }
        } catch (Throwable $e) {
            error_log('Receipt processing failed for order #'.$id);
        }
    }
}
