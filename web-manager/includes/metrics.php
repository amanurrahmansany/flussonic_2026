<?php
date_default_timezone_set('Asia/Dhaka');
$db->exec('CREATE TABLE IF NOT EXISTS visits (
    day TEXT, visitor TEXT, PRIMARY KEY(day,visitor)
);
CREATE TABLE IF NOT EXISTS watches (day TEXT, channel INTEGER, visitor TEXT, PRIMARY KEY(day,channel,visitor));
CREATE TABLE IF NOT EXISTS playback (
    channel INTEGER, visitor TEXT, last_seen INTEGER, playing INTEGER,
    PRIMARY KEY(channel,visitor)
);
CREATE INDEX IF NOT EXISTS recent_playback ON playback(last_seen);
CREATE INDEX IF NOT EXISTS latest_channel ON playback(channel,last_seen);
CREATE TRIGGER IF NOT EXISTS clear_playback AFTER UPDATE OF url ON channels
WHEN OLD.url<>NEW.url BEGIN DELETE FROM playback WHERE channel=NEW.id; END;
CREATE TRIGGER IF NOT EXISTS remove_playback AFTER DELETE ON channels
BEGIN DELETE FROM playback WHERE channel=OLD.id; END;');
