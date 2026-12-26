<footer class="mt-auto border-t border-white/10 text-zinc-500 text-base">
<div class="wrap flex justify-between py-6"><span>© <?= date('Y') ?> Developed by <a href="https://amanurrahmansany.github.io/Port/" target="_blank" rel="noopener noreferrer"style="color: red;">AR-Sany</a></span><a href="#top">Back to top ↑</a></div>
</footer>
<?php if (!isset($admin)): ?><script src="assets/metrics.js"></script><?php endif ?>
<?php if (!isset($admin) && $channels): ?>
<script src="assets/hls.min.js"></script>
<script src="assets/app.js?v=<?= filemtime(__DIR__.'/../assets/app.js') ?>"></script>
<?php endif ?></body></html>
