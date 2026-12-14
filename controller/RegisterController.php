<?php
defined('FORUM_APP') || exit;
ensure(!$user,'Sign out first.');
$fields=UsersClass::credentials();
ensure(strlen($fields['password'])>=8,'Use at least eight characters.');
$name=field('name');
$phone=trim($_POST['phone']??'');
ensure(preg_match('/^.{1,100}$/uD',$name)===1,'Enter a name up to 100 characters.');
ensure($phone==='' || preg_match('/^(?=.*[0-9])[+0-9 ().-]{5,25}$/D',$phone)===1,'Enter a valid phone number or leave it blank.');
$fields['data']=compact('name','phone');
UsersClass::authenticate($store,'signup',$fields,$eid);
