<?php
//AI did about 9% of this file, giving me the class and library to use for live time and date formatting.
function reportDay($value): DateTimeImmutable {
    if ($value === '') return new DateTimeImmutable('today');
    $day = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
    if (!$day || $day->format('Y-m-d') !== $value) stop(422);
    return $day;
}
function salesRows($s, $start, $end): array {
    return $s->all("SELECT o.id,o.ref,o.paid,o.total,o.status,coalesce(f.fee,0) prepaid,
                    coalesce(r.state,'') refund_state,
                    CASE WHEN lower(r.state) IN ('processed','processed (demo)') THEN o.total ELSE 0 END refunded
                    FROM orders o LEFT JOIN fulfilment f ON f.order_id=o.id
                    LEFT JOIN refunds r ON r.order_id=o.id
                    WHERE o.paid>=? AND o.paid<? ORDER BY o.paid,o.id",
                    $start->format('Y-m-d'),$end->format('Y-m-d'));
}
function downloadSales($s): void {
    $day = reportDay($_GET['day'] ?? '');
    $period = $_GET['download'];
    [$start,$end] = match ($period) {
        'week' => [$day->modify('monday this week'),$day->modify('monday next week')],
        'month'=> [$day->modify('first day of this month'),$day->modify('first day of next month')],
        'year' => [$day->setDate((int)$day->format('Y'),1,1),$day->setDate((int)$day->format('Y')+1,1,1)],
        default => stop(422)
    };
    $rows = salesRows($s,$start,$end);
    $collections = $s->all('SELECT order_id,fee,collected_at FROM delivery_requests WHERE collected_at>=? AND collected_at<? ORDER BY collected_at,order_id',$start->format('Y-m-d'),$end->format('Y-m-d'));
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="king-kelewele-'.(mode()==='test'?'test-':'').$period.'-'.$start->format('Y-m-d').'.csv"');
    $out = fopen('php://output','wb');
    $write = static function(array $values) use ($out) { fputcsv($out,$values,',','"',''); };
    $ghs = static fn($cents)=>number_format($cents/100,2,'.','');
    if (mode()==='test') $write(['PAYSTACK TEST ORDERS ONLY - no money collected']);
    $write(['Period begins (Ghana time)',$start->format('Y-m-d'),'Through',$end->modify('-1 day')->format('Y-m-d')]);
    $write(['Paid orders',count($rows)]);
    $write(['Gross paid online (GHS)',$ghs(array_sum(array_column($rows,'total')))]);
    $write(['Processed refunds on these orders as of export (GHS)',$ghs(array_sum(array_column($rows,'refunded')))]);
    $write(['Delivery fees collected separately during period (GHS)',$ghs(array_sum(array_column($collections,'fee')))]);
    $write([]);
    $write(['Order','Payment reference','Paid at (Ghana time)','Food (GHS)','Legacy prepaid delivery (GHS)','Gross online (GHS)','Order status','Refund status','Processed refund (GHS)']);
    foreach($rows as $r){
        $state=$r['refund_state'];
        if(preg_match('/^[=+@\-\s]/',$state)) $state="'".$state;
        $write([$r['id'],$r['ref'],$r['paid'],$ghs($r['total']-$r['prepaid']),$ghs($r['prepaid']),$ghs($r['total']),$r['status'],$state,$ghs($r['refunded'])]);
    }
    $write([]);
    $write(['Order','Delivery fee collected at (Ghana time)','Delivery fee (GHS)']);
    foreach($collections as $r)$write([$r['order_id'],$r['collected_at'],$ghs($r['fee'])]);
    fclose($out);exit;
}
