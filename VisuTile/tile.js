// Visu Tile: connects the tile (HTML-SDK) with wwx.js.
// New content arrives via handleMessage({body, head}) and replaces only the body, the document stays (no flicker).
// handleMessage({reload: true}) loads the tile again (new configuration, central instance or wwx.js version).
// Clicks: wwx.send goes to requestAction('Click', {id, key, args}), the module answers with {ack, ok, skipped, message}.
(function () {
    var open = {};
    var count = 0;
    function send(key, args) {
        var id = Date.now().toString(36) + '-' + (++count);
        return new Promise(function (resolve, reject) {
            var timer = setTimeout(function () {
                delete open[id];
                reject(new Error('no answer'));
            }, 30000);
            open[id] = function (answer) {
                clearTimeout(timer);
                resolve({ok: answer.ok, skipped: answer.skipped, message: answer.message});
            };
            requestAction('Click', JSON.stringify({id: id, key: key || '', args: args || ''}));
        });
    }
    if (window.wwx) {
        window.wwx.send = send;
    }

    // Scripts in the content: a script that was already part of the previous content does not run again, otherwise an
    // addEventListener would register once more with every exchange and let/const at top level would fail.
    // New or changed scripts run as when the page is loaded.
    var previous = null;
    function scriptKey(script) {
        var src = script.getAttribute('src');
        return src ? 'src:' + new URL(src, document.baseURI).href : 'text:' + script.textContent;
    }

    // Replace the content: the body holds only the content, so all of it goes, including styles, stylesheets and
    // scripts of the previous content; the new nodes go directly into the body (wwx.css has rules like
    // body:has(> .wwx-scroll))
    function replace(html) {
        if (previous === null) {
            previous = {};
            document.querySelectorAll('script').forEach(function (s) { previous[scriptKey(s)] = true; });
        }
        var current = {};
        var template = document.createElement('template');
        template.innerHTML = html;
        while (document.body.firstChild) {
            document.body.removeChild(document.body.firstChild);
        }
        Array.prototype.slice.call(template.content.childNodes).forEach(function (node) {
            if (node.nodeName === 'SCRIPT') {
                var key = scriptKey(node);
                current[key] = true;
                if (!previous[key]) {
                    // scripts from a template do not run, so create them again
                    var script = document.createElement('script');
                    if (node.getAttribute('src')) {
                        script.src = node.getAttribute('src');
                    } else {
                        script.textContent = node.textContent;
                    }
                    document.body.appendChild(script);
                    return;
                }
            }
            // a script of the previous content stays inert (it comes from a template and does not run again)
            document.body.appendChild(node);
        });
        previous = current;
        // filters and relative times as after loading the page
        if (window.wwx && typeof window.wwx.init === 'function') {
            window.wwx.init();
        }
    }

    // While the tile is operated (click less than 1.5 s ago, a request of wwx.send still waits for its answer) no new
    // content is inserted: it would overwrite the intermediate state in the browser (e.g. of a stepper). The latest
    // content follows afterwards. Buttons, steppers and sliders all go through wwx.send, so the own markup (e.g. a
    // class 'busy') does not matter.
    var lastUse = 0;
    var pending = null;
    document.addEventListener('click', function () { lastUse = Date.now(); }, true);
    function inUse() {
        return (Date.now() - lastUse < 1500) || (Object.keys(open).length > 0);
    }
    function later() {
        if (pending === null) {
            return;
        }
        if (inUse()) {
            setTimeout(later, 300);
            return;
        }
        var html = pending;
        pending = null;
        replace(html);
    }

    window.handleMessage = function (data) {
        var message = (typeof data === 'string') ? JSON.parse(data) : data;
        if (message.ack) {
            // answer to a click, possibly of another open tile of this instance
            if (open[message.ack]) {
                var done = open[message.ack];
                delete open[message.ack];
                done(message);
            }
            return;
        }
        if (message.reload || (message.head && window.wwxTile && message.head !== window.wwxTile.head)) {
            // new configuration or another head of the document: load completely
            location.reload();
            return;
        }
        if (typeof message.body === 'string') {
            var first = (pending === null);
            pending = message.body;
            if (first) {
                later();
            }
        }
    };
})();
