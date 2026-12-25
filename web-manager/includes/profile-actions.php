<?php
if (empty($admin)) exit;
$current = (string)($_POST['current_password'] ?? '');
$new = (string)($_POST['new_password'] ?? '');
$username = trim((string)($_POST['username'] ?? ''));
if (!password_verify($current,$hash)) {
    $error='Current password is incorrect.';
} elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/D',$username)) {
    $error='Use 3 to 40 letters, digits, dots, underscores or hyphens.';
} elseif ($new !== ($_POST['confirm_password'] ?? '')) {
    $error='New passwords do not match.';
} elseif ($new!=='' && (strlen($new)<12 || strlen($new)>72 || str_contains($new,"\0"))) {
    $error='Choose a password between 12 and 72 bytes.';
} elseif ($username===$login && $new==='') {
    $error='Change your username or enter a new password.';
} else {
    $newHash=$new==='' ? $hash : password_hash($new,PASSWORD_DEFAULT);
    $contents='<?php return '.var_export([$username,$newHash],true).';';
    $tmp=$file.'.'.bin2hex(random_bytes(8)).'.php';
    if (file_put_contents($tmp,$contents,LOCK_EX)===strlen($contents) && rename($tmp,$file)) {
        if (function_exists('opcache_invalidate')) opcache_invalidate($file,true);
        session_regenerate_id(true);
        $_SESSION=['auth'=>hash('sha256',$username.':'.$newHash)];
        redirectAdmin('Profile updated.');
    }
    $error='Could not save your profile. Check storage permissions.';
}
