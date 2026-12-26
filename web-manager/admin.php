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
        require __DIR__.'/includes/channel-logo.php';
        $settings=['name'=>'Name','category'=>'Category','url'=>'Stream URL','logo'=>'Logo','initials'=>'Logo Text','position'=>'Serial','enabled'=>'Status'];
        $field=$id && is_string($_GET['field'] ?? null) && isset($settings[$_GET['field']]) ? $_GET['field'] : '';
        $show=static fn($key)=>$field==='' || $field===$key;
        if ($post) $db->exec('BEGIN IMMEDIATE');
        $row=['name'=>'','category'=>'','url'=>'','logo'=>'','position'=>0,'enabled'=>1];
        if ($id) {
            $query=$db->prepare('SELECT * FROM channels WHERE id=?');
            $query->execute([$id]);
            $row=$query->fetch(PDO::FETCH_ASSOC) ?: redirectAdmin('Channel not found.');
        }
        if ($post) {
            if ($id && !hash_equals(channelVersion($row),(string)($_POST['version'] ?? ''))) {
                redirectAdmin('Channel changed elsewhere. Open Edit again to see the latest settings.');
            }
            if ($action==='delete' && $id) {
                $db->prepare('DELETE FROM channels WHERE id=?')->execute([$id]);
                $db->exec('COMMIT'); redirectAdmin('Channel deleted.');
            }
            if ($action==='save') {
                $demo = $id && $row['url']==='';
                $original=$row;
                if ($field!=='') {
                    foreach ($settings as $key=>$label) {
                        if ($key!==$field) $_POST[$key]=$row[$key];
                    }
                    if ($field!=='logo') {
                        unset($_FILES['image'],$_POST['remove_logo']);
                        if (str_starts_with((string)$row['logo'],'logo.php?id=')) $_POST['logo']='';
                    }
                }
                $local=str_starts_with((string)$row['logo'],'logo.php?id=');
                $values=[];
                foreach (['name','category','url','logo','position','enabled'] as $key) {
                    $values[]=$row[$key]=trim((string)($_POST[$key] ?? ''));
                }
                $initials=trim((string)($_POST['initials'] ?? ''));
                if ($initials==='' || ($id && $original['name']!==$row['name'] && $initials===$original['initials'])) {
                    $initials=mb_strtoupper(mb_substr($row['name'],0,3));
                }
                if (!$row['name'] || !in_array($row['category'],array_column($categoryRows,'name'),true) ||
                    !in_array($row['enabled'],['0','1'],true) || filter_var($row['position'],FILTER_VALIDATE_INT)===false) {
                    $error='Check the name, category, order and status.';
                } elseif ((!$demo || $row['url']!=='') && !validUrl($row['url']) || ($row['logo']!=='' && !validUrl($row['logo']))) {
                    $error='Enter a valid HTTP or HTTPS URL.';
                } else {
                    try {
                        $image=uploadedLogo($db);
                        $values[3]=$image ?? ($row['logo'] ?: ($local && !isset($_POST['remove_logo']) ? $original['logo'] : ''));
                        $values[]=mb_substr($initials,0,12);
                        if ($field!=='') {
                            // Only column names from the settings allowlist reach this query.
                            $value=match($field) {
                                'logo'=>$values[3],
                                'initials'=>end($values),
                                default=>$row[$field],
                            };
                            $db->prepare("UPDATE channels SET $field=? WHERE id=?")->execute([$value,$id]);
                        } elseif ($id) {
                            $db->prepare('UPDATE channels SET name=?,category=?,url=?,logo=?,position=?,enabled=?,initials=? WHERE id=?')->execute([...$values,$id]);
                        } else {
                            $db->prepare('INSERT INTO channels(name,category,url,logo,position,enabled,initials) VALUES(?,?,?,?,?,?,?)')->execute($values);
                        }
                        $db->exec('COMMIT');
                        redirectAdmin('Channel saved.');
                    } catch (InvalidArgumentException $e) {
                        $error=$e->getMessage();
                    } catch (PDOException $e) {
                        $error=$e->getCode()==='23000' ? 'Channel name already exists.' : 'Unable to save channel.';
                    }
                }
            }
        }
        if ($post) {
            $db->exec('ROLLBACK');
            if (!empty($local) && !$row['logo']) $row['logo']=$original['logo'];
        }
        $rows=$db->query('SELECT ch.*'.$channelOrder.' ORDER BY ch.name COLLATE NOCASE, ch.id')->fetchAll(PDO::FETCH_ASSOC);
        $editing=$id || isset($_GET['add']) || ($post && $action==='save');
        $catalogVersion=channelVersion([$rows,$categoryRows]);
        if (!$post && isset($_GET['revision'])) {
            header('Content-Type: text/plain');
            exit($catalogVersion);
        }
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
<?php if ($editing): ?>
<section class="panel">
<div class="flex justify-between items-center mb-6">
<h1><?= $field ? esc($settings[$field].' - '.$row['name']) : ($id?'Edit Channel':'Add Channel') ?></h1>
<a href="?page=channels">Channel List</a>
</div>
<form id="channel-entry" method="post" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4">
<input type="hidden" name="version" value="<?= channelVersion($original ?? $row) ?>">
<?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>">
<?php if ($show('name')): ?><label>Channel Name *<input name="name" required maxlength="70" placeholder="Star Jalsha" value="<?= esc($row['name']) ?>"></label><?php endif ?>
<?php if ($show('category')): ?><label>Category *<select name="category" required>
<option value="">Select category</option>
<?php foreach ($categoryRows as $cat): ?>
<option <?= $row['category']===$cat['name']?'selected':'' ?> value="<?= esc($cat['name']) ?>"><?= esc($cat['name']) ?></option>
<?php endforeach ?>
</select></label><?php endif ?>
<?php if ($show('url')): ?><label>Stream URL (M3U8 / MP4) <?= $id && !$row['url']?'':'*' ?><input name="url" type="url" <?= $id && !$row['url']?'':'required' ?> placeholder="https://example.com/index.m3u8" value="<?= esc($row['url']) ?>"></label><?php endif ?>
<?php if ($show('logo')): ?><label>Logo URL<input id="logo-url" name="logo" type="url" placeholder="https://example.com/logo.png" value="<?= esc(str_starts_with((string)$row['logo'],'logo.php?id=')?'':$row['logo']) ?>"></label><?php endif ?>
<?php if ($show('logo')): ?><label>Upload logo (PNG, JPEG, WebP, max 2 MB)<input type="file" name="image" id="logo-file" accept="image/png,image/jpeg,image/webp"></label><?php endif ?>
<?php if ($show('initials')): ?><label>Fallback logo text<input name="initials" maxlength="12" placeholder="Auto from name" value="<?= esc($initials ?? $row['initials'] ?? '') ?>"></label><?php endif ?>
<?php if ($show('logo')): ?><div class="flex items-center gap-3">
<img id="logo-preview" class="w-10 h-10 object-contain rounded-lg" alt="Logo" <?= $row['logo']?'src="'.esc($row['logo']).'"':'hidden' ?>>
<label><input style="width:auto" type="checkbox" name="remove_logo" id="remove-logo"> Remove logo</label>
</div>
<script>
{
 const url=document.querySelector('#logo-url'), file=document.querySelector('#logo-file');
 const preview=document.querySelector('#logo-preview'), remove=document.querySelector('#remove-logo');
 const saved=preview.getAttribute('src') || '';
 let blob;
 function update() {
   if(blob) URL.revokeObjectURL(blob);
   blob=file.files.length ? URL.createObjectURL(file.files[0]) : '';
   const src=blob || url.value || (!remove.checked && saved.startsWith('logo.php?id=') ? saved : '');
   preview.hidden=!src;
   if(src) preview.src=src;
   else preview.removeAttribute('src');
 }
 file.onchange=()=>{if(file.files.length){url.value='';remove.checked=false;} update()};
 url.oninput=()=>{file.value='';remove.checked=false;update()};
 remove.onchange=()=>{file.value='';url.value=remove.checked?'':url.defaultValue;update()};
}
</script><?php endif ?><p id="channel-warning" hidden role="alert">Channel settings changed elsewhere. <a href="">Reload latest settings (discard edits)</a></p><?php if ($show('position')): ?><label>Channel Serial (within category)<input name="position" type="number" required value="<?= esc($row['position']) ?>"></label><?php endif ?>
<?php if ($show('enabled')): ?><label>Status<select name="enabled"><option value="1">Enabled</option><option value="0" <?= !$row['enabled']?'selected':'' ?>>Disabled</option></select></label><?php endif ?>
<div class="flex gap-2 mt-1"><button class="primary" name="action" value="save">Save <?= $field ? esc($settings[$field]) : 'Channel' ?></button><a href="?page=channels">Cancel</a></div>
</form></section>
<?php else: ?>
<section class="panel">
<div class="flex flex-wrap justify-between items-center gap-3 mb-3">
<div><h1>Channel List</h1><span class="text-sm text-zinc-400"><?= count($rows) ?> channels &middot; A-Z</span></div>
<a class="primary" href="?page=channels&amp;add=1">+ Add Channel</a>
</div>
<?php if (!$rows): ?><p>No channels yet. Add your first channel to get started.</p><?php endif ?>
<?php foreach($rows as $item): ?>
<div class="flex flex-wrap items-center justify-between gap-3 py-4 border-b border-white/10 last:border-0">
<div class="min-w-0 flex-1 break-words" style="flex-basis:16rem">
<?php if ($item['logo']): ?><img class="w-10 h-10 object-contain rounded-lg" loading="lazy" src="<?= esc($item['logo']) ?>" alt=""><?php endif ?>
<strong><?= esc($item['name']) ?></strong>
<?php if (!$item['enabled']): ?><small class="text-red-400">Disabled</small><?php endif ?>
<p class="text-xs text-zinc-400 mt-1">#<?= $item['position'] ?> &middot; <?= esc($item['category']) ?> &middot; <?= esc($item['url'] ?: 'No stream configured') ?></p></div>
<form method="post" action="?page=channels" class="flex gap-2" style="flex-wrap:wrap;max-width:100%" onsubmit="return confirm('Delete this channel permanently?')">
<?= $csrf ?><input type="hidden" name="id" value="<?= $item['id'] ?>">
<input type="hidden" name="version" value="<?= channelVersion($item) ?>">
<?php foreach ($settings as $key=>$label): ?>
<a href="?page=channels&amp;edit=<?= $item['id'] ?>&amp;field=<?= $key ?>"><?= esc($label) ?></a>
<?php endforeach ?>
<a class="primary" href="?page=channels&amp;edit=<?= $item['id'] ?>">Edit</a><button class="danger" name="action" value="delete">Delete</button></form>
</div>
<?php endforeach ?>
</section>
<?php endif ?>
<?php endif ?>
<?php if ($admin && $page==='channels'): ?>
<script>
{
 const form=document.querySelector('#channel-entry');
 let dirty=<?= $post?'true':'false' ?>;
 form?.addEventListener('input',()=>dirty=true);
 const revision='<?= $catalogVersion ?>';
 async function checkCatalog(){
   try {
     if(document.hidden) return;
     const result=await fetch('?page=channels&revision=1',{cache:'no-store'});
     const current=await result.text();
     if(!/^[a-f0-9]{64}$/.test(current) || current===revision) return;
     if(!dirty) location.reload();
     else document.querySelector('#channel-warning').hidden=false;
   } catch {}
 }
 setInterval(checkCatalog,15000);
 window.addEventListener('focus',checkCatalog);
}
</script>
<?php endif ?>
</div></main>
<?php require 'includes/footer.php'; ?>
