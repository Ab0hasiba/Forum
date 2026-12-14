<?php
define('FORUM_APP',true);
const CATEGORIES=['Conference','Workshop','Seminar'];
require __DIR__.'/include/auth.php';
require __DIR__.'/include/connect.php';
$page=$_GET['p']??'home';
$eid=(int)($_GET['id']??0);
if ($_SERVER['REQUEST_METHOD']==='GET' && isset($_GET['cover'])) {
    try {
        $id=(int)$_GET['cover'];
        $encoded=$demo ? ($store->data()['events'][$id]['cover']??'') : $store->cover($id);
        $bytes=base64_decode($encoded,true);
        ensure((bool)$bytes,'Cover unavailable.');
        header('Content-Type: '.EventsClass::imageType($bytes));
        header('Cache-Control: private, max-age=60');
        echo $bytes;
    } catch (RuntimeException $e) { http_response_code(404); }
    exit;
}
$message=$_SESSION['message']??'';
unset($_SESSION['message']);
$user=$event=null;
$admin=false;
try {
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        ensure(hash_equals($_SESSION['csrf'],$_POST['csrf']??''),'Refresh the page and try again.');
        if (($_POST['action']??'')==='logout') require __DIR__.'/controller/LogoutController.php';
    }
    $data=$store->data();
    $user=$data['user'];
    $admin=($user['role']??'')==='admin';
    $events=array_column($data['events'],null,'id');
    uasort($events,fn($a,$b)=>strtotime($a['starts'])<=>strtotime($b['starts']));
    $event=$events[$eid]??null;
    if ($_SERVER['REQUEST_METHOD']==='GET' && isset($_GET['ajax'])) {
        if ($_GET['ajax']==='seats') {
            if (!$event) respond(['error'=>'Event unavailable.'],404);
            respond(['remaining'=>$event['capacity']-$event['booked'],'capacity'=>$event['capacity'],
                'open'=>$event['status']==='Published' && strtotime($event['starts'])>time()]);
        }
        if ($_GET['ajax']==='search') {
            $query=trim($_GET['q']??'');
            $category=$_GET['category']??'All';
            $cardsOnly=true;
            ob_start();
            require __DIR__.'/views/events.php';
            respond(['html'=>ob_get_clean(),'count'=>count($upcoming)]);
        }
        respond(['error'=>'Unknown request.'],400);
    }
    $bookings=array_column($data['bookings'],null,'id');
    $rows=array_filter($bookings,fn($r)=>$r['event_id']==$eid);
    $active=array_filter($rows,fn($r)=>$r['active']);
    $ticket=reset($active);
    if (in_array($page,['admin','edit','report'])) ensure($admin,'Administrator access required.');
    if (in_array($page,['mine','ticket'])) ensure($user && !$admin,'Sign in as an attendee.');
    if (in_array($page,['report','detail','ticket']) || ($page==='edit' && $eid)) ensure((bool)$event,'Event unavailable.');
    if ($page==='ticket') ensure((bool)$ticket,'Registration unavailable.');
    ensure(in_array($page,['home','login','signup','mine','ticket','admin','edit','report','detail'],true),'Page unavailable.');
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        try {
            $action=field('action');
            if (in_array($action,['login','signup'],true)) {
                $handler=$action==='login'?'Login':'Register';
            } else {
                ensure((bool)$user,'Sign in first.');
                ensure($event || ($action==='save' && !$eid),'Event unavailable.');
                if ($admin) {
                    $handler=match ($action) {
                        'save'=>$eid?'EditEvent':'AddEvent',
                        'delete'=>'DeleteEvent',
                        'mark'=>'Attendance',
                        default=>throw new RuntimeException('Unknown action.')
                    };
                } else {
                    ensure(in_array($action,['book','cancel'],true) && strtotime($event['starts'])>time(),'Registration closed.');
                    $handler=$action==='book'?'RegisterEvent':'CancelRegistration';
                }
            }
            require __DIR__.'/controller/'.$handler.'Controller.php';
        } catch (RuntimeException $error) {
            if (isEditorRequest() || $page!=='edit' || ($_POST['action']??'')!=='save') throw $error;
            $message=$error->getMessage();
            $draft=array_intersect_key($_POST,array_flip(['title','description','location','image','capacity','category','status']));
            $event=$draft+($event??[]);
        }
    }
} catch (RuntimeException $error) {
    $message=$error->getMessage();
    if (isEditorRequest() || isset($_GET['ajax'])) respond(['error'=>$message],400);
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        $target='?'.http_build_query(['p'=>$page,'id'=>$eid,'next'=>$_GET['next']??null]);
        redirectTo($target,$message);
    }
    $page='error';
}
require __DIR__.'/include/header.php';
require __DIR__.'/include/navbar.php';
$view=match ($page) {
    'home'=>'events', 'detail'=>'event_details',
    'login'=>'login', 'signup'=>'register',
    'admin'=>'admin/admin_home', 'report'=>'admin/reports',
    'edit'=>$eid?'admin/edit_event':'admin/add_event',
    'mine'=>'attendee/attendee_home', 'ticket'=>'event_details',
    default=>null
};
if ($view) require __DIR__.'/views/'.$view.'.php';
else echo '<a href="./">Return home</a>';
require __DIR__.'/include/footer.php';
