(function() {
    const video = document.getElementById('hp-hero-video');
    const wrap  = document.querySelector('.hp-hero-video-wrap');
    if (!video || !wrap) return;

    const INTRO_SKIP = 2;
    const OUTRO_TRIM = 4;
    const isMobile = window.matchMedia('(max-width: 768px), (hover: none) and (max-width: 1024px)').matches;
    let ready = false;

    function loopPoint() {
        return video.duration ? video.duration - OUTRO_TRIM : Infinity;
    }

    function skipIntro() {
        if (video.duration && video.currentTime < INTRO_SKIP) {
            video.currentTime = INTRO_SKIP;
        }
    }

    function showVideo() {
        if (ready) return;
        ready = true;
        wrap.classList.add('is-ready');
    }

    function startPlayback() {
        skipIntro();
        video.play().catch(function() {});
    }

    function bindVideoEvents() {
        video.playbackRate = 0.58;

        video.addEventListener('loadedmetadata', skipIntro);

        video.addEventListener('canplay', function() {
            skipIntro();
            startPlayback();
            showVideo();
        }, { once: true });

        video.addEventListener('playing', showVideo, { once: true });

        video.addEventListener('timeupdate', function() {
            if (!this.duration) return;
            if (this.currentTime >= loopPoint()) {
                this.currentTime = INTRO_SKIP;
            }
        });
    }

    if (isMobile || !video.dataset.src) {
        showVideo();
        return;
    }

    const source = document.createElement('source');
    source.src = video.dataset.src;
    source.type = 'video/mp4';
    video.appendChild(source);
    video.preload = 'metadata';
    bindVideoEvents();
    video.load();
})();

(function() {
    const els = document.querySelectorAll('.hp-reveal, .hp-reveal-left, .hp-reveal-right');
    const io = new IntersectionObserver(entries => {
        entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); io.unobserve(e.target); } });
    }, { threshold: 0.08 });
    els.forEach(el => io.observe(el));
})();

(function() {
    const cards = document.querySelectorAll('.hp-lx-test-slide');
    const dots  = document.querySelectorAll('.hp-lx-test-dot');
    if (!cards.length) return;
    let cur = 0, timer;
    function goTo(i) {
        cards[cur].classList.remove('active'); dots[cur]?.classList.remove('active');
        cur = (i + cards.length) % cards.length;
        cards[cur].classList.add('active'); dots[cur]?.classList.add('active');
    }
    dots.forEach((d,i) => d.addEventListener('click', () => { clearInterval(timer); goTo(i); timer = setInterval(() => goTo(cur+1), 5500); }));
    document.getElementById('testNext')?.addEventListener('click', () => { clearInterval(timer); goTo(cur+1); timer = setInterval(() => goTo(cur+1), 5500); });
    document.getElementById('testPrev')?.addEventListener('click', () => { clearInterval(timer); goTo(cur-1); timer = setInterval(() => goTo(cur+1), 5500); });
    timer = setInterval(() => goTo(cur+1), 5500);
})();

(function(){
    var dot  = document.getElementById('lxCursorDot');
    var ring = document.getElementById('lxCursorRing');
    if (!dot || !ring) return;
    if (window.matchMedia('(hover: none), (pointer: coarse)').matches) return;

    var mx = 0, my = 0, rx = 0, ry = 0, raf = null, idleTimer = null;

    function lerp(a,b,t){ return a + (b-a)*t; }

    function move(e) {
        mx = e.clientX; my = e.clientY;
        dot.style.left = mx + 'px'; dot.style.top = my + 'px';
        startLoop();
    }

    function tick(){
        rx = lerp(rx, mx, 0.12); ry = lerp(ry, my, 0.12);
        ring.style.left = rx + 'px'; ring.style.top = ry + 'px';
        if (Math.abs(rx - mx) > 0.5 || Math.abs(ry - my) > 0.5) {
            raf = requestAnimationFrame(tick);
        } else {
            raf = null;
        }
    }

    function startLoop() {
        if (raf) return;
        raf = requestAnimationFrame(tick);
        clearTimeout(idleTimer);
        idleTimer = setTimeout(function(){ if (raf) { cancelAnimationFrame(raf); raf = null; } }, 120);
    }

    document.addEventListener('mousemove', move, { passive: true });
    var hoverEls = document.querySelectorAll('a, button, .hp-lx-why-row, .hp-lx-svc-card, .hp-lx-tour-card, .hp-lx-day-card, .hp-lx-dest-card, .hp-lx-exp-card, .hp-lx-gallery-cell, .hp-charm-panel, .hp-charm-btn');
    hoverEls.forEach(function(el){
        el.addEventListener('mouseenter', function(){ dot.classList.add('hover'); ring.classList.add('hover'); });
        el.addEventListener('mouseleave', function(){ dot.classList.remove('hover'); ring.classList.remove('hover'); });
    });
    document.addEventListener('mousedown', function(){ dot.classList.add('click'); ring.classList.add('click'); });
    document.addEventListener('mouseup',   function(){ dot.classList.remove('click'); ring.classList.remove('click'); });
})();

(function(){
    var bar = document.getElementById('lxScrollBar');
    if (!bar) return;

    function updateBar() {
        var total = document.documentElement.scrollHeight - window.innerHeight;
        var progress = total <= 0 ? 0 : Math.min(1, Math.max(0, window.scrollY / total));
        bar.style.transform = 'scale3d(' + progress + ', 1, 1)';
    }

    window.addEventListener('scroll', updateBar, { passive: true });
    window.addEventListener('resize', updateBar, { passive: true });
    updateBar();
})();

(function(){
    document.querySelectorAll('a[href^="#"]').forEach(function(a){
        a.addEventListener('click', function(e){
            var href = a.getAttribute('href');
            if (!href || href === '#') return;
            var target = document.querySelector(href);
            if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
        });
    });
})();
