<?php
//AI just debugged the code so that's about 9% of AI usage
if ($action === 'save_profile') {
    allow('customer');
    [$name,$phone,$dob] = profileFields();
    $method = field('method');
    $contact = field('contact');
    if (!in_array($method,['pickup','delivery'],true) || !in_array($contact,['saved','ask'],true)) {
        throw new DomainException('Choose a valid checkout preference.');
    }
    $s->db->beginTransaction();
    try {
        $s->run('INSERT INTO customer_profiles(user_id,full_name,phone,birth_date) VALUES(?,?,?,?)
            ON CONFLICT(user_id) DO UPDATE SET full_name=excluded.full_name,phone=excluded.phone,birth_date=excluded.birth_date',
            $uid,$name,$phone,$dob);
        $s->run('INSERT INTO customer_preferences(user_id,method,contact) VALUES(?,?,?)
            ON CONFLICT(user_id) DO UPDATE SET method=excluded.method,contact=excluded.contact',
            $uid,$method,$contact);
        $s->db->commit();
    } catch (Throwable $e) {
        $s->db->rollBack();
        throw $e;
    }
    go('account','Profile and checkout preferences saved.');
}

if (in_array($action,['change_password','change_email','configure_codes'],true)) {
    allow('customer');
    $passwordField = match($action){
        'change_email'=>'email_password','configure_codes'=>'codes_password',default=>'current_password'
    };
    $current = $_POST[$passwordField] ?? '';
    $bucket = 'password|'.$uid;
    if ($s->one('SELECT count(*) n FROM attempts WHERE ip=? AND stamp>?',$bucket,time()-300)['n'] >= 12) {
        throw new DomainException('Too many attempts. Try again in five minutes.');
    }
    if (!is_string($current) || strlen($current)>72 || str_contains($current,"\0") || !password_verify($current,$user['hash'])) {
        $s->run('INSERT INTO attempts VALUES(?,?)',$bucket,time());
        throw new DomainException('Your current password is incorrect.');
    }
    if ($action === 'configure_codes') {
        $settings=codeSettings($s,$uid);
        $choice=field('choice');
        if ($settings) {
            if ($choice!=='disable') throw new DomainException('Refresh your settings before continuing.');
            startCodes($user,$settings,'disable',$settings['sms']);
        } else {
            if (!$s->one('SELECT 1 FROM verified_users WHERE user_id=?',$uid)) {
                throw new DomainException('Verify your email address first.');
            }
            if (!in_array($choice,['email','sms'],true)) stop(422);
            $sms=null;
            if ($choice==='sms') {
                if (!smsAvailable()) throw new DomainException('SMS is currently unavailable.');
                $phone=shopPhone($s->one('SELECT phone FROM customer_profiles WHERE user_id=?',$uid)['phone']??'');
                $sms=str_starts_with($phone,'0')?'+233'.substr($phone,1):$phone;
            }
            startCodes($user,$settings,'enable',$sms);
        }
        go('account');
    }
    if ($action === 'change_email') {
        $email = strtolower(field('new_email',254));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL) || $s->one('SELECT id FROM users WHERE email=?',$email)) {
            throw new DomainException('Choose a valid email address that is not already registered.');
        }
        $base = accountBase();
        $raw = bin2hex(random_bytes(32));
        $saved = $s->run('INSERT INTO email_changes(user_id,email,digest,expires) VALUES(?,?,?,?)
            ON CONFLICT(user_id) DO UPDATE SET email=excluded.email,digest=excluded.digest,expires=excluded.expires
            WHERE email_changes.expires<=?', $uid,$email,hash('sha256',$raw),time()+1800,time()+1740);
        if (!$saved->rowCount()) throw new DomainException('Please wait a minute before requesting another email change.');
        if (!deliverAccountLink($base,$email,'change',$raw)) {
            throw new DomainException('Email delivery is unavailable. Your sign-in email has not changed.');
        }
        go('account',localDemo()?'Open the link in the PHP server terminal to confirm your new email.':'Check your new inbox to confirm the change.');
    }
    $new = newPassword($_POST['new_password']??null,$_POST['confirm_password']??null);
    if ($new === $current) throw new DomainException('Choose a different password.');
    $hash = password_hash($new,PASSWORD_DEFAULT);
    $s->db->beginTransaction();
    try {
        if (!$s->run('UPDATE users SET hash=? WHERE id=? AND hash=?',$hash,$uid,$user['hash'])->rowCount()) {
            throw new DomainException('Sign in again to change your password.');
        }
        $s->run("DELETE FROM account_tokens WHERE user_id=? AND purpose='reset'",$uid);
        $s->run('DELETE FROM attempts WHERE ip=?',$bucket);
        $s->db->commit();
    } catch (Throwable $e) {
        $s->db->rollBack();
        throw $e;
    }
    session_regenerate_id(true);
    unset($_SESSION['token']);
    $_SESSION['credential'] = hash('sha256',$hash);
    accountAlert($user['email'],'Your password was changed. Other devices will need to sign in again.');
    go('account','Password changed. Other devices will need to sign in again.');
}
