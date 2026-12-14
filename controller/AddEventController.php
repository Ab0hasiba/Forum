<?php
defined('FORUM_APP') || exit;
ensure(!$eid,'Invalid event reference.');
$values=EventsClass::values($event,$active);
if ($values['status']==='Published') require __DIR__.'/PublishEventController.php';
EventsClass::save($store,$eid,$values);
redirectTo('?p=admin','Event saved.');
