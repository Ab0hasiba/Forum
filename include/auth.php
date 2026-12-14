<?php
defined('FORUM_APP') || exit;
function ensure(bool $valid,string $message): void {
    if (!$valid) throw new RuntimeException($message);
}
function field(string $key): string {
    $value=trim($_POST[$key]??'');
    ensure($value!=='','Please complete all required fields.');
    return $value;
}
function redirectTo(string $url,string $message): never {
    if (($_SERVER['HTTP_X_REQUESTED_WITH']??'')==='XMLHttpRequest' &&
        in_array($_POST['action']??'',['book','cancel','mark'],true)) {
        respond(['next'=>$url,'message'=>$message]);
    }
    $_SESSION['message']=$message;
    if (isEditorRequest()) respond(['next'=>$url,'message'=>$message]);
    header('Location: '.$url,true,303);
    exit;
}
// Vercel functions do not share a filesystem. Keep only authenticated,
// encrypted session state in a host-only cookie. Supabase resolves roles.
function startServerlessSession(): void {
    $key = base64_decode(getenv('FORUM_SESSION_KEY') ?: '', true);
    if (!$key || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
        http_response_code(503);
        exit('Session configuration required.');
    }
    header('Cache-Control: private, no-store');
    $name = '__Host-forum';
    $raw = base64_decode($_COOKIE[$name] ?? '', true);
    $_SESSION = [];
    if ($raw && strlen($raw) > SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $payload = sodium_crypto_secretbox_open(substr($raw, strlen($nonce)), $nonce, $key);
        $state = $payload ? json_decode($payload, true) : null;
        if (($state['until'] ?? 0) > time()) $_SESSION = $state;
    }
    $initial = $_SESSION;
    ob_start();
    register_shutdown_function(static function () use ($name, $key, $initial) {
        if ($_SESSION === $initial) return;
        $_SESSION['until'] = time() + 86400;
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $data = json_encode($_SESSION, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $value = base64_encode($nonce.sodium_crypto_secretbox($data, $nonce, $key));
        setcookie($name, $value, [
            'path'=>'/', 'secure'=>true, 'httponly'=>true, 'samesite'=>'Lax'
        ]);
    });
}

date_default_timezone_set(getenv('FORUM_TIMEZONE') ?: 'Africa/Cairo');
if (defined('FORUM_SERVERLESS')) {
    startServerlessSession();
} else {
    session_name(getenv('FORUM_MODE')==='supabase'?'forumlive':'forumdemo');
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || parse_url(getenv('FORUM_SITE_URL') ?: '', PHP_URL_SCHEME) === 'https';
    session_start([
        'use_strict_mode'=>true, 'use_only_cookies'=>true, 'cookie_httponly'=>true,
        'cookie_samesite'=>'Lax', 'cookie_secure'=>$secure
    ]);
}
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; font-src 'self' data:; img-src 'self' data: blob:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'");
foreach (array_merge(array_values($_GET),array_values($_POST)) as $input) {
    if (!is_string($input) || str_contains($input, "\0") || !preg_match('//u', $input)) {
        http_response_code(400);
        exit('Invalid form data. Return to the previous page and try again.');
    }
}
if (isset($_GET['id']) && !preg_match('/^(0|[1-9][0-9]{0,17})$/D',$_GET['id'])) {
    http_response_code(400);
    exit('Invalid event reference.');
}
$_SESSION['csrf']??=bin2hex(random_bytes(32));
function h($value): string {return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function token(string $action): void {
    echo '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'"><input type="hidden" name="action" value="'.h($action).'">';
}
function whenEvent($e,$format='D, M j, Y'): string {return date($format,strtotime($e['starts']));}
function schedule($e): string {
    $end=strtotime($e['ends']);
    return whenEvent($e,'M j, Y · g:i A').' – '.date(whenEvent($e,'Ymd')===date('Ymd',$end)?'g:i A T':'M j, Y g:i A T',$end);
}
function icon($name): string {
    $paths=[
        'date'=>'M4 5h16v16H4z M8 3v4m8-4v4M4 10h16',
        'place'=>'M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0 M15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
        'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0m-2 5 6 6',
        'right'=>'M4 12h16m-7-7 7 7-7 7','left'=>'M20 12H4m7-7-7 7 7 7',
        'people'=>'M15 21v-2a6 5 0 0 0-12 0v2M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0m4-3a4 4 0 0 1 0 7m1 4q4 1 3 6',
    ];
    return '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="'.$paths[$name].'"/></svg>';
}

function coverUrl(array $event): string {
    return empty($event['cover_version']) ? 'assets/images/events/'.(int)$event['image'].'.jpg'
        : '?cover='.(int)$event['id'].'&v='.rawurlencode($event['cover_version']);
}
function respond(array $result,int $status=200): never {
    http_response_code($status);
    header('Cache-Control: private, no-store');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($result,JSON_THROW_ON_ERROR);
    exit;
}

function isEditorRequest(): bool {
    return ($_SERVER['HTTP_X_REQUESTED_WITH']??'')==='XMLHttpRequest'
        && ($_POST['action']??'')==='save';
}
