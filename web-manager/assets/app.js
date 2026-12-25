const $ = selector => document.querySelector(selector);
const channels = [...document.querySelectorAll('.channel')];
const tabs = [...document.querySelectorAll('nav button')];
const video = $('video');
video.muted = false;
let mutedByBrowser = false;
function enableSound(event) {
    if (!mutedByBrowser || !event.isTrusted) return;
    if (event.type === 'keydown' && (event.repeat || event.key === 'Escape')) return;
    // Leave the native volume controls and the custom mute toggle to the user.
    if (event.target === video || event.target.closest?.('#sound')) return;
    mutedByBrowser = false;
    video.muted = false;
}
document.addEventListener('click', enableSound, true);
document.addEventListener('keydown', enableSound, true);
const nameOf = row => row.children[1].textContent;
const saved = new Set(JSON.parse(localStorage.getItem('sanyFavorites') || '[]'));
let current, hls, favoritesOnly = false, category = '';
function filter() {
    const query = $('#search').value.trim().toLowerCase();
    let count = 0;
    for (const row of channels) {
        row.hidden = (category && category !== row.dataset.category) ||
            (favoritesOnly && !saved.has(nameOf(row))) || !nameOf(row).toLowerCase().includes(query);
        if (!row.hidden) count++;
    }
    const visibleGroups = new Set(channels.filter(row => !row.hidden).map(row => row.dataset.category));
    document.querySelectorAll('.group-title').forEach(title => {
        title.hidden = !!category || !visibleGroups.has(title.textContent);
    });
    $('#count').textContent = count;
    $('#empty').hidden = count > 0;
    $('#empty').textContent = favoritesOnly && !saved.size ? 'Tap the heart beside a channel to save it here.' : 'No channels found';
    $('#list').scrollTop = 0;
}
tabs.forEach((tab,i) => tab.onclick = () => {
    tabs.forEach(t => t.setAttribute('aria-pressed', t === tab));
    category = i ? tab.textContent.trim() : '';
    filter();
});
$('#search').oninput = filter;
$('#favorites').onclick = () => {
    favoritesOnly = !favoritesOnly;
    $('#favorites').setAttribute('aria-pressed', favoritesOnly);
    filter();
};
function updateHeart() {
    const active = saved.has(nameOf(current));
    $('#save').setAttribute('aria-pressed', active);
    $('#save').setAttribute('aria-label', active ? 'Remove from favorites' : 'Add to favorites');
}
$('#save').onclick = () => {
    const name = nameOf(current);
    if (saved.has(name)) saved.delete(name);
    else saved.add(name);
    localStorage.setItem('sanyFavorites', JSON.stringify([...saved]));
    updateHeart();
    filter();
};
let playbackId = 0;
function reset() {
    playbackId++;
    video.onerror = null;
    hls?.destroy();
    hls = null;
    video.removeAttribute('src');
    video.load();
    video.controls = false;
    $('#cover').hidden = false;
    $('#message').hidden = true;
    $('#play').hidden = false;
}
function select(row) {
    reset();
    current = row;
    channels.forEach(c => c.setAttribute('aria-current', c === row));
    $('h1').textContent = nameOf(row);
    $('#category').textContent = row.dataset.category;
    $('#mark').replaceChildren(row.firstElementChild.cloneNode(true));
    video.poster = row.dataset.category === 'Sports' ? 'assets/stadium.jpg' : '';
    updateHeart();
    if (row.dataset.url) play();
}
function message(text) {
    reset();
    $('#play').hidden = true;
    $('#message p').textContent = text;
    $('#message').hidden = false;
}
function play() {
    const url = current.dataset.url;
    if (!url) return message('No stream configured for ' + nameOf(current) + '.');
    $('#cover').hidden = true;
    video.controls = true;
    const id = playbackId;
    const fail = () => {
        if (id !== playbackId) return;
        video.dispatchEvent(new CustomEvent('streamfailure', {detail: current.dataset.id}));
        message('Stream unavailable. Please try again later.');
    };
    video.onerror = fail;
    async function start() {
        if (id !== playbackId) return;
        try {
            await video.play();
        } catch (error) {
            if (id !== playbackId || error.name === 'AbortError') return;
            if (error.name !== 'NotAllowedError') return fail();
            if (video.muted) return reset();
            mutedByBrowser = true;
            video.muted = true;
            return start();
        }
    }
    if (/\.m3u8($|[?#])/i.test(url) && !video.canPlayType('application/vnd.apple.mpegurl') && Hls.isSupported()) {
        hls = new Hls();
        hls.on(Hls.Events.ERROR, (_, data) => { if (data.fatal) fail(); });
        hls.on(Hls.Events.MANIFEST_PARSED, start);
        hls.loadSource(url);
        hls.attachMedia(video);
    } else {
        video.src = url;
        start();
    }
}
channels.forEach(row => row.onclick = () => {
    select(row);
    if (matchMedia('(max-width:767px)').matches) $('#screen').scrollIntoView({block:'center'});
});
function step(direction) {
    const visible = channels.filter(c => !c.hidden);
    if (!visible.length) return;
    const i = visible.indexOf(current);
    select(visible[i < 0 ? (direction > 0 ? 0 : visible.length-1) : (i + direction + visible.length) % visible.length]);
    if (matchMedia('(min-width:768px)').matches) current.scrollIntoView({block:'nearest'});
}
$('#prev').onclick = () => step(-1);
$('#next').onclick = () => step(1);
$('#message button').onclick = reset;
$('#play').onclick = $('#start').onclick = play;
$('#sound').onclick = () => {
    mutedByBrowser = false;
    video.muted = !video.muted;
};
video.onvolumechange = () => {
    if (!video.muted) mutedByBrowser = false;
    $('#sound').setAttribute('aria-pressed', video.muted);
};
$('#full').onclick = () => {
    if (document.fullscreenElement) document.exitFullscreen();
    else if ($('#screen').requestFullscreen) $('#screen').requestFullscreen();
    else video.webkitEnterFullscreen?.();
};
filter();
select(channels.find(row => row.dataset.url) || channels[0]);

