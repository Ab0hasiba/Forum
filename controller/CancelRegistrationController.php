<?php
defined('FORUM_APP') || exit;
RegistrationsClass::cancel($store,$eid,$active);
redirectTo('?p=mine','Registration cancelled.');
