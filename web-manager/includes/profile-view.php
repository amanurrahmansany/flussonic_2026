<?php if (empty($admin)) exit; ?>
<form method="post" class="panel space-y-5">
<?= $csrf ?>
<h1>Admin Profile</h1>
<label>Username<input required name="username" autocomplete="username" value="<?= esc($login) ?>" maxlength="40"></label>
<label>Current password<input required type="password" name="current_password" autocomplete="current-password"></label>
<div class="border-t border-white/10 pt-5">
<h2>Change Password</h2>
<p class="text-zinc-400 text-sm mt-2">Use at least 12 characters. Leave both fields blank to keep your password.</p>
</div>
<div class="grid sm:grid-cols-2 gap-4">
<label>New password<input type="password" name="new_password" autocomplete="new-password" minlength="12"></label>
<label>Confirm new password<input type="password" name="confirm_password" autocomplete="new-password" minlength="12"></label>
</div>
<button class="primary" name="action" value="profile">Save Changes</button>
</form>
