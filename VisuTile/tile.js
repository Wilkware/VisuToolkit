// Visu Tile: connects the tile (HTML-SDK) with wwx.js.
// New content arrives via handleMessage({body, head}) and replaces only the body, the document stays (no flicker).
// handleMessage({reload: true}) loads the tile again (new configuration, central instance or wwx.js version).
// Clicks: wwx.send goes to requestAction('Click', {id, key, args}), the module answers with {ack, ok, skipped, message}.
(function () {
    var open = {};
    var count = 0;
    // Hint at the button for a click within the lock time: wwx.js only shows errors. The box of wwx.hint is
    // shared with the errors, so its color is set for this hint only.
    function showSkipped(message, button) {
        if (message && window.wwx && typeof window.wwx.hint === 'function') {
            window.wwx.hint(message, button);
            var box = document.querySelector('.wwx-hint');
            if (box) {
                box.style.backgroundColor = 'var(--wwx-info)';
            }
        }
    }
    // Hide this hint at once, without the transition: fading out it would already show the error color
    function clearSkipped() {
        var box = document.querySelector('.wwx-hint');
        if (box && box.style.backgroundColor !== '') {
            box.style.transition = 'none';
            box.classList.remove('show');
            box.style.backgroundColor = '';
            void box.offsetWidth; // apply the hidden state before the transition is back
            box.style.transition = '';
        }
    }
    document.addEventListener('pointerdown', clearSkipped, true);
    // wwx.js marks the clicked element 'busy' before it calls wwx.send
    function findButton(key, args) {
        return Array.prototype.filter.call(document.querySelectorAll('.busy[data-refresh]'), function (el) {
            return (el.getAttribute('data-refresh') || '') === key && (el.getAttribute('data-args') || '') === args;
        })[0] || null;
    }
    function send(key, args) {
        var id = Date.now().toString(36) + '-' + (++count);
        var button = findButton(key || '', args || '');
        return new Promise(function (resolve, reject) {
            var timer = setTimeout(function () {
                delete open[id];
                reject(new Error('no answer'));
            }, 30000);
            open[id] = function (answer) {
                clearTimeout(timer);
                clearSkipped();
                if (answer.ok && answer.skipped) {
                    showSkipped(answer.message, button);
                }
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
                    // scripts from a template do not run, so create them again with all attributes (type, src, ...),
                    // otherwise e.g. a data block <script type="application/json"> would run as JavaScript
                    var script = document.createElement('script');
                    Array.prototype.forEach.call(node.attributes, function (attr) {
                        script.setAttribute(attr.name, attr.value);
                    });
                    if (!node.getAttribute('src')) {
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

    // While the tile is operated (a slider is being dragged, a stepper or slider was used less than 1.5 s ago, a request
    // of wwx.send still waits for its answer) no new content is inserted: it would overwrite the intermediate state in
    // the browser (e.g. of a stepper) or replace a slider under the finger. The latest content follows afterwards.
    // Buttons, steppers and sliders all go through wwx.send, so the own markup (e.g. a class 'busy') does not matter.
    var lastUse = 0;
    var dragStart = 0;
    var pending = null;
    // Only steppers and sliders keep intermediate states in the browser; other clicks (badges, buttons)
    // are final with the answer of the click, so their content is shown right away
    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('.wwx-step, .wwx-slide')) {
            lastUse = Date.now();
        }
    }, true);
    // Slider: from touching it until the finger or mouse is released (the value is only sent on release),
    // keyboard changes count as use as well
    document.addEventListener('pointerdown', function (e) {
        if (e.target.closest && e.target.closest('.wwx-slide')) {
            dragStart = Date.now();
        }
    }, true);
    document.addEventListener('input', function (e) {
        if (e.target.closest && e.target.closest('.wwx-slide')) {
            lastUse = Date.now();
        }
    }, true);
    function dragEnd() {
        if (dragStart !== 0) {
            dragStart = 0;
            lastUse = Date.now();
        }
    }
    ['pointerup', 'pointercancel'].forEach(function (type) {
        document.addEventListener(type, dragEnd, true);
    });
    window.addEventListener('blur', dragEnd);
    function inUse() {
        // a release that never arrives (e.g. outside the frame) holds the content back for at most 30 s
        var dragging = (dragStart !== 0) && (Date.now() - dragStart < 30000);
        return dragging || (Date.now() - lastUse < 1500) || (Object.keys(open).length > 0);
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
                // the content of this click usually arrived before the answer: show it now
                later();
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
