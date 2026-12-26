<?php require 'includes/channels.php'; require 'includes/header.php'; ?>
<main id="top" class="wrap mb-10">
<?php if (!$channels): ?><p class="py-10 text-center">No channels available.</p><?php else: ?>
<nav aria-label="Categories" class="flex gap-2.5 overflow-x-auto py-5 md:py-7">
<?php foreach($categories as $name=>$icon): ?>
<button class="pill" aria-pressed="<?= $name==='All Channels'?'true':'false' ?>"><?php icon($icon) ?><?= esc($name) ?></button>
<?php endforeach ?>
</nav>
<div class="grid gap-5 lg:gap-7 md:grid-cols-[265px_minmax(0,1fr)] lg:grid-cols-[310px_minmax(0,1fr)]">
<aside class="panel md:relative order-last md:order-first">
<div class="md:absolute inset-0 flex flex-col">
<div class="p-4 pb-2">
<h2 class="flex gap-2.5 items-center text-lg font-extrabold"><span class="text-red-500"><?php icon('list-video') ?></span>Channels <span id="count" class="rounded-md bg-white/10 text-xs text-zinc-300 px-2 py-1"></span></h2>
<div class="channel-search"><label class="flex items-center gap-2.5 rounded-xl px-3 h-11 bg-black/30 border border-white/10 text-zinc-400 focus-within:border-red-500"><?php icon('search') ?><input id="search" type="search" aria-label="Search channels" placeholder="Search channels..." class="bg-transparent outline-none text-sm w-full text-white"></label>
<button id="favorites" class="square" title="Favorites" aria-label="Show favorites" aria-pressed="false"><?php icon('heart') ?></button></div>
</div>
<div id="list" class="overflow-auto px-2.5 pb-3">
<?php foreach($channels as [$name,$category,$logo,$style,$url,$image,$channelId]): ?>
<?php if (($previous ?? null)!==$category): $previous=$category; ?>
<h3 class="group-title px-3 pt-3 pb-1 text-xs text-zinc-400"><?= esc($category) ?></h3>
<?php endif ?>
<button class="channel" data-id="<?= $channelId ?>" data-category="<?= esc($category) ?>" data-url="<?= esc($url) ?>">
<span class="logo <?= esc($style) ?>"><?php if ($image): ?><img src="<?= esc($image) ?>" alt="" class="w-10 h-10 object-contain rounded-lg"><?php else: ?><?= esc($logo) ?><?php endif ?></span><span><?= esc($name) ?></span><span class="signal" aria-hidden="true"><b></b><b></b><b></b><b></b></span>
</button>
<?php endforeach ?>
<p hidden id="empty" class="text-center p-5 text-sm text-zinc-400"></p>
</div></div></aside>
<section class="min-w-0">
<div id="screen" class="panel relative aspect-video bg-black">
<video playsinline class="w-full h-full" poster="assets/stadium.jpg"></video>
<div id="cover" class="absolute inset-0 flex items-center justify-center">
<span id="badge" class="absolute top-4 left-4 flex items-center gap-1.5 bg-red-600 text-xs font-extrabold tracking-wider px-2.5 py-1 rounded-md"><i class="rounded-full bg-white w-1.5 h-1.5"></i>LIVE</span>
<button id="play" aria-label="Play channel" class="rounded-full bg-red-600 hover:bg-red-500 p-4 md:p-6"><?php icon('play') ?></button>
<div hidden id="message" role="status" class="text-center bg-black/85 px-5 py-3 rounded-xl text-sm mx-5"><p></p><button class="mt-2 underline">Close</button></div>
<div class="absolute bottom-0 w-full p-4 md:p-6">
<div class="mb-3 h-[3px] bg-red-600 rounded-full relative"><i class="absolute right-0 -top-1 w-[11px] h-[11px] rounded-full bg-red-500"></i></div>
<div class="flex items-center gap-5"><button id="start" aria-label="Start playback"><?php icon('play') ?></button><button id="sound" aria-label="Mute" aria-pressed="false"><?php icon('volume-2') ?></button>
<button id="full" class="ml-auto" aria-label="Toggle fullscreen"><?php icon('maximize') ?></button></div></div>
</div></div>
<div class="flex items-center gap-3 md:gap-4 mt-5">
<div id="mark"></div>
<div><h1 class="font-extrabold text-lg lg:text-2xl"></h1><p id="category" class="text-zinc-400 text-sm"></p></div>
<button id="save" class="square ml-auto" aria-label="Add to favorites"><?php icon('heart') ?></button>
<button id="prev" class="square" aria-label="Previous channel"><?php icon('chevron-left') ?></button>
<button id="next" class="square" aria-label="Next channel"><?php icon('chevron-right') ?></button>
</div></section></div><?php endif ?></main>
<?php require 'includes/footer.php'; ?>
