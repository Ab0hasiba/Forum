<?php
defined('FORUM_APP') || exit;
?>
<h2>My registrations</h2>
<?php if(!$bookings): ?><p>You haven’t registered for any events yet.</p><a class="primary" href="./">Discover events</a><?php endif ?>
<?php require __DIR__.'/my_registrations.php'; ?>
