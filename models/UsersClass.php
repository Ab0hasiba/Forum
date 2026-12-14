<?php
defined('FORUM_APP') || exit;
final class UsersClass {
    public static function credentials(): array {
        $email=strtolower(field('email'));
        ensure((bool)filter_var($email,FILTER_VALIDATE_EMAIL),'Enter a valid email.');
        return ['email'=>$email,'password'=>$_POST['password']??''];
    }
    public static function authenticate($store,string $action,array $fields,int $eid): never {
        $message=$store->auth($action,$fields);
        $signed=$store->data()['user'];
        $next=$eid ? '?p=detail&id='.$eid : (($signed['role']??'')==='admin'?'?p=admin':'./');
        if (($signed['role']??'')==='attendee' && isset($_GET['next'])) $next='?p=mine';
        redirectTo($next,$message);
    }
}
