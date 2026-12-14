<?php
defined('FORUM_APP') || exit;
AttendanceClass::record($store,$active,$event,(int)field('rid'),field('mark'));
redirectTo('?p=report&id='.$eid,'Attendance saved.');
