(function () {
    var DOT = '<span class="translate-middle p-1 bg-danger border border-light rounded-circle ms-2"></span>';

    function setDot(parent, show) {
        if (!parent) return;
        var dot = parent.querySelector(':scope > .bg-danger');
        if (show && !dot) parent.insertAdjacentHTML('beforeend', DOT);
        if (!show && dot) dot.remove();
    }

    function setBadge(name, count) {
        var button = document.querySelector('[data-notify="' + name + '"]');
        if (!button) return;
        var badge = button.querySelector(':scope > sup');

        if (!count) {
            if (badge) badge.remove();
            return;
        }
        if (!badge) {
            badge = document.createElement('sup');
            badge.className = 'badge rounded-pill bg-danger';
            badge.style.cssText = 'font-size:0.6rem; top:-1.2em;';
            button.appendChild(badge);
        }
        badge.style.pointerEvents = 'none';
        badge.textContent = count;
    }

    async function refresh() {
        if (document.hidden) return;
        try {
            var response = await fetch('/?ajax=notifications');
            var data = await response.json();
            var friends = Number(data.friends);
            var messages = Number(data.messages);

            setBadge('friends', friends);
            setBadge('messages', messages);
            setDot(document.querySelector('.header button.header__profile'), friends + messages > 0);
            setDot(document.querySelector('.user-nav .navbar-item'), friends + messages > 0);
        } catch (e) {
            console.error(e);
        }
    }

    setInterval(refresh, 10000);
})();