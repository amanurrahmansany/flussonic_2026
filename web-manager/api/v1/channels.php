<?php
declare(strict_types=1);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(array $body, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    respond(['error'=>'Only GET is supported.'], 405);
}

require_once dirname(__DIR__,2).'/includes/api-key.php';
try {
    if (!hash_equals(catalogKey(), $_SERVER['HTTP_X_API_KEY'] ?? '')) {
        respond(['error'=>'Missing or invalid X-API-Key.'], 401);
    }
} catch (Throwable $e) {
    respond(['error'=>'API authentication unavailable.'], 503);
}

$filter = null;
if (isset($_GET['category_id'])) {
    $filter = filter_var($_GET['category_id'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if ($filter === false) respond(['error'=>'Expected a positive category_id.'], 400);
}

try {
    require dirname(__DIR__, 2).'/includes/channels.php';
    $scheme = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
    $base = $scheme.'://'.$_SERVER['HTTP_HOST'].rtrim(dirname($_SERVER['SCRIPT_NAME'],3),'/').'/';
    $groups = [];
    $items = [];
    foreach ($channels as [$name,$category,$initials,$style,$url,$logo,$id,$categoryId,$order,$categoryOrder]) {
        $categoryId = (int)$categoryId;
        if ($filter !== null && $filter !== $categoryId) continue;
        $groups[$categoryId] ??= [
            'id'=>$categoryId, 'name'=>$category, 'sort_order'=>(int)$categoryOrder,
            'channel_count'=>0
        ];
        $groups[$categoryId]['channel_count']++;
        if (str_starts_with((string)$logo,'logo.php?id=')) $logo=$base.$logo;
        $items[] = [
            'id'=>(int)$id, 'name'=>$name, 'category_id'=>$categoryId,
            'sort_order'=>(int)$order, 'logo_url'=>$logo ?: null,
            'logo_text'=>$initials, 'stream_url'=>$url ?: null,
            'has_stream'=>trim($url) !== ''
        ];
    }
    respond(['version'=>1, 'categories'=>array_values($groups), 'channels'=>$items]);
} catch (Throwable $e) {
    error_log('Channel catalog: '.$e->getMessage());
    respond(['error'=>'Channel catalog unavailable.'], 500);
}
