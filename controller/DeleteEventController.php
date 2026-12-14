<?php
defined('FORUM_APP') || exit;
EventsClass::delete($store,$eid,$rows);
redirectTo('?p=admin','Event deleted.');
