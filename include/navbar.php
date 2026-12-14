<?php
defined('FORUM_APP') || exit;
?>
<header><nav class="wrap">
<a class="logo" href="./"><i></i>Forum</a>
<div class="links">
<a class="<?= $page==='home'?'selected':'' ?>" href="./">Discover</a>
<?php if($admin): ?><a class="<?=in_array($page,['admin','report','edit'])?'selected':''?>" href="?p=admin">Dashboard</a>
<?php else: ?><a class="<?=in_array($page,['mine','ticket'])?'selected':''?>" href="<?= $user?'?p=mine':'?p=login&next=mine' ?>">My registrations</a><?php endif ?>
</div>
<div class="account">
<?php if($user): ?>
<span><?=h($user['name'])?></span>
<form method="post"><?php token('logout') ?><button class="soft">Sign out</button></form>
<?php else: ?>
<a href="?p=login">Sign in</a><a class="dark" href="?p=signup">Create account</a>
<?php endif ?>
</div>
</nav></header>
<main class="wrap">
<?php if($message): ?><div role="status" class="alert alert-light border"><?=h($message)?></div><?php endif ?>
