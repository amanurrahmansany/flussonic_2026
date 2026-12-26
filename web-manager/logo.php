<?php
$id=$_GET['id'] ?? '';
if (!is_string($id) || !preg_match('/^[a-f0-9]{64}$/D',$id)) {
    http_response_code(404);
    exit;
}
$db=new PDO('sqlite:'.__DIR__.'/storage/channels.sqlite');
$query=$db->prepare("SELECT mime,data FROM channel_images WHERE key=? AND EXISTS (SELECT 1 FROM channels WHERE logo=?)");
$query->execute([$id,'logo.php?id='.$id]);
$image=$query->fetch(PDO::FETCH_ASSOC);
if (!$image) {
    http_response_code(404);
    exit;
}
header('Content-Type: '.$image['mime']);
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cache-Control: public, max-age=86400');
echo $image['data'];
