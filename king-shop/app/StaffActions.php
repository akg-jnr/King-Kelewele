<?php
//AI just debugged this file so about 5% was done by AI
if (in_array($action,['invite_staff','staff_link','disable_staff','enable_staff'],true)) {
    allow('owner');
    if ($action === 'invite_staff') {
        $email = strtolower(field('email',254));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter a valid staff email address.');
        // This marker cannot authenticate. Only the invited person chooses a password.
        $s->run("INSERT INTO users(email,hash,role) VALUES(?,'pending','staff')",$email);
        $id = (int)$s->db->lastInsertId();
    } else {
        $id = num('id');
    }
    $member = $s->one("SELECT * FROM users WHERE id=? AND role='staff'",$id);
    if (!$member) stop(403);
    if ($action === 'disable_staff' || $action === 'enable_staff') {
        $enabled = (int)($action === 'enable_staff');
        $s->db->beginTransaction();
        try {
            $s->run('INSERT INTO staff_access(user_id,enabled,generation) VALUES(?,?,1)
                ON CONFLICT(user_id) DO UPDATE SET enabled=excluded.enabled,generation=generation+1',
                $id,$enabled);
            $s->run('DELETE FROM account_tokens WHERE user_id=?',$id);
            $s->db->commit();
        } catch (Throwable $e) {
            $s->db->rollBack();
            throw $e;
        }
        go('staff',$enabled ? 'Staff access restored. Sign in again or resend a pending invitation.' : 'Staff access revoked.');
    }
    if (!$s->account('id',$id)) throw new DomainException('Reactivate this account before sending a link.');
    $sent = sendAccountLink($s,$member,'reset',true);
    if (!$sent) go('staff','No new link sent. Wait a minute between requests and check the mail configuration.');
    go('staff',localDemo() ? 'Demo link created in the PHP server terminal.' : 'Password setup link submitted for delivery.');
}
