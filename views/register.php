<?php
defined('FORUM_APP') || exit;
?>
<?php $signup=true; ?>
<section class="panel narrow">
<h2><?=$signup?'Create account':'Sign in'?></h2>
<form method="post" class="stack">
<?php token($page); ?>
<label>Full name<input name="name" required maxlength="100"></label>
<label>Phone (optional)<input type="tel" name="phone" autocomplete="tel" maxlength="25" minlength="5"></label>
<label>Email<input type="email" name="email" autocomplete="username" required></label>
<label>Password<input type="password" name="password" autocomplete="<?=$signup?'new-password':'current-password'?>" required <?=$signup?'minlength="8" placeholder="At least 8 characters"':''?>></label>
<button class="primary"><?=$signup?'Create account':'Sign in'?></button>
<a href="?p=<?=$signup?'login':'signup'?>&id=<?=$eid?><?=isset($_GET['next'])?'&next=mine':''?>"><?=$signup?'Already registered? Sign in':'New to Forum? Create an account'?></a>
<?php if($demo && !$signup): ?>
<small>Demo password <b>ForumDemo1</b><br>Use attendee@forum.test or admin@forum.test</small>
<?php elseif ($demo): ?><small>Demo account for this session only. Use sample details.</small><?php endif ?>
</form></section>
