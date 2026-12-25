<?php
function catalogKey(bool $rotate=false): string
{
    $store = new PDO('sqlite:'.__DIR__.'/../storage/api.sqlite');
    $store->exec('PRAGMA busy_timeout=3000');
    $store->exec('CREATE TABLE IF NOT EXISTS access_key (id INTEGER PRIMARY KEY, secret TEXT NOT NULL)');
    $read = fn() => $store->query('SELECT secret FROM access_key WHERE id=1')->fetchColumn();
    $key = $read();
    if (!$key || $rotate) {
        $sql = $rotate ? 'INSERT OR REPLACE' : 'INSERT OR IGNORE';
        $store->prepare($sql.' INTO access_key VALUES(1,?)')->execute(['sany_'.bin2hex(random_bytes(32))]);
        $key = $read();
    }
    if (!$key) throw new RuntimeException('Key unavailable');
    return $key;
}
