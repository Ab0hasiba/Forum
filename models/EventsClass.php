<?php
defined('FORUM_APP') || exit;
final class EventsClass {
    public static function values($event,array $active): array {
        $values=[];
        foreach (['title','description','category','location','status','capacity','image','starts','ends'] as $key) {
            $values[$key]=field($key);
        }
        ensure(in_array($values['category'],CATEGORIES) && in_array($values['status'],['Draft','Published','Cancelled'])
            && preg_match('/^[0-5]$/D',$values['image']),'Invalid event settings.');
        ensure(preg_match('/^.{1,140}$/uD',$values['title'])===1,'Use a title up to 140 characters.');
        $capacity=filter_var($values['capacity'],FILTER_VALIDATE_INT);
        ensure($capacity>=max(1,count($active)) && $capacity<=2147483647,'Capacity must cover all booked seats and be at least one.');
        ensure(!$active || $values['status']!=='Draft','An event with bookings can be published or cancelled.');
        foreach (['starts','ends'] as $key) {
            $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$values[$key]);
            ensure($date && $date->format('Y-m-d\TH:i')===$values[$key],'Choose a valid local date and time.');
            $values[$key]=$date->format('c');
        }
        $start=strtotime($values['starts']);
        ensure(strtotime($values['ends'])>$start,'End time must be after the start.');
        ensure(!$active || strtotime($event['starts'])>time() || $start<=time(),'Cannot reopen a started event.');
        $file=$_FILES['cover']??null;
        if ($file && $file['error']!==UPLOAD_ERR_NO_FILE) {
            ensure($file['error']===UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name']),'Upload failed. Choose a JPEG or PNG up to 1 MB.');
            ensure($file['size']>0 && $file['size']<=1048576,'Choose an image up to 1 MB.');
            $bytes=file_get_contents($file['tmp_name']);
            self::imageType($bytes);
            $values['cover']=base64_encode($bytes);
        } elseif (isset($_POST['remove_cover'])) {
            $values['cover']=null;
        }
        return $values;
    }
    public static function imageType(string $bytes): string {
        $info=@getimagesizefromstring($bytes);
        $jpeg=$info && $info[2]===IMAGETYPE_JPEG && str_ends_with($bytes,"\xff\xd9");
        $png=$info && $info[2]===IMAGETYPE_PNG && str_ends_with($bytes,"IEND\xaeB\x60\x82");
        ensure($jpeg || $png,'Select a valid JPEG or PNG image.');
        ensure($info[0]>0 && $info[1]>0 && max($info[0],$info[1])<=4096,'Maximum cover dimensions are 4096 by 4096.');
        return $jpeg?'image/jpeg':'image/png';
    }
    public static function save($store,int $eid,array $values): void {
        $store->change('save',$eid,$values);
    }
    public static function delete($store,int $eid,array $rows): void {
        ensure(!$rows,'Cancel events with registration history.');
        $store->change('delete',$eid,[]);
    }
}
