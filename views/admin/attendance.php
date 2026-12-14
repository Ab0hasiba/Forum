<?php
defined('FORUM_APP') || exit;
?>
<?php if(strtotime($event['starts'])<=time() && $event['status']==='Published'): ?>
<form method="post" class="actions"><?php token('mark') ?><input type="hidden" name="rid" value="<?=$b['id']?>">
<button class="soft" name="mark" value="Present">Present</button><button class="soft" name="mark" value="Absent">Absent</button></form>
<?php else: ?>Closed<?php endif ?>
