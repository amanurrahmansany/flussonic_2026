<?php
function icon($name) {echo file_get_contents(__DIR__."/../assets/icons/$name.svg");}
function esc($s) {return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');}
?>
<!doctype html>
<html lang="en" class="<?= isset($admin)?'admin-page':'viewer' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= isset($admin) ? "Admin | " : "" ?>Dugdugi | Live </title>
<link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>">
</head>
<body class="min-h-screen flex flex-col bg-[#09090b] text-white">
<header class="border-b border-white/10 bg-[#101012]">
<div class="wrap flex items-center justify-between h-16 md:h-20">
<a href="./" class="flex items-center text-2xl md:text-[29px] font-extrabold tracking-tight"><span class="brand"><?php icon('tv-minimal-play') ?></span>Dugdugi<span class="text-red-500">LIVE</span></a>
<?php if (isset($admin)): ?><a class="pill" href="./">Open Viewer &#8599;</a><?php else: ?><div class="apk-links">
<span class="hidden sm:flex items-center gap-2.5 text-sm text-zinc-300"><i class="dot"></i>Live Streaming</span>
<?php foreach (['Mobile'=>['smartphone','dugdugiV2.apk'],'TV'=>['tv','dugdugitvV2.apk']] as $device=>[$symbol,$apk]): ?>
<a class="apk-link" href="/apk/<?= $apk ?>" download aria-label="Download <?= $device ?> APK">
<?php icon($symbol) ?><span><small>Download</small><?= $device ?> APK</span><?php icon('download') ?>
</a>
<?php endforeach ?>
</div><?php endif ?></div></header>