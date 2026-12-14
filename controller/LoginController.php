<?php
defined('FORUM_APP') || exit;
ensure(!$user,'Sign out first.');
UsersClass::authenticate($store,'login',UsersClass::credentials(),$eid);
