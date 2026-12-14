<?php
defined('FORUM_APP') || exit;
final class RegistrationsClass {
    public static function book($store,array $event,array $active): void {
        ensure(!$active && $event['status']==='Published' && $event['booked']<$event['capacity'],'No seats available or already registered.');
        $store->change('book',(int)$event['id'],[]);
    }
    public static function cancel($store,int $eid,array $active): void {
        ensure((bool)$active,'No active registration.');
        $store->change('cancel',$eid,[]);
    }
}
