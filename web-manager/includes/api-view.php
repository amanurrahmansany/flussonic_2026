<?php if (empty($admin)) exit; ?>
<section class="panel space-y-5">
<h1>Developer API</h1>
<p class="text-sm text-zinc-400">Read-only access to enabled channels and categories. Share these details privately with your developer.</p>
<label>Channel API URL
<input id="endpoint" type="url" spellcheck="false" required>
</label>
<p id="hostHint" class="text-sm text-amber-400"></p>
<label>API key
<input id="apiKey" type="password" readonly autocomplete="off" value="<?= esc($apiKey) ?>">
</label>
<div class="flex gap-2 flex-wrap">
<button id="reveal">Show key</button>
<button id="copyKey">Copy key</button>
<button id="share" class="primary">Copy developer details</button>
</div>
<p role="status" id="result" class="text-sm text-zinc-300"></p>
<textarea hidden readonly id="manual" class="w-full bg-black p-3 text-sm rounded-lg" rows="8" aria-label="Developer details"></textarea>
</section>
<section class="panel space-y-5">
<h2>Integration guide</h2>
<pre id="guide" class="whitespace-pre-wrap break-all text-sm bg-black/40 rounded-xl p-4 text-zinc-300"></pre>
<p class="text-sm text-zinc-400">Use HTTPS in production. Keep the key on your app backend when possible. A key embedded in an APK can be extracted. Only send this header to the catalog API, never to stream or logo hosts.</p>
</section>
<form method="post" class="panel space-y-5" onsubmit="return confirm('Replace the key now? Apps using the old key will lose access immediately.')">
<?= $csrf ?>
<h2>Replace API key</h2>
<p class="text-sm text-zinc-400">This immediately invalidates the old key for every connected app. Share the new key after updating.</p>
<button class="danger" name="action" value="rotate">Regenerate key</button>
</form>
<script src="assets/developer.js"></script>
