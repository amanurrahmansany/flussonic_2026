<?php
function channelVersion(array $row): string {
    return hash('sha256',serialize($row));
}

function uploadedLogo(PDO $db): ?string {
    $file=$_FILES['image'] ?? null;
    if (!$file || $file['error']===UPLOAD_ERR_NO_FILE) return null;
    if ($file['error']!==UPLOAD_ERR_OK || $file['size']>2097152 || !is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('Upload failed. Choose an image up to 2 MB.');
    }
    $info=@getimagesize($file['tmp_name']);
    if (!$info || !in_array($info['mime'],['image/png','image/jpeg','image/webp'],true)
        || max($info[0],$info[1])>2048 || min($info[0],$info[1])<1) {
        throw new InvalidArgumentException('Use PNG, JPEG or WebP up to 2048 x 2048.');
    }
    $data=file_get_contents($file['tmp_name']);
    if ($data===false) throw new InvalidArgumentException('Cannot read image.');
    $key=hash('sha256',$data);
    $db->exec('CREATE TABLE IF NOT EXISTS channel_images (key TEXT PRIMARY KEY, mime TEXT, data BLOB)');
    $insert=$db->prepare('INSERT OR IGNORE INTO channel_images VALUES(?,?,?)');
    $insert->bindValue(1,$key);
    $insert->bindValue(2,$info['mime']);
    $insert->bindValue(3,$data,PDO::PARAM_LOB);
    $insert->execute();
    return 'logo.php?id='.$key;
}
