<?php
//AI use: AI did about 10% of this work by suggesting code with better time complexity and then debugging errors in syntax and semantics.
function receiptText(array $order): string {
    $quote = json_decode($order['items'],true,512,JSON_THROW_ON_ERROR);
    $amount = static fn($pesewas) => 'GHS '.number_format($pesewas/100,2);
    $lines = [
        'King Kelewele | Food payment receipt #'.$order['id'],
        $order['branch'],
        'Paid '.$order['paid'].' GMT',
        'Reference '.$order['ref'],
        ''
    ];
    foreach ($quote['items'] as $item) {
        $lines[] = $item['qty'].' x '.$item['name'].' at '.$amount($item['price']).' each = '.$amount($item['qty']*$item['price']);
    }
    $lines[] = '';
    $lines[] = 'Subtotal '.$amount($quote['sum']);
    if ($quote['pct']) {
        $lines[] = 'Discount ('.$quote['pct'].'%) -'.$amount($quote['sum']-$order['total']);
    }
    $lines[] = 'Food payment received '.$amount($order['total']);
    $lines[] = '';
    $lines[] = 'If you request delivery, we will call to agree the location and fee. Pay the delivery fee separately when you receive your food.';
    return implode("\n",$lines);
}

// The operations worker holds the shop lock while processing this queue.
function processReceipts(Store $s, callable $send): void {
    $orders = $s->all('SELECT o.*,u.email FROM receipt_queue q
        JOIN orders o ON o.id=q.order_id
        JOIN users u ON u.id=o.user
        JOIN verified_users v ON v.user_id=u.id
        WHERE q.retry_after<=? AND o.paid IS NOT NULL
        ORDER BY q.retry_after,q.order_id LIMIT 100',time());
    foreach ($orders as $order) {
        $id = $order['id'];
        $s->run('UPDATE receipt_queue SET retry_after=? WHERE order_id=?',time()+300,$id);
        try {
            if ($send($order['email'],'King Kelewele receipt #'.$id,receiptText($order))) {
                $s->run('DELETE FROM receipt_queue WHERE order_id=?',$id);
            }
        } catch (Throwable $e) {
            error_log('Receipt processing failed for order #'.$id);
        }
    }
}
