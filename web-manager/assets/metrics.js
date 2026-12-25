(() => {
    let visitor;
    try {
        visitor = localStorage.getItem('sanyVisitor');
        if (!visitor) {
            visitor = Array.from(crypto.getRandomValues(new Uint8Array(16)),
                n => n.toString(16).padStart(2, '0')).join('');
            localStorage.setItem('sanyVisitor', visitor);
        }
    } catch { return; }

    function report(event, channel = '') {
        fetch('track.php', {
            method: 'POST',
            headers: {'X-Sany': 'viewer'},
            body: new URLSearchParams({visitor, event, channel})
        }).catch(() => {});
    }
    report('visit');
    const player = document.querySelector('video');
    if (!player) return;
    let lastTime = -1;
    function heartbeat() {
        const selected = document.querySelector('.channel[aria-current=true]');
        if (!selected || player.paused || player.ended || player.readyState < 2 || player.currentTime === lastTime) return;
        lastTime = player.currentTime;
        report('playing', selected.dataset.id);
    }
    player.addEventListener('playing', heartbeat);
    player.addEventListener('streamfailure', e => report('error', e.detail));
    setInterval(heartbeat, 20000);
})();
