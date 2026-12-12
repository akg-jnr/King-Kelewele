<?php
// AI use: AI did about 15% of this work by suggesting code with better time complexity and debugging.
function shopPhone(string $value): string {
    $phone = preg_replace('/[ ()-]/', '', $value);
    if (!preg_match('/^(?:0|\+233)[235]\d{8}$/D', $phone)) {
        throw new DomainException('Enter a Ghana mobile number, for example 024 123 4567.');
    }
    return $phone;
}
function newPassword($password, $confirmation): string {
    if (!is_string($password) || str_contains($password, "\0")
        || !preg_match('/^.{12,}$/usD', trim($password))) {
        throw new DomainException('Use at least 12 characters. Spaces at the beginning or end do not count toward the minimum.');
    }
    if (strlen($password) > 72) {
        throw new DomainException('Shorten your password. It can contain up to 72 plain letters, numbers or signs. Some symbols take more space.');
    }
    if ($password !== $confirmation) {
        throw new DomainException('Your passwords do not match. Enter the same password twice.');
    }
    return $password;
}
function shopSchedule($s, $branch): array {
    $days = array_fill(1, 7, $branch['opens'].'–'.$branch['closes']);
    foreach ($s->all('SELECT weekday,hours FROM weekly_hours WHERE branch_id=?', $branch['id']) as $row) {
        $days[(int)$row['weekday']] = $row['hours'];
    }
    return $days;
}
function shopOpen(array $schedule, DateTimeImmutable $now): bool {
    $now = $now->setTimezone(new DateTimeZone('Africa/Accra'));
    $day = (int)$now->format('N');
    $time = $now->format('H:i');
    foreach ([$day, $day === 1 ? 7 : $day - 1] as $index => $weekday) {
        $parts = explode('–', $schedule[$weekday]);
        if (count($parts) !== 2) continue;
        [$start, $end] = $parts;
        if ($index === 0 && $time >= $start && ($start > $end || $time < $end)) return true;
        if ($index === 1 && $start > $end && $time < $end) return true;
    }
    return false;
}
function changeOrder($s, int $id, callable $change): void {
    $s->db->exec('BEGIN IMMEDIATE');
    try {
        $order = $s->one('SELECT * FROM orders WHERE id=?', $id);
        if (!$order || $s->one('SELECT 1 FROM refunds WHERE order_id=?', $id)) {
            throw new DomainException('This order is unavailable. Refresh your orders.');
        }
        $delivery = $s->one('SELECT * FROM delivery_requests WHERE order_id=?', $id);
        $legacy = $s->one('SELECT * FROM fulfilment WHERE order_id=? AND zone IS NOT NULL', $id);
        $change($order, $delivery, $legacy);
        $s->db->exec('COMMIT');
    } catch (Throwable $e) {
        $s->db->exec('ROLLBACK');
        throw $e;
    }
}

function profileFields(): array {
   $name=field('full_name',150);$phone=shopPhone(field('phone',24));
   $dob=($_POST['birth_date']??'')===''?null:field('birth_date',10);
   if($dob!==null){
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$dob);
    if(!$date || $date->format('Y-m-d')!==$dob || $dob>date('Y-m-d'))throw new DomainException('Choose a valid birth date up to today.');
   }
   return [$name,$phone,$dob];
}
