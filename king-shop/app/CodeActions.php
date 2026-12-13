<?php // 100% independently coded
if (in_array($action,['cancel_code','send_code','check_code'],true)) {
    if ($action==='cancel_code') {
        unset($_SESSION['otp']);
        go('account');
    }
    $challenge=$_SESSION['otp']??null;
    if (!$challenge) go('account','Start again to request a code.');
    $purpose=$challenge['purpose'];
    $customer=$s->account('id',$challenge['id']);
    $settings=codeSettings($s,$challenge['id']);
    if (!$customer || $customer['role']!=='customer' || $challenge['until']<=time()
        || !hash_equals($challenge['binding'],codeBinding($customer,$settings))
        || ($purpose==='login' ? $user!==false : $uid!=$challenge['id'])) {
        unset($_SESSION['otp']);
        go('account','That request expired. Please start again.');
    }
    if ($action==='send_code') {
        issueSignInCode($s,field('channel'));
        go('account');
    }
    $sent=$challenge['sent']??null;
    if (!$sent || $sent['expires']<=time()) {
        unset($_SESSION['otp']['sent']);
        go('account','Request a fresh code to continue.');
    }
    $candidate=$_POST['otp']??'';
    if (!is_string($candidate) || !preg_match('/^[0-9]{6}$/D',$candidate) || !password_verify($candidate,$sent['hash'])) {
        if (--$_SESSION['otp']['sent']['left']<=0) {
            unset($_SESSION['otp']);
            go('account','Too many incorrect codes. Please start again.');
        }
        throw new DomainException('Incorrect code. Use the most recent code.');
    }
    unset($_SESSION['otp']);
    if ($purpose==='login') finishSignIn($customer);
    if ($purpose==='enable') {
        $sms=$sent['channel']==='sms'?$challenge['contacts']['sms']:null;
        $s->run('INSERT INTO sign_in_codes(user_id,sms,revision) VALUES(?,?,?)
                 ON CONFLICT(user_id) DO UPDATE SET sms=excluded.sms,revision=excluded.revision',
                 $uid,$sms,bin2hex(random_bytes(16)));
        $result=$sms?'Sign-in codes enabled by email and SMS.':'Sign-in codes enabled by email.';
    } else {
        $s->run('DELETE FROM sign_in_codes WHERE user_id=?',$uid);
        $result='Sign-in codes turned off.';
    }
    accountAlert($customer['email'],$result);
    go('account',$result);
}
