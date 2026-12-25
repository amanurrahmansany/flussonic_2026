<?php
// Name, category, logo text, logo style, HLS or MP4 URL
$channels = [
 ['Fox Sports','Sports','FOX','fox',''],
 ['ESPN','Sports','ESPN','espn',''],
 ['beIN Sports 1','Sports','beIN','bein',''],
 ['Star Sports 1','Sports','★','star',''],
 ['T Sports','Sports','T','ts',''],
 ['Zee Bangla','Entertainment','ZEE','zee',''],
 ['Star Jalsha','Entertainment','★','jalsha',''],
 ['Cartoon Network','Kids','CN','cn',''],
 ['MTV','Music','MTV','mtv',''],
 ['BBC News','News','BBC','bbc',''],
 ['Sony Sports','Sports','SONY','sony',''],
 ['Zoom','Music','zoom','zoom','']
];
$categories=['All Channels'=>'layout-grid','Sports'=>'trophy','Entertainment'=>'clapperboard','News'=>'newspaper','Kids'=>'baby','Music'=>'music'];
$db = new PDO('sqlite:'.__DIR__.'/../storage/channels.sqlite');
$db->exec('PRAGMA busy_timeout=5000');
if (!$db->query('PRAGMA user_version')->fetchColumn()) {
    $db->exec('BEGIN IMMEDIATE');
    if (!$db->query('PRAGMA user_version')->fetchColumn()) {
        $db->exec("CREATE TABLE channels (
            id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT UNIQUE COLLATE NOCASE,
            category TEXT, initials TEXT DEFAULT 'TV', style TEXT DEFAULT '',
            url TEXT, logo TEXT DEFAULT '', position INTEGER, enabled INTEGER
        )");
        $seed = $db->prepare('INSERT INTO channels(name,category,initials,style,url,position,enabled) VALUES(?,?,?,?,?,?,1)');
        foreach ($channels as $i=>$row) $seed->execute([...$row,$i+1]);
        $db->exec('PRAGMA user_version=1');
    }
    $db->exec('COMMIT');
}
if ($db->query('PRAGMA user_version')->fetchColumn() < 2) {
    $db->exec('BEGIN IMMEDIATE');
    if ($db->query('PRAGMA user_version')->fetchColumn() < 2) {
        $db->exec('CREATE TABLE categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE COLLATE NOCASE,
            position INTEGER NOT NULL, icon TEXT
        )');
        $insert = $db->prepare('INSERT OR IGNORE INTO categories(name,position,icon) VALUES(?,?,?)');
        $order = 0;
        foreach (array_slice($categories,1) as $name=>$icon) $insert->execute([$name,++$order,$icon]);
        foreach ($db->query('SELECT DISTINCT category FROM channels') as $item) {
            $insert->execute([$item['category'],++$order,'tv-minimal-play']);
        }
        $db->exec("UPDATE channels SET category=(SELECT name FROM categories WHERE name=channels.category);
            CREATE TRIGGER category_rename AFTER UPDATE OF name ON categories BEGIN
                UPDATE channels SET category=NEW.name WHERE category=OLD.name;
            END;
            CREATE TRIGGER check_category_insert BEFORE INSERT ON channels
            WHEN NOT EXISTS (SELECT 1 FROM categories WHERE name COLLATE BINARY=NEW.category)
            BEGIN SELECT RAISE(ABORT,'Invalid category'); END;
            CREATE TRIGGER check_category_update BEFORE UPDATE OF category ON channels
            WHEN NOT EXISTS (SELECT 1 FROM categories WHERE name COLLATE BINARY=NEW.category)
            BEGIN SELECT RAISE(ABORT,'Invalid category'); END;
            PRAGMA user_version=2");
    }
    $db->exec('COMMIT');
}
$categoryRows = $db->query('SELECT c.*, (SELECT COUNT(*) FROM channels WHERE category=c.name) AS total
    FROM categories c ORDER BY c.position,c.id')->fetchAll(PDO::FETCH_ASSOC);
$channelOrder = ' FROM channels ch JOIN categories c ON c.name=ch.category ';
$sort = ' ORDER BY c.position,c.id,ch.position,ch.id';
$channels = $db->query('SELECT ch.name,category,initials,style,url,logo,ch.id,c.id,ch.position,c.position'.$channelOrder.'WHERE enabled=1'.$sort)->fetchAll(PDO::FETCH_NUM);
$categories = ['All Channels'=>'layout-grid'];
foreach ($categoryRows as $cat) $categories[$cat['name']] = $cat['icon'] ?: 'tv-minimal-play';
