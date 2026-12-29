(function () {
    'use strict';

    var script = document.currentScript;
    var endpoint = script.getAttribute('data-endpoint') || '/api.php';
    var slots = document.querySelectorAll('[data-announcement-placement]');

    if (!slots.length) return;

    function key(item) {
        return 'announcement:' + item.id;
    }

    function wasClosed(item) {
        try {
            return item.is_dismissible && localStorage.getItem(key(item)) === item.version;
        } catch (e) {
            return false;
        }
    }

    function remember(item) {
        if (!item.is_dismissible) return;
        try {
            localStorage.setItem(key(item), item.version);
        } catch (e) { /* almacenamiento bloqueado */ }
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text) node.textContent = text;
        return node;
    }

    function render(slot, item, placement) {
        var box = el('div', 'placement placement-' + placement + ' placement-type-' + (item.type || 'info'));
        var content = el('div', 'placement-content');

        if (item.title) content.appendChild(el('strong', 'placement-title', item.title));
        if (item.content) content.appendChild(el('span', 'placement-text', item.content));

        if (item.cta_url && item.cta_label) {
            var cta = el('a', 'placement-cta', item.cta_label);
            cta.href = item.cta_url;
            cta.addEventListener('click', function () { remember(item); });
            content.appendChild(cta);
        }

        box.appendChild(content);

        if (placement === 'homepage_hero' && item.image_url) {
            var media = el('div', 'placement-media');
            var img = el('img');
            img.src = item.image_url;
            img.alt = item.title || '';
            media.appendChild(img);
            box.appendChild(media);
        }

        var close = el('button', 'placement-close', '×');
        close.type = 'button';
        close.setAttribute('aria-label', 'Cerrar aviso');
        close.addEventListener('click', function () {
            remember(item);
            box.remove();
        });
        box.appendChild(close);

        slot.appendChild(box);
    }

    function load(slot) {
        var placement = slot.getAttribute('data-announcement-placement');
        var url = new URL(endpoint, window.location.href);
        url.searchParams.set('placement', placement);
        url.searchParams.set('path', window.location.pathname);

        fetch(url.toString(), { headers: { Accept: 'application/json' } })
            .then(function (response) { return response.ok ? response.json() : []; })
            .then(function (items) {
                var item = items.filter(function (i) { return !wasClosed(i); })[0];
                if (!item) return;

                if (item.image_url) new Image().src = item.image_url;
                render(slot, item, placement);
            })
            .catch(function () { /* los avisos no deben romper la página */ });
    }

    Array.prototype.forEach.call(slots, load);
})();
