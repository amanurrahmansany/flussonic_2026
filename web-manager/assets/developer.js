const field = id => document.getElementById(id);
const endpoint = field('endpoint');
const secret = field('apiKey');
const manual = field('manual');
const result = field('result');
const local = new URL('api/v1/channels.php', location.href);
endpoint.value = local.href;
function guide(key) {
    return [
        'SanyTV | Channel API v1',
        'GET ' + endpoint.value,
        'X-API-Key: ' + key,
        'Accept: application/json',
        '',
        'Optional filter: ?category_id=1 (use an actual category ID)',
        'Response: { version, categories[], channels[] }',
        'Category: id, name, sort_order, channel_count',
        'Channel: id, name, category_id, sort_order, logo_url, logo_text, stream_url, has_stream',
        'Match category_id to categories.id. Preserve array order.',
        'Use logo_text for missing logos. Skip playback when has_stream is false.',
        '401 = missing or invalid key. 400 = invalid category ID.',
        'Keep the key private. Do not forward it to media hosts.'
    ].join('\n');
}
function preview() {
    manual.hidden = true;
    manual.value = result.textContent = '';
    field('guide').textContent = guide('<API_KEY>');
    let url;
    try { url = new URL(endpoint.value); } catch {}
    const valid = url && /^https?:$/.test(url.protocol) && !url.search && !url.hash &&
        !url.username && !url.password && url.pathname.endsWith('/api/v1/channels.php');
    field('share').disabled = !valid;
    field('hostHint').textContent = !valid ? 'Enter a valid channel API URL.' :
        ['localhost','127.0.0.1','[::1]'].includes(url.hostname)
        ? 'Local test URL only. Before sharing, replace localhost with the server LAN IP or deployed domain. Editing this URL only changes the copied details.'
        : 'Verify this address is reachable from the app before sharing.';
}
async function copy(text) {
    manual.hidden = true;
    manual.value = '';
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        manual.value = text;
        manual.hidden = false;
        manual.select();
        if (!document.execCommand('copy')) {
            result.textContent = 'Copy the selected text manually.';
            return;
        }
        manual.hidden = true;
        manual.value = '';
    }
    result.textContent = 'Copied. Share privately with your developer.';
}
field('reveal').onclick = () => {
    secret.type = secret.type === 'password' ? 'text' : 'password';
    field('reveal').textContent = secret.type === 'password' ? 'Show key' : 'Hide key';
};
field('copyKey').onclick = () => copy(secret.value);
field('share').onclick = () => copy(guide(secret.value));
endpoint.oninput = preview;
preview();
