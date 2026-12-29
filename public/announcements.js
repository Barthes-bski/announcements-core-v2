(function () {
    'use strict';

    var script = document.currentScript;
    var endpoint = script.getAttribute('data-endpoint') || '/api.php';

    var css = '.ann{border:0;padding:0;border-radius:12px;width:min(92vw,480px);max-height:90vh;overflow:auto}'
        + '.ann::backdrop{background:rgba(0,0,0,.6)}'
        + '.ann img{display:block;width:100%;height:auto}'
        + '.ann-body{padding:20px;text-align:center}'
        + '.ann-body h2{margin:0 0 8px}'
        + '.ann-body p{margin:0;white-space:pre-line}'
        + '.ann-cta{display:inline-block;margin-top:16px;padding:10px 20px;border-radius:8px;background:#111;color:#fff;text-decoration:none}'
        + '.ann-close{position:absolute;top:8px;right:8px;width:36px;height:36px;border:0;border-radius:50%;background:rgba(0,0,0,.7);color:#fff;font-size:22px;cursor:pointer}';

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

    function render(item) {
        var dialog = el('dialog', 'ann');
        dialog.setAttribute('aria-label', item.title);

        var close = el('button', 'ann-close', '×');
        close.type = 'button';
        close.setAttribute('aria-label', 'Cerrar');
        close.addEventListener('click', function () { dialog.close(); });
        dialog.appendChild(close);

        if (item.image_url) {
            var img = el('img');
            img.src = item.image_url;
            img.alt = item.title;
            if (item.cta_url) {
                var link = el('a');
                link.href = item.cta_url;
                link.appendChild(img);
                link.addEventListener('click', function () { remember(item); });
                dialog.appendChild(link);
            } else {
                dialog.appendChild(img);
            }
        }

        var body = el('div', 'ann-body');
        if (!item.image_url || item.content) {
            body.appendChild(el('h2', '', item.title));
            if (item.content) body.appendChild(el('p', '', item.content));
        }
        if (item.cta_url && item.cta_label) {
            var cta = el('a', 'ann-cta', item.cta_label);
            cta.href = item.cta_url;
            cta.addEventListener('click', function () { remember(item); });
            body.appendChild(cta);
        }
        if (body.childNodes.length) dialog.appendChild(body);

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) dialog.close();
        });
        dialog.addEventListener('close', function () {
            remember(item);
            dialog.remove();
        });

        document.body.appendChild(dialog);
        dialog.showModal();
    }

    function schedule(item) {
        if (item.trigger === 'delay') {
            setTimeout(function () { render(item); }, item.trigger_delay * 1000);
            return;
        }

        if (item.trigger !== 'exit_intent') {
            render(item);
            return;
        }

        var timer = null;

        function show() {
            document.removeEventListener('mouseout', onLeave);
            clearTimeout(timer);
            render(item);
        }

        function onLeave(event) {
            if (!event.relatedTarget && event.clientY <= 0) show();
        }

        if (window.matchMedia('(hover: none)').matches) {
            timer = setTimeout(show, 15000);
        } else {
            document.addEventListener('mouseout', onLeave);
        }
    }

    function start() {
        var url = new URL(endpoint, window.location.href);
        url.searchParams.set('placement', 'popup');
        url.searchParams.set('path', window.location.pathname);

        fetch(url.toString(), { headers: { Accept: 'application/json' } })
            .then(function (response) { return response.ok ? response.json() : []; })
            .then(function (items) {
                var item = items.filter(function (i) { return !wasClosed(i); })[0];
                if (!item) return;

                var style = el('style', '', css);
                document.head.appendChild(style);

                // Precarga para que el popup no aparezca vacío.
                if (item.image_url) new Image().src = item.image_url;

                schedule(item);
            })
            .catch(function () { /* un aviso nunca debe romper el sitio */ });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
