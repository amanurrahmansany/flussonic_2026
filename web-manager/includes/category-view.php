<?php if (empty($admin)) exit; ?>
<section class="panel">
<h1><?= $id?'Edit':'Add' ?> Category</h1>
<p class="text-sm text-zinc-400 mt-2 mb-5">Lower serial numbers appear first in the viewer.</p>
<form method="post" class="grid sm:grid-cols-2 gap-4">
<?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>">
<label>Category Name *<input name="name" required maxlength="40" placeholder="Sports" value="<?= esc($row['name']) ?>"></label>
<label>Category Serial *<input name="position" type="number" required value="<?= esc($row['position']) ?>"></label>
<div class="flex gap-2"><button class="primary" name="action" value="save">Save Category</button><a href="?page=categories"><?= $id?'Cancel':'Clear' ?></a></div>
</form></section>
<section class="panel">
<h2 class="mb-3">Categories</h2>
<?php foreach ($categoryRows as $item): ?>
<div class="flex flex-wrap items-center gap-3 py-4 border-b border-white/10 last:border-0">
<span class="text-red-400">#<?= $item['position'] ?></span>
<div class="flex-1 min-w-0 break-words basis-32">
<strong><?= esc($item['name']) ?></strong>
<p class="text-xs text-zinc-400 mt-1"><?= $item['total'] ?> channels</p>
</div>
<form method="post" action="?page=categories" class="flex gap-2" onsubmit="return confirm('Delete this category?')">
<?= $csrf ?><input type="hidden" name="id" value="<?= $item['id'] ?>">
<a href="?page=categories&amp;edit=<?= $item['id'] ?>">Edit</a>
<button class="danger" name="action" value="delete">Delete</button>
</form></div>
<?php endforeach ?>
</section>
