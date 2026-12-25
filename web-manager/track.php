<?php
if ($_SERVER['REQUEST_METHOD']!=='POST' || ($_SERVER['HTTP_X_SANY'] ?? '')!=='viewer') {
    http_response_code(403);
    exit;
}
$visitor=$_POST['visitor'] ?? '';
$event=$_POST['event'] ?? '';
if (!is_string($visitor) || !preg_match('/^[a-f0-9]{32}$/D',$visitor) || !in_array($event,['visit','playing','error'],true)) {
    http_response_code(400);
    exit;
}
$db=new PDO('sqlite:'.__DIR__.'/storage/channels.sqlite');
$db->exec('PRAGMA busy_timeout=3000');
require __DIR__.'/includes/metrics.php';
$today=date('Y-m-d');
$visitor=hash('sha256',date('Y-m').$visitor);
$db->prepare('INSERT OR IGNORE INTO visits VALUES(?,?)')->execute([$today,$visitor]);
if ($event!=='visit') {
    $query=$db->prepare("INSERT OR REPLACE INTO playback(channel,visitor,last_seen,playing)
        SELECT id,?,?,? FROM channels WHERE enabled=1 AND url<>'' AND id=?");
    $query->execute([$visitor,time(),(int)($event==='playing'),(int)($_POST['channel'] ?? 0)]);
}
if ($event==='playing' && $query->rowCount()) {
    $db->prepare('INSERT OR IGNORE INTO watches VALUES(?,?,?)')->execute([$today,(int)$_POST['channel'],$visitor]);
}
if (random_int(1,100)===1) {
    $db->prepare('DELETE FROM watches WHERE day<?')->execute([date('Y-m-d',strtotime('-2 days'))]);
    $db->prepare('DELETE FROM visits WHERE day<?')->execute([date('Y-m-d',strtotime('-32 days'))]);
    $db->prepare('DELETE FROM playback WHERE last_seen<?')->execute([time()-86400]);
}
http_response_code(204);
