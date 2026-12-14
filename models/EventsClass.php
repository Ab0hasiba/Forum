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
        return $values;
    }
    public static function save($store,int $eid,array $values): void {
        $store->change('save',$eid,$values);
    }
    public static function delete($store,int $eid,array $rows): void {
        ensure(!$rows,'Cancel events with registration history.');
        $store->change('delete',$eid,[]);
    }
}
