<?php
session_name('sanyadmin');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict','cookie_secure'=>!empty($_SERVER['HTTPS']),'use_strict_mode'=>true]);
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
$file=__DIR__.'/storage/password.php';
$credentials=require $file;
[$login,$hash]=is_array($credentials) ? $credentials : ['admin',$credentials];
$auth=hash('sha256',$login.':'.$hash);
$admin = ($_SESSION['auth'] ?? null) === $auth;
$token = $_SESSION['token'] ??= bin2hex(random_bytes(32));
$page=$_GET['page'] ?? (isset($_GET['edit'])?'channels':'dashboard');
if (!$admin || !in_array($page,['dashboard','channels','categories','profile','api'],true)) $page='dashboard';
$categoryPage=$page==='categories';
function redirectAdmin($notice='') {
    $_SESSION['notice']=$notice;
    global $page;
    header('Location: admin.php?page='.$page,true,303);
    exit;
}
function validUrl($s) {
    return filter_var($s,FILTER_VALIDATE_URL) && in_array(parse_url($s,PHP_URL_SCHEME),['http','https'],true);
}
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
$error = '';
$post = $_SERVER['REQUEST_METHOD']==='POST';
if ($post && !hash_equals($token,(string)($_POST['token'] ?? ''))) {
    http_response_code(403);
    exit('Session expired. Reload the page.');
}
if ($post && !$admin) {
    if (password_verify($_POST['password'] ?? '',$hash) && ($_POST['username'] ?? '')===$login) {
        session_regenerate_id(true);
        $_SESSION=['auth'=>$auth];
        redirectAdmin();
    }
    usleep(500000);
    $error='Invalid username or password.';
}
if ($admin) {
    require __DIR__.'/includes/channels.php';
    $id=(int)($_POST['id'] ?? $_GET['edit'] ?? 0);
    if ($post) {
        $action=$_POST['action'] ?? '';
        if ($action==='logout') {
            $_SESSION=[];
            session_destroy();
            header('Location: admin.php',true,303);
            exit;
        }
    }
    if ($page==='api') {
        require_once __DIR__.'/includes/api-key.php';
        if ($post && $action==='rotate') {
            catalogKey(true);
            redirectAdmin('New key generated. The previous key is no longer valid.');
        }
        $apiKey=catalogKey();
    } elseif ($page==='profile') {
        if ($post && $action==='profile') require __DIR__.'/includes/profile-actions.php';
    } elseif ($page==='dashboard') {
        header('Refresh: 30');
    } elseif ($categoryPage) {
        require __DIR__."/includes/category-actions.php";
    } else {
        $row=['name'=>'','category'=>'','url'=>'','logo'=>'','position'=>0,'enabled'=>1];
        if ($id) {
            $query=$db->prepare('SELECT * FROM channels WHERE id=?');
            $query->execute([$id]);
            $row=$query->fetch(PDO::FETCH_ASSOC) ?: redirectAdmin('Channel not found.');
        }
        if ($post) {
            if ($action==='delete' && $id) {
                $db->prepare('DELETE FROM channels WHERE id=?')->execute([$id]);
                redirectAdmin('Channel deleted.');
            }
            if ($action==='save') {
                $demo = $id && $row['url']==='';
                $values=[];
                foreach (['name','category','url','logo','position','enabled'] as $key) {
                    $values[]=$row[$key]=trim((string)($_POST[$key] ?? ''));
                }
                if (!$row['name'] || !in_array($row['category'],array_column($categoryRows,'name'),true) ||
                    !in_array($row['enabled'],['0','1'],true) || filter_var($row['position'],FILTER_VALIDATE_INT)===false) {
                    $error='Check the name, category, order and status.';
                } elseif ((!$demo || $row['url']!=='') && !validUrl($row['url']) || ($row['logo']!=='' && !validUrl($row['logo']))) {
                    $error='Enter a valid HTTP or HTTPS URL.';
                } else {
                    try {
                        if ($id) {
                            $db->prepare('UPDATE channels SET name=?,category=?,url=?,logo=?,position=?,enabled=? WHERE id=?')->execute([...$values,$id]);
                        } else {
                            $db->prepare('INSERT INTO channels(name,category,url,logo,position,enabled) VALUES(?,?,?,?,?,?)')->execute($values);
                        }
                        redirectAdmin('Channel saved.');
                    } catch (PDOException $e) {
                        $error=$e->getCode()==='23000' ? 'Channel name already exists.' : 'Unable to save channel.';
                    }
                }
            }
        }
        $rows=$db->query('SELECT ch.*'.$channelOrder.$sort)->fetchAll(PDO::FETCH_ASSOC);
    }
}
require 'includes/header.php';
$csrf='<input type="hidden" name="token" value="'.$token.'">';
?>
<main id="top" class="wrap admin py-8 <?= $admin?'dashboard':'max-w-md my-auto' ?>">
<?php if ($admin): ?>
<aside class="menu panel">
<h2>Admin Panel</h2>
<a href="?page=dashboard" aria-current="<?= $page==='dashboard'?'page':'false' ?>"><?php icon('chart-column') ?>Dashboard</a>
<a href="?page=profile" aria-current="<?= $page==='profile'?'page':'false' ?>"><?php icon('user-round') ?>Admin Profile</a>
<a href="?page=channels" aria-current="<?= $page==='channels'?'page':'false' ?>"><?php icon('list-video') ?>Channels</a>
<a href="?page=categories" aria-current="<?= $categoryPage?'page':'false' ?>"><?php icon('layout-grid') ?>Categories</a>
<a href="?page=api" aria-current="<?= $page==='api'?'page':'false' ?>"><?php icon('key-round') ?>Developer API</a>
<a href="./"><?php icon('tv-minimal-play') ?>Open Viewer</a>
<form method="post" action="admin.php"><?= $csrf ?><button class="w-full" name="action" value="logout">Logout</button></form>
</aside>
<?php endif ?>
<div class="min-w-0 space-y-5">
<?php if ($error || $notice): ?><p role="alert" class="text-center <?= $error?'text-red-400':'text-green-400' ?>"><?= esc($error ?: $notice) ?></p><?php endif ?>
<?php if (!$admin): ?>
<form method="post" class="panel space-y-5">
<?= $csrf ?>
<div class="text-red-500 text-xs tracking-widest font-extrabold">SANYTV ADMIN</div>
<h1>Admin Login</h1>
<label>Username<input name="username" required autocomplete="username" placeholder="Enter username"></label>
<label>Password<input type="password" name="password" required autocomplete="current-password" placeholder="Enter password"></label>
<button class="primary w-full">Log in</button>
</form>
<?php elseif ($page==='api'): require 'includes/api-view.php'; ?>
<?php elseif ($page==='dashboard'): require 'includes/dashboard.php'; ?>
<?php elseif ($page==='profile'): require 'includes/profile-view.php'; ?>
<?php elseif ($categoryPage): require "includes/category-view.php"; else: ?>
<section class="panel">
<div class="flex justify-between items-center mb-6">
<h1><?= $id?'Edit':'Add' ?> Channel</h1>
</div>
<form method="post" class="grid sm:grid-cols-2 gap-4">
<?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>">
<label>Channel Name *<input name="name" required maxlength="70" placeholder="Star Jalsha" value="<?= esc($row['name']) ?>"></label>
<label>Category *<select name="category" required>
<option value="">Select category</option>
<?php foreach ($categoryRows as $cat): ?>
<option <?= $row['category']===$cat['name']?'selected':'' ?> value="<?= esc($cat['name']) ?>"><?= esc($cat['name']) ?></option>
<?php endforeach ?>
</select></label>
<label>Stream URL (M3U8 / MP4) <?= $id && !$row['url']?'':'*' ?><input name="url" type="url" <?= $id && !$row['url']?'':'required' ?> placeholder="https://example.com/index.m3u8" value="<?= esc($row['url']) ?>"></label>
<label>Logo URL (optional)<input name="logo" type="url" placeholder="https://example.com/logo.png" value="<?= esc($row['logo']) ?>"></label>
<label>Channel Serial (within category)<input name="position" type="number" required value="<?= esc($row['position']) ?>"></label>
<label>Status<select name="enabled"><option value="1">Enabled</option><option value="0" <?= !$row['enabled']?'selected':'' ?>>Disabled</option></select></label>
<div class="flex gap-2 mt-1"><button class="primary" name="action" value="save">Save Channel</button><a href="?page=channels"><?= $id?'Cancel':'Clear' ?></a></div>
</form></section>
<section class="panel">
<div class="flex justify-between items-center mb-3"><h2>Channels</h2><span class="text-sm text-zinc-400"><?= count($rows) ?> channels</span></div>
<?php foreach($rows as $item): ?>
<div class="flex flex-wrap items-center justify-between gap-3 py-4 border-b border-white/10 last:border-0">
<div class="min-w-0 flex-1 basis-48 break-words">
<strong><?= esc($item['name']) ?></strong>
<?php if (!$item['enabled']): ?><small class="text-red-400">Disabled</small><?php endif ?>
<p class="text-xs text-zinc-400 mt-1">#<?= $item['position'] ?> &middot; <?= esc($item['category']) ?> &middot; <?= esc($item['url'] ?: 'No stream configured') ?></p></div>
<form method="post" action="?page=channels" class="flex gap-2" onsubmit="return confirm('Delete this channel permanently?')">
<?= $csrf ?><input type="hidden" name="id" value="<?= $item['id'] ?>">
<a href="?page=channels&amp;edit=<?= $item['id'] ?>">Edit</a><button class="danger" name="action" value="delete">Delete</button></form>
</div>
<?php endforeach ?>
</section>
<?php endif ?>
</div></main>
<?php require 'includes/footer.php'; ?>
