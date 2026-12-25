<?php
if (PHP_SAPI !== 'cli') exit;
$password = bin2hex(random_bytes(10));
$hash = password_hash($password, PASSWORD_DEFAULT);
if (file_put_contents(__DIR__.'/storage/password.php', "<?php return '$hash';", LOCK_EX)) echo $password;
