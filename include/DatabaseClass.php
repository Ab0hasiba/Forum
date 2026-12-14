<?php
defined('FORUM_APP') || exit;
final class DatabaseClass {
    private function __construct() {}
    public static function client(): self {
        static $client=null;
        return $client ??= new self();
    }
    private function request(string $path, array $body, bool $authenticated = false): array {
        $url = getenv('SUPABASE_URL') ?: 'https://shbrhgzqtfomannmlxue.supabase.co';
        $key = getenv('SUPABASE_PUBLISHABLE_KEY') ?: 'sb_publishable_AmLpWIL2__HcD4JLc2FCpQ_ckOAuZb0';
        $headers = ['Content-Type: application/json', 'apikey: '.$key];
        if ($authenticated && isset($_SESSION['access'])) {
            $headers[] = 'Authorization: Bearer '.$_SESSION['access'];
        }
        $curl = curl_init(rtrim($url,'/').$path);
        curl_setopt_array($curl, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode((object)$body),
            CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15
        ]);
        $response = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $data = json_decode((string)$response,true);
        if (!$status || $status>=500) throw new RuntimeException('Unable to reach Supabase. Try again shortly.');
        if ($status>=400) {
            if ($status===401 && $authenticated && isset($_SESSION['access'])) {
                unset($_SESSION['access'],$_SESSION['refresh'],$_SESSION['expiry']);
                if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
                throw new RuntimeException('Your session ended. Please sign in again.');
            }
            if ($status===404 && str_starts_with($path,'/rest/')) throw new RuntimeException('Run database/conference_platform.sql in the Supabase SQL Editor first.');
            if (str_starts_with($path,'/rest/') && ($data['code']??'')!=='P0001') {
                throw new RuntimeException('Unable to complete that request. Refresh the page and try again.');
            }
            $message = $data['msg'] ?? $data['message'] ?? 'Request failed. Please sign in again.';
            throw new RuntimeException($message);
        }
        return $data ?? [];
    }

    private function session(array $data): void {
        if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
        $_SESSION['access']=$data['access_token'];
        $_SESSION['refresh']=$data['refresh_token'];
        $_SESSION['expiry']=time()+$data['expires_in']-60;
    }

    public function auth(string $action, array $fields): string {
        if ($action==='logout') {
            try {
                $this->request('/auth/v1/logout?scope=local',[],true);
            } finally {
                $_SESSION=[];
                if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
            }
            return 'Signed out.';
        }
        $path = $action==='signup' ? 'signup' : 'token?grant_type=password';
        $redirect = getenv('FORUM_SITE_URL');
        if ($action==='signup' && $redirect) {
            $path .= '?redirect_to='.rawurlencode($redirect);
        }
        $result=$this->request('/auth/v1/'.$path,$fields);
        if (empty($result['access_token'])) return 'If this address is new, check your email for confirmation. Already registered? Sign in.';
        $this->session($result);
        $_SESSION['csrf']=bin2hex(random_bytes(32));
        return 'Welcome to Forum.';
    }

    public function cover(int $eid): string {
        $result=$this->request('/rest/v1/rpc/forum_cover',compact('eid'),true);
        return $result['cover']??'';
    }
    public function data(): array {
        if (isset($_SESSION['expiry']) && time()>=$_SESSION['expiry']) {
            try {
                $this->session($this->request('/auth/v1/token?grant_type=refresh_token',['refresh_token'=>$_SESSION['refresh']]));
            } catch (RuntimeException $error) {
                unset($_SESSION['expiry'],$_SESSION['refresh'],$_SESSION['access']);
                throw $error;
            }
        }
        return $this->request('/rest/v1/rpc/forum_data',[],true);
    }
    public function change(string $action, int $eid, array $payload): void {
        if ($action==='save') {
            $this->request('/rest/v1/rpc/forum_save',compact('eid','payload'),true);
            return;
        }
        $this->request('/rest/v1/rpc/forum_change',compact('action','eid','payload'),true);
    }
}

// Each browser session gets a private, disposable copy of the demo.
final class Demo {
    public function __construct() {
        if (isset($_SESSION['events'])) return;
        foreach (json_decode(<<<'EVENTS'
[
  {
    "title": "Future of Tech Summit",
    "category": "Conference",
    "location": "Grand Egyptian Museum, Giza",
    "image": 0,
    "days": 8,
    "capacity": 250,
    "description": "Meet engineers, founders and researchers for a day of talks about AI, clean energy and the next generation of digital products. Join the afternoon panel and meet the speakers afterward.",
    "status": "Published"
  },
  {
    "title": "Design Thinking Lab",
    "category": "Workshop",
    "location": "The GrEEK Campus, Cairo",
    "image": 4,
    "days": 12,
    "capacity": 36,
    "description": "Work in small teams to turn customer interviews into sketches and a testable prototype. Bring a laptop and a problem you want to solve.",
    "status": "Published"
  },
  {
    "title": "Global Business Forum",
    "category": "Conference",
    "location": "Cairo International Convention Centre",
    "image": 2,
    "days": 16,
    "capacity": 180,
    "description": "Explore new markets with regional business leaders through keynote talks, founder interviews and a networking lunch.",
    "status": "Published"
  },
  {
    "title": "AI in Everyday Work",
    "category": "Seminar",
    "location": "AUC, New Cairo",
    "image": 1,
    "days": 20,
    "capacity": 60,
    "description": "See how teams use AI to organize research and automate routine work. Discuss privacy, review and practical limits.",
    "status": "Published"
  },
  {
    "title": "Leading Creative Teams",
    "category": "Seminar",
    "location": "Bibliotheca Alexandrina, Alexandria",
    "image": 3,
    "days": 24,
    "capacity": 50,
    "description": "Practice feedback conversations and learn how to run project reviews across disciplines.",
    "status": "Published"
  },
  {
    "title": "Hands-on Web Development",
    "category": "Workshop",
    "location": "Creativa, Giza",
    "image": 5,
    "days": 29,
    "capacity": 25,
    "description": "Build a responsive page and connect it to a web API. Bring your laptop and a code editor.",
    "status": "Published"
  },
  {
    "title": "Product Research Studio",
    "category": "Workshop",
    "location": "The GrEEK Campus, Cairo",
    "image": 1,
    "days": -2,
    "capacity": 25,
    "description": "Plan a research sprint and practice user interviews.",
    "status": "Published"
  }
]
EVENTS
,true) as $index=>$event) {
            $id=$index+1;
            $day=$event['days'].' days';
            $_SESSION['events'][$id]=$event+['id'=>$id,'starts'=>date('c',strtotime($day.' 10:00')),
                'ends'=>date('c',strtotime($day.' 13:00'))];
        }
        $_SESSION['people']=[];
        foreach (['admin','attendee'] as $role) {
            $email=$role.'@forum.test';
            $_SESSION['people'][$email]=['name'=>ucfirst($role).' Demo','role'=>$role,'email'=>$email,
                'phone'=>'','hash'=>password_hash('ForumDemo1',PASSWORD_DEFAULT)];
        }
        $_SESSION['bookings']=[];
        $_SESSION['next']=10;
        $_SESSION['current']='attendee@forum.test';
        $this->change('book',7,[]);
        unset($_SESSION['current']);
    }

    public function auth(string $action,array $fields): string {
        session_regenerate_id(true);
        if ($action==='logout') {
            unset($_SESSION['current']);
            return 'Signed out.';
        }
        $email=$fields['email'];
        $person=$_SESSION['people'][$email]??null;
        if ($action==='signup') {
            if ($person) throw new RuntimeException('Email already registered.');
            $_SESSION['people'][$email]=$fields['data']+['role'=>'attendee','email'=>$email,
                'hash'=>password_hash($fields['password'],PASSWORD_DEFAULT)];
        } elseif (!$person || !password_verify($fields['password'],$person['hash'])) {
            throw new RuntimeException('Incorrect email or password.');
        }
        $_SESSION['current']=$email;
        return 'Welcome to Forum.';
    }

    public function data(): array {
        $user=$_SESSION['people'][$_SESSION['current']??'']??null;
        $admin=($user['role']??'')==='admin';
        $bookings=array_filter($_SESSION['bookings'],fn($b)=>$admin || $b['email']===($user['email']??null));
        $events=$_SESSION['events'];
        foreach ($events as $id=>$event) {
            if (!$admin && $event['status']!=='Published' && !in_array($id,array_column($bookings,'event_id'))) {
                unset($events[$id]);
                continue;
            }
            $events[$id]['booked']=count(array_filter($_SESSION['bookings'],fn($b)=>$b['event_id']===$id && $b['active']));
        }
        return compact('events','user','bookings');
    }

    public function change(string $action,int $eid,array $payload): void {
        $user=$_SESSION['people'][$_SESSION['current']];
        switch ($action) {
            case 'save':
                $id=$eid ?: $_SESSION['next']++;
                if (!array_key_exists('cover',$payload)) {
                    $payload['cover']=$_SESSION['events'][$id]['cover']??null;
                }
                $payload['cover_version']=$payload['cover'] ? hash('sha256',$payload['cover']) : null;
                $_SESSION['events'][$id]=$payload+['id'=>$id];
                break;
            case 'delete':
                unset($_SESSION['events'][$eid]);
                break;
            case 'mark':
                $_SESSION['bookings'][$payload['rid']]['mark']=$payload['mark'];
                break;
            case 'book':
            case 'cancel':
                $id=null;
                foreach ($_SESSION['bookings'] as $b) {
                    if ($b['event_id']===$eid && $b['email']===$user['email']) $id=$b['id'];
                }
                if ($action==='cancel') {
                    $_SESSION['bookings'][$id]['active']=false;
                    return;
                }
                $id??=$_SESSION['next']++;
                $_SESSION['bookings'][$id]=['id'=>$id,'event_id'=>$eid,'email'=>$user['email'],'phone'=>$user['phone'],
                    'name'=>$user['name'],'active'=>true,'mark'=>null,'code'=>strtoupper(bin2hex(random_bytes(6)))];
        }
    }
}
