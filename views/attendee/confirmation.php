<?php
defined('FORUM_APP') || exit;
?>
<p><?=h($user['name'])?> · <?=h($user['email'])?></p>
<p>Reference <b><?=h($ticket['code'])?></b></p>
<p class="no-print"><?=$remaining?> of <?=$event['capacity']?> seats available</p>
<button class="dark print">Print confirmation</button>
