<?php
//AI use: AI did about 10% of this work giving me the "getenv" and "preg_match" and then debugging errors in syntax and semantics.
function smsAvailable(): bool {
    if (localDemo()) return true;
    return getenv('KK_SMS_ENABLED')==='1' && function_exists('curl_init')
        && preg_match('/^AC[0-9a-fA-F]{32}$/D',getenv('TWILIO_ACCOUNT_SID') ?: '')
        && getenv('TWILIO_AUTH_TOKEN') && getenv('TWILIO_FROM');
}

function sendCodeMessage(string $channel,string $destination,string $code,string $purpose): bool {
    $description = ['login'=>'sign in','enable'=>'enable sign-in codes','disable'=>'turn off sign-in codes'][$purpose];
    $message = "King Kelewele code to $description: $code. Expires in 5 minutes. Do not share this code.";
    if (localDemo()) {
        error_log("DEMO $channel $purpose code: $code");
        return true;
    }
    if ($channel==='email') return sendShopMail($destination,'King Kelewele verification code',$message);
    if (!smsAvailable()) return false;
    $sid = getenv('TWILIO_ACCOUNT_SID');
    $curl = curl_init("https://api.twilio.com/2010-04-01/Accounts/$sid/Messages.json");
    curl_setopt_array($curl,[
        CURLOPT_USERPWD=>$sid.':'.getenv('TWILIO_AUTH_TOKEN'),
        CURLOPT_POSTFIELDS=>http_build_query(['From'=>getenv('TWILIO_FROM'),'To'=>$destination,'Body'=>$message]),
        CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>5, CURLOPT_TIMEOUT=>12
    ]);
    $response = curl_exec($curl);
    return curl_getinfo($curl,CURLINFO_HTTP_CODE)===201 && !empty(json_decode($response ?: '',true)['sid']);
}

function codeSettings(Store $s,int $id) {
    return $s->one('SELECT * FROM sign_in_codes WHERE user_id=?',$id);
}

function codeBinding(array $customer,$settings): string {
    return hash('sha256',json_encode([$customer['hash'],$customer['email'],$settings['revision']??null]));
}

function startCodes(array $customer,$settings,string $purpose,?string $sms=null): void {
    session_regenerate_id(true);
    unset($_SESSION['token']);
    $_SESSION['otp']=[
        'id'=>$customer['id'], 'binding'=>codeBinding($customer,$settings),
        'purpose'=>$purpose, 'until'=>time()+900,
        'contacts'=>($purpose==='enable' && $sms) ? ['sms'=>$sms] : array_filter(['email'=>$customer['email'],'sms'=>$sms])
    ];
}

function reserveCodeSend(Store $s,int $id,string $destination,string $purpose): void {
    $now=time();
    // A setup code should not delay the first login after enrollment.
    $cooldown='code-cooldown|'.$purpose.'|'.hash('sha256',$destination);
    $limits=[$cooldown=>5,'code-user|'.$id=>5,'code-to|'.hash('sha256',$destination)=>5,
        'code-ip|'.($_SERVER['REMOTE_ADDR']??'local')=>15];
    $s->db->exec('BEGIN IMMEDIATE');
    try {
        foreach ($limits as $key=>$limit) {
            $row=$s->one('SELECT count(*) n,max(stamp) last FROM attempts WHERE ip=? AND stamp>?',$key,$now-300);
            if ($row['n'] >= $limit) throw new DomainException('Too many codes requested. Try again in five minutes.');
            if ($key===$cooldown && $row['last']>$now-45) {
                throw new DomainException('Wait 45 seconds between codes to the same destination.');
            }
            $s->run('INSERT INTO attempts VALUES(?,?)',$key,$now);
        }
        $s->db->exec('COMMIT');
    } catch (Throwable $e) {
        $s->db->exec('ROLLBACK');
        throw $e;
    }
}

function issueSignInCode(Store $s,string $channel): void {
    $challenge=$_SESSION['otp'];
    $purpose=$challenge['purpose'];
    $to=$challenge['contacts'][$channel]??null;
    if (!$to) stop(403);
    reserveCodeSend($s,$challenge['id'],$to,$purpose);
    $code=(string)random_int(100000,999999);
    if (!sendCodeMessage($channel,$to,$code,$purpose)) {
        throw new DomainException('The code could not be sent. Check the delivery method or try again later.');
    }
    $_SESSION['otp']['sent']=['hash'=>password_hash($code,PASSWORD_DEFAULT),'channel'=>$channel,
        'expires'=>min(time()+300,$challenge['until']),'left'=>5];
}

function finishSignIn(array $account,string $message=''): void {
    session_regenerate_id(true);
    unset($_SESSION['otp'],$_SESSION['token']);
    $_SESSION['uid']=$account['id'];
    $_SESSION['generation']=(int)$account['generation'];
    $_SESSION['credential']=hash('sha256',$account['hash']);
    go($account['role']==='customer'?(!empty($_SESSION['cart'])?'bag':'menu'):'desk',$message);
}
