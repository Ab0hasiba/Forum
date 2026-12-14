<?php
defined('FORUM_APP') || exit;
ensure($admin && $values['status']==='Published','Administrator access required.');
EventsClass::save($store,$eid,$values);
redirectTo('?p=admin','Event published.');
