<?php
defined('FORUM_APP') || exit;
RegistrationsClass::book($store,$event,$active);
redirectTo('?p=ticket&id='.$eid,'Your seat is confirmed.');
