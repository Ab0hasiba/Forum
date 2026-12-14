<?php
defined('FORUM_APP') || exit;
?>
<p><?=h($user['name'])?> · <?=h($user['email'])?></p>
<p>Reference <b><?=h($ticket['code'])?></b></p>
<button class="dark print">Print confirmation</button>
