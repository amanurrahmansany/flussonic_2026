# SanyTV Android catalog
GET /sany-tv/api/v1/channels.php
GET /sany-tv/api/v1/channels.php?category_id=1

Read-only JSON. Send X-API-Key in the request header. Get the key from Admin > Developer API. Missing or invalid keys return HTTP 401. Use HTTPS in production. Keep the key on an app backend where possible. Never send it to stream or logo hosts. Use your server host instead of localhost on a phone.
Refresh on app launch or manual refresh. Replace the catalog on success.
Preserve array order for category and channel serials.

- version is 1.
- categories contains id, name, sort_order and channel_count. Empty groups are omitted.
- channels contains id, name, category_id, sort_order, logo_url, logo_text, stream_url and has_stream.
- Join channels.category_id to categories.id. IDs and serials are integers.
- Display logo_text if logo_url is null. If has_stream is false, stream_url is null.
- has_stream means configured, not verified online. Pass the original URL to the player unchanged.
- For a playable-only list, filter on has_stream. The phone must be able to reach the stream host.
- An empty match returns HTTP 200 with empty arrays. Invalid category_id returns 400, unsupported method 405, server error 500. Errors have an error string.
