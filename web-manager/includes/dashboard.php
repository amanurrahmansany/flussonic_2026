<?php
if (empty($admin)) exit;
require __DIR__.'/metrics.php';
$now=time();
$days=[];
for ($i=6;$i>=0;$i--) $days[date('Y-m-d',strtotime("-$i days"))]=0;
$daily=$db->prepare('SELECT day,COUNT(*) FROM visits WHERE day>=? GROUP BY day');
$daily->execute([array_key_first($days)]);
$days=array_replace($days,$daily->fetchAll(PDO::FETCH_KEY_PAIR));
$monthly=$db->prepare('SELECT COUNT(DISTINCT visitor) FROM visits WHERE day>=?');
$monthly->execute([date('Y-m-01')]);
$active=$db->prepare('SELECT COUNT(DISTINCT visitor) FROM playback p JOIN channels c ON c.id=p.channel
    WHERE c.enabled=1 AND p.playing=1 AND p.last_seen>=?');
$active->execute([$now-45]);
$health=$db->prepare('SELECT (SELECT playing FROM playback p WHERE p.channel=c.id AND last_seen>=?
    ORDER BY last_seen DESC LIMIT 1) AS state FROM channels c WHERE enabled=1');
$health->execute([$now-900]);
$states=$health->fetchAll(PDO::FETCH_COLUMN);
$online=count(array_keys($states,1,true));
$offline=count(array_keys($states,0,true));
$popular=$db->prepare('SELECT c.name,COUNT(*) AS viewers FROM watches w JOIN channels c ON c.id=w.channel
    WHERE day=? GROUP BY c.id ORDER BY viewers DESC,c.name LIMIT 5');
$popular->execute([date('Y-m-d')]);
$top=$popular->fetchAll(PDO::FETCH_ASSOC);
$cards=[
    'Total channels'=>[$db->query('SELECT COUNT(*) FROM channels')->fetchColumn(),'list-video'],
    'Categories'=>[count($categoryRows),'layout-grid'],
    'Watching now'=>[$active->fetchColumn(),'tv-minimal-play'],
    'Visitors today'=>[$days[date('Y-m-d')],'user-round'],
    'Yesterday'=>[$days[date('Y-m-d',strtotime('yesterday'))],'user-round'],
    'This month'=>[$monthly->fetchColumn(),'chart-column']
];
?>
<div class="flex flex-wrap items-center justify-between gap-2">
<h1>Dashboard</h1>
<span class="text-xs text-zinc-400">Updated <?= date('H:i:s') ?> Dhaka &middot; Refreshes every 30s</span>
</div>
<div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
<?php foreach ($cards as $label=>[$value,$symbol]): ?>
<section class="panel">
<div class="flex justify-between gap-1 text-zinc-400 text-sm"><?= $label ?><span class="text-red-400"><?php icon($symbol) ?></span></div>
<div class="mt-3 text-3xl font-extrabold"><?= number_format($value) ?></div>
</section>
<?php endforeach ?>
</div>
<div class="grid lg:grid-cols-2 gap-5">
<section class="panel">
<h2>Visitors</h2>
<p class="text-sm text-zinc-400 mt-1">Unique browsers over the last 7 days</p>
<div class="flex gap-2 mt-6">
<?php foreach ($days as $date=>$n): ?>
<div class="flex-1 text-center text-xs">
<div class="h-36 flex flex-col justify-end items-center gap-2">
<span><?= $n ?></span>
<div class="bg-red-500 rounded-t-md w-3/4" style="height:<?= max(2,round(115*$n/max(1,max($days)))) ?>px"></div>
</div>
<div class="pt-2 text-zinc-400 border-t border-white/10"><?= date('D',strtotime($date)) ?></div>
</div>
<?php endforeach ?>
</div></section>
<section class="panel">
<h2>Most watched</h2>
<p class="text-sm text-zinc-400 mt-1 mb-4">Unique viewers today</p>
<?php if (!$top): ?><p class="text-zinc-400 py-8 text-sm">No playback recorded today.</p><?php endif ?>
<?php foreach($top as $rank=>$item): ?>
<div class="flex gap-3 text-sm py-2"><span class="text-red-400"><?= $rank+1 ?></span><span class="break-all"><?= esc($item['name']) ?></span><strong class="ml-auto"><?= $item['viewers'] ?></strong></div>
<?php endforeach ?>
</section></div>
<section class="panel">
<h2>Channel status</h2>
<div class="flex gap-5 flex-wrap my-4">
<span class="text-green-400"><?= $online ?> Online</span>
<span class="text-red-400"><?= $offline ?> Offline</span>
<span class="text-zinc-400"><?= count($states)-$online-$offline ?> Unknown</span>
</div>
<p class="text-zinc-400 text-xs leading-5">Enabled channels only. Status reflects the latest playback or error reported in the last 15 minutes. Viewer network issues can affect results. Watching now counts browsers reporting playback within 45 seconds.</p>
</section>
