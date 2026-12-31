// Animated emoji for the chat: button, picker and animation inside messages.
// Images are loaded from Google's CDN (Noto Emoji Animation, CC BY 4.0).
(function () {
    var input = document.getElementById('messageInput');
    var chat = document.getElementById('chatContent');
    if (!input || !chat) return;

    // Emoji shown in the picker: edit this list as you like
    var LIST = ['😀', '😃', '😄', '😁', '😆', '😅', '🤣', '😂', '🙂', '😉',
        '😊', '😇', '🥰', '😍', '🤩', '😘', '😋', '😛', '😜', '🤪',
        '🤔', '🤨', '😐', '🙄', '😏', '😴', '😎', '🥳', '😢', '😭',
        '😡', '🤬', '😱', '🤯', '👍', '👎', '👏', '🙏', '🔥', '🎉',
        '❤️', '💔', '💯', '💩', '👻', '🤡'];

    // One emoji, including skin tones and combined ones
    var EMOJI = /\p{Extended_Pictographic}[\u{FE0F}\u{1F3FB}-\u{1F3FF}]*(\u200D\p{Extended_Pictographic}[\u{FE0F}\u{1F3FB}-\u{1F3FF}]*)*/gu;

    function url(code) {
        return 'https://fonts.gstatic.com/s/e/notoemoji/latest/' + code + '/512.webp';
    }

    function makeImage(emoji, size) {
        var code = Array.from(emoji, function (c) { return c.codePointAt(0).toString(16); }).join('_');
        var shortCode = code.replace(/_fe0f/g, '');
        var retried = false;
        var img = document.createElement('img');

        img.alt = emoji;
        img.width = size;
        img.height = size;
        img.onerror = function () {
            if (!retried && shortCode !== code) {
                retried = true;
                img.src = url(shortCode);   // second try without the variation selector
            } else {
                img.replaceWith(emoji);     // no animation: keep the plain emoji
            }
        };
        img.src = url(code);
        return img;
    }

    // ---------- Button and picker ----------
    var form = input.closest('form');

    var toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'btn btn-outline-secondary me-2';
    toggle.title = 'Emoji';
    toggle.textContent = '😊';
    form.insertBefore(toggle, input);

    var panel = document.createElement('div');
    panel.className = 'mb-2';
    panel.hidden = true;

    var grid = document.createElement('div');
    grid.className = 'd-flex flex-wrap gap-1 overflow-auto';
    grid.style.maxHeight = '160px';
    panel.appendChild(grid);

    var credit = document.createElement('small');
    credit.className = 'text-muted';
    credit.textContent = 'Noto Emoji Animation by Google, CC BY 4.0';
    panel.appendChild(credit);

    form.parentNode.insertBefore(panel, form);

    var filled = false;

    function fillGrid() {
        LIST.forEach(function (emoji) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm p-1';
            button.style.width = '42px';
            button.style.height = '42px';
            button.style.fontSize = '24px';
            button.textContent = emoji;
            button.addEventListener('mouseenter', function () {
                button.replaceChildren(makeImage(emoji, 32));
            });
            button.addEventListener('mouseleave', function () {
                button.textContent = emoji;
            });
            button.addEventListener('click', function () {
                input.setRangeText(emoji, input.selectionStart, input.selectionEnd, 'end');
                input.focus();
            });
            grid.appendChild(button);
        });
        filled = true;
    }

    toggle.addEventListener('click', function () {
        if (!filled) fillGrid();   // load images only when the picker is first opened
        panel.hidden = !panel.hidden;
    });

    // ---------- Animation inside messages ----------
    function animate(root) {
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
        var nodes = [];
        while (walker.nextNode()) nodes.push(walker.currentNode);

        nodes.forEach(function (node) {
            var text = node.nodeValue;
            var matches = Array.from(text.matchAll(EMOJI));
            if (!matches.length) return;

            var parts = document.createDocumentFragment();
            var last = 0;
            matches.forEach(function (m) {
                parts.append(text.slice(last, m.index), makeImage(m[0], 28));
                last = m.index + m[0].length;
            });
            parts.append(text.slice(last));
            node.replaceWith(parts);
        });
    }

    new MutationObserver(function (changes) {
        changes.forEach(function (change) {
            change.addedNodes.forEach(function (added) {
                if (added.nodeType === 1) animate(added);
            });
        });
    }).observe(chat, { childList: true });
})();