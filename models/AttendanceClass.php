<?php
defined('FORUM_APP') || exit;
final class AttendanceClass {
    public static function record($store,array $active,array $event,int $rid,string $mark): void {
        ensure(isset($active[$rid]) && in_array($mark,['Present','Absent'],true) && $event['status']==='Published'
            && strtotime($event['starts'])<=time(),'Attendance opens when the event starts.');
        $store->change('mark',(int)$event['id'],compact('rid','mark'));
    }
    public static function totals(array $active): array {
        $marks=array_count_values(array_filter(array_column($active,'mark')));
        return [count($active),$marks['Present']??0,$marks['Absent']??0];
    }
}
