<?php
defined('FORUM_APP') || exit;
require_once __DIR__.'/DatabaseClass.php';
require_once __DIR__.'/DatabaseConnectionSingleton.php';
foreach (['Users','Events','Registrations','Attendance'] as $model) {
    require_once __DIR__.'/../models/'.$model.'Class.php';
}
$demo=getenv('FORUM_MODE')!=='supabase';
$store=$demo ? new Demo() : DatabaseConnectionSingleton::client();
