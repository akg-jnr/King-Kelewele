<?php
//AI use: AI did about 10% of this work by suggesting code with better time complexity and then debugging errors in syntax and semantics.
if ($action === 'request_delivery') {
    allow('customer', 'owner', 'staff');
    $id = num('id');
    changeOrder($s, $id, function ($order, $delivery, $legacy) use ($s, $id, $uid, $role) {
        if ($role === 'customer' && (int)$order['user'] !== (int)$uid) {
            throw new DomainException('This order is unavailable.');
        }
        if ($delivery || $legacy || !in_array($order['status'], ['Paid','Preparing','Ready'], true)) {
            throw new DomainException('Delivery can only be requested for an active paid pickup.');
        }
        $s->run('INSERT INTO delivery_requests(order_id) VALUES(?)', $id);
    });
    go($role === 'customer' ? 'orders' : 'desk', 'Delivery requested. Staff will call to agree the location and fee.');
}
if ($action === 'switch_pickup') {
    allow('customer', 'owner', 'staff');
    $id = num('id');
    changeOrder($s, $id, function ($order, $delivery) use ($s, $id, $uid, $role) {
        if (($role === 'customer' && (int)$order['user'] !== (int)$uid) || !$delivery ||
            $delivery['dispatched_at'] || !in_array($order['status'], ['Paid','Preparing','Ready'], true)) {
            throw new DomainException('Pickup can only be selected before this delivery leaves the kitchen.');
        }
        $s->run('DELETE FROM delivery_requests WHERE order_id=?', $id);
    });
    go($role === 'customer' ? 'orders' : 'desk', 'Pickup confirmed. No delivery fee is due.');
}
if ($action === 'quote_delivery') {
    allow('staff', 'owner');
    $id = num('id');
    $fee = num('fee');
    $location = field('location', 200);
    if (!in_array($fee, [500, 1000], true) || !isset($_POST['agreed'])) {
        throw new DomainException('Confirm the location and agree GH₵5 or GH₵10 with the customer by phone.');
    }
    changeOrder($s, $id, function ($order, $delivery) use ($s, $id, $uid, $fee, $location) {
        if (!$delivery || $delivery['dispatched_at'] || !in_array($order['status'], ['Paid','Preparing','Ready'], true)) {
            throw new DomainException('The quote can only change before dispatch.');
        }
        $s->run('UPDATE delivery_requests SET fee=?,location=?,quoted_by=? WHERE order_id=?', $fee, $location, $uid, $id);
    });
    go('desk', 'Agreed delivery details saved.');
}
if ($action === 'ready_call') {
    allow('staff', 'owner');
    $id = num('id');
    changeOrder($s, $id, function ($order) use ($s, $id, $uid) {
        if ($order['status'] !== 'Ready') throw new DomainException('Refresh the queue before recording this call.');
        $s->run('INSERT OR IGNORE INTO ready_calls(order_id,staff_id) VALUES(?,?)',$id,$uid);
    });
    go('desk','Ready call recorded.');
}
if ($action === 'advance') {
    allow('staff', 'owner');
    $id = num('id');
    $step = field('step');
    changeOrder($s, $id, function ($order, $delivery, $legacy) use ($s, $id, $step) {
        $status = $order['status'];
        if ($step === 'prepare' && $status === 'Paid') $next = 'Preparing';
        elseif ($step === 'ready' && $status === 'Preparing') $next = 'Ready';
        elseif ($step === 'pickup' && $status === 'Ready' && !$delivery && !$legacy) $next = 'Collected';
        elseif ($step === 'dispatch' && $status === 'Ready') {
            if ($delivery && $delivery['fee'] && !$delivery['dispatched_at']) {
                $s->run('UPDATE delivery_requests SET dispatched_at=CURRENT_TIMESTAMP WHERE order_id=?', $id);
            } elseif ($legacy && !$legacy['dispatched']) {
                $s->run('UPDATE fulfilment SET dispatched=1 WHERE order_id=?', $id);
            } else throw new DomainException('Agree the delivery fee and location before dispatch, or refresh this order.');
            return;
        } elseif ($step === 'received' && $status === 'Ready' && $delivery && $delivery['dispatched_at'] && !$delivery['received_at']) {
            $s->run('UPDATE delivery_requests SET received_at=CURRENT_TIMESTAMP WHERE order_id=?', $id);
            $next = 'Collected';
        } elseif ($step === 'received' && $status === 'Ready' && $legacy && $legacy['dispatched']) {
            $next = 'Collected';
        } elseif ($step === 'collect_fee' && $status === 'Collected' && $delivery && $delivery['received_at'] && !$delivery['collected_at']) {
            $s->run('UPDATE delivery_requests SET collected_at=CURRENT_TIMESTAMP WHERE order_id=?', $id);
            return;
        } else {
            throw new DomainException('This order has changed. Refresh the queue and check its next step.');
        }
        $s->run('UPDATE orders SET status=? WHERE id=?', $next, $id);
        if ($next === 'Ready') queueReady($s, $id);
    });
    go('desk', 'Order updated.');
}
