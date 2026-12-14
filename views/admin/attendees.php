<?php
defined('FORUM_APP') || exit;
?>
<div class="table-responsive"><table class="table align-middle">
<thead><tr><th>Attendee</th><th>Email</th><th>Phone</th><th>Attendance</th><th class="no-print">Update</th></tr></thead>
<tbody>
<?php foreach($active as $b): ?>
<tr><td><?=h($b['name'])?></td><td><?=h($b['email'])?></td><td><?=h($b['phone'])?></td><td><?=h($b['mark']??'Unmarked')?></td>
<td class="no-print">
<?php require __DIR__.'/attendance.php'; ?>
</td></tr>
<?php endforeach ?>
</tbody></table></div>
