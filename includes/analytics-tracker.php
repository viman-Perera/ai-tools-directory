<?php // includes/analytics-tracker.php ?>
<script>
(function() {
    'use strict';

    const API   = '<?= SITE_URL ?>/api/analytics.php';
    const KEY   = 'aitd_sid';
    const CKEY  = 'aitd_cookie_consent';

    // ---- Check analytics consent ----
    function hasAnalyticsConsent() {
        try {
            const c = JSON.parse(localStorage.getItem(CKEY));
            // Track if consent not yet given OR analytics accepted
            return !c || c.analytics === 1 || c.analytics === true;
        } catch(e) { return true; }
    }

    // ---- Session ID (persisted in sessionStorage) ----
    function getSessionId() {
        let sid = sessionStorage.getItem(KEY);
        if (!sid) {
            sid = 'aitd_' + Date.now() + '_' + Math.random().toString(36).substr(2,9);
            sessionStorage.setItem(KEY, sid);
        }
        return sid;
    }

    // ---- Parse UTM params ----
    function getUtm() {
        const p = new URLSearchParams(window.location.search);
        return {
            utm_source:   p.get('utm_source')   || '',
            utm_medium:   p.get('utm_medium')   || '',
            utm_campaign: p.get('utm_campaign') || '',
        };
    }

    // ---- Detect page type ----
    function getPageType() {
        const path = window.location.pathname;
        if (path.endsWith('index.php') || path === '/' || path.endsWith('/')) return 'home';
        if (path.includes('tools.php'))   return 'tools';
        if (path.includes('tool.php'))    return 'tool_detail';
        if (path.includes('compare.php')) return 'compare';
        if (path.includes('chat.php'))    return 'chat';
        if (path.includes('blog.php'))    return 'blog';
        if (path.includes('giveaway.php'))return 'giveaway';
        return 'other';
    }

    // ---- Send data ----
    function send(payload) {
        if (!hasAnalyticsConsent()) return;
        const data = {
            sid:       getSessionId(),
            referrer:  document.referrer || '',
            page_url:  window.location.href,
            page_title:document.title || '',
            screen_w:  screen.width,
            screen_h:  screen.height,
            language:  navigator.language || '',
            conn_type:       (navigator.connection?.effectiveType || navigator.connection?.type || ''),
            conn_downlink:   (navigator.connection?.downlink || 0),
            conn_rtt:        (navigator.connection?.rtt || 0),
            conn_save_data:  (navigator.connection?.saveData ? 1 : 0),
            ...getUtm(),
            ...payload
        };
        navigator.sendBeacon
            ? navigator.sendBeacon(API, JSON.stringify(data))
            : fetch(API, {method:'POST', body:JSON.stringify(data), keepalive:true}).catch(()=>{});
    }

    // ---- Track pageview ----
    let startTime = Date.now();
    send({ type:'pageview', page_type: getPageType() });

    // ---- Track time on page before leave ----
    window.addEventListener('beforeunload', function() {
        const seconds = Math.round((Date.now() - startTime) / 1000);
        send({ type:'pageview', page_type:getPageType(), time_on_page:seconds });
    });

    // ---- Track scroll depth ----
    let maxScroll = 0;
    let scrollSent = false;
    window.addEventListener('scroll', function() {
        const scrollPct = Math.round((window.scrollY / (document.body.scrollHeight - window.innerHeight)) * 100);
        if (scrollPct > maxScroll) maxScroll = scrollPct;
        if (maxScroll >= 75 && !scrollSent) {
            scrollSent = true;
            send({ type:'event', event_type:'page_scroll', event_label:'75%', event_value: String(maxScroll) });
        }
    }, {passive:true});

    // ---- Track search queries ----
    const urlParams = new URLSearchParams(window.location.search);
    const searchQ = urlParams.get('q') || urlParams.get('search');
    if (searchQ && getPageType() === 'tools') {
        send({ type:'event', event_type:'search', event_label: searchQ.substring(0,200), event_value: getPageType() });
    }

    // ---- Track filters ----
    ['category','pricing','model_type','sort'].forEach(function(param) {
        const val = urlParams.get(param);
        if (val) send({ type:'event', event_type:'filter', event_label:param, event_value:val.substring(0,100) });
    });

    // ---- Global event tracker for other pages to call ----
    window.trackEvent = function(eventType, label, value) {
        send({ type:'event', event_type:eventType, event_label:String(label||'').substring(0,500), event_value:String(value||'').substring(0,500) });
    };

    // ---- Auto-track tool card clicks ----
    document.addEventListener('click', function(e) {
        const card = e.target.closest('.tool-card');
        if (!card) return;

        // View Details
        if (e.target.closest('a[href*="tool.php"]')) {
            const name = card.querySelector('h3')?.textContent?.trim() || 'unknown';
            send({ type:'event', event_type:'tool_click', event_label:name, event_value:'view_details' });
        }
        // Visit website
        if (e.target.closest('a[target="_blank"]')) {
            const name = card.querySelector('h3')?.textContent?.trim() || 'unknown';
            send({ type:'event', event_type:'tool_visit', event_label:name, event_value:'external' });
        }
        // Compare
        if (e.target.closest('a[href*="compare.php"]')) {
            const name = card.querySelector('h3')?.textContent?.trim() || 'unknown';
            send({ type:'event', event_type:'tool_compare', event_label:name, event_value:'add_to_compare' });
        }
    }, {passive:true});

    // ---- Track ad clicks ----
    document.addEventListener('click', function(e) {
        const adLink = e.target.closest('a[rel*="sponsored"]');
        if (adLink) send({ type:'event', event_type:'ad_click', event_label:adLink.href?.substring(0,200)||'', event_value:'sponsored' });
    }, {passive:true});

})();
</script>
