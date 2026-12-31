document.addEventListener('DOMContentLoaded', function () {
    // Find the button
    const user_settingsButton = document.querySelector('#p\\.b\\.user_settings');
    const blogButton = document.querySelector('#p\\.b\\.blog');
    const forumButton = document.querySelector('#p\\.b\\.forum');
    const messagesButton = document.querySelector('#p\\.b\\.messages');
    const friendsButton = document.querySelector('#p\\.b\\.friends');

    // Find the container for the content
    const infoContainer = document.getElementById('infoContainer');

    // Get hidden input values (data from PHP)
    const user_settingsData = document.getElementById("hiddenuser_settingsData").value;
    const blogData = document.getElementById("hiddenblogData").value;
    const forumData = document.getElementById("hiddenforumData").value;
    let messagesData = document.getElementById("hiddenmessagesData").value; // let: refreshed by the live update
    let friendsData = document.getElementById("hiddenfriendsData").value;

    // Variable to track currently displayed info box
    let currentBox = null;

    // Function to hide all info boxes
    function hideAllInfoBoxes() {
        if (currentBox) {
            currentBox.remove(); // Remove only the currently active box
            currentBox = null;
        }
    }

    // Function to toggle content display
    function toggleContent(type, content) {
        if (currentBox && currentBox.dataset.type === type) {
            hideAllInfoBoxes(); // If the same box is open, hide it
        } else {
            hideAllInfoBoxes();
            let infoBox = document.createElement("div");
            infoBox.classList.add(type === 'blog' ? 'info-box-blog' : ((type === 'messages' || type === 'user_settings') ? 'info-box-messages' : (type === 'friends' ? 'info-box-friends' : 'info-box-forum'))); //class adding (settings looks like messages)
            infoBox.innerHTML = content;
            infoBox.dataset.type = type; // Store the type to track state
            infoContainer.appendChild(infoBox);
            infoBox.style.display = 'grid';
            currentBox = infoBox;
        }
    }

    // Event listeners for buttons
    user_settingsButton.addEventListener('click', function (event) {
        event.stopPropagation(); // Prevent event from bubbling up
        toggleContent('user_settings', user_settingsData); // Load real blog data
    });

    blogButton.addEventListener('click', function (event) {
        event.stopPropagation(); // Prevent event from bubbling up
        toggleContent('blog', blogData); // Load real blog data
    });

    forumButton.addEventListener('click', function (event) {
        event.stopPropagation(); // Prevent event from bubbling up
        toggleContent('forum', forumData); // Load real forum data
    });

    messagesButton.addEventListener('click', function (event) {
        event.stopPropagation(); // Prevent event from bubbling up
        toggleContent('messages', messagesData); // Load real messages data
    });

    friendsButton.addEventListener('click', function (event) {
        event.stopPropagation(); // Prevent event from bubbling up
        toggleContent('friends', friendsData); // Load real messages data
    });

    // Live update: periodically ask the server for a fresh "Messages" block (PHP builds the HTML)
    const POLL_INTERVAL_MS = 2000; // how often to check for new messages
    let pollInFlight = false;

    async function refreshMessages() {
        // Skip when the tab is hidden or the previous request is still running
        if (document.hidden || pollInFlight) return;
        pollInFlight = true;

        try {
            const response = await fetch(window.location.pathname + '?ajax=get_inbox');
            if (!response.ok) return;

            const data = await response.json();
            if (data.status !== 'success') return;

            if (data.html !== messagesData) {
                messagesData = data.html;

                // If the Messages box is open right now, redraw it
                if (currentBox && currentBox.dataset.type === 'messages') {
                    currentBox.innerHTML = messagesData;
                }
            }

            if (typeof data.friends === 'string' && data.friends !== friendsData) {
                friendsData = data.friends;

                // If the Friends box is open right now, redraw it
                if (currentBox && currentBox.dataset.type === 'friends') {
                    currentBox.innerHTML = friendsData;
                }
            }
        } catch (err) {
            console.error('Profile refresh error:', err);
        } finally {
            pollInFlight = false;
        }
    } // Messages

    setInterval(refreshMessages, POLL_INTERVAL_MS);

    // Accept / Decline without reloading the page
    infoContainer.addEventListener('submit', async function (event) {
        const button = event.submitter;

        // Only request buttons: other forms work as usual
        if (!button || (button.value !== 'accept' && button.value !== 'decline')) return;

        event.preventDefault();
        button.disabled = true;

        const body = new FormData(event.target);
        body.append(button.name, button.value);

        try {
            const response = await fetch(window.location.pathname, { method: 'POST', body: body });
            if (!response.ok) throw new Error('Server returned ' + response.status);

            await refreshMessages(); // redraw the list: the next request takes the free place
        } catch (err) {
            console.error('Request action error:', err);
            button.disabled = false;
        }
    });

    // Check right away when the user returns to this tab
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refreshMessages();
    });

    // Close info box when clicking outside of it
    document.addEventListener('click', function (event) {
        if (currentBox && !infoContainer.contains(event.target) && event.target !== blogButton && event.target !== forumButton && event.target !== messagesButton && event.target !== friendsButton) {
            hideAllInfoBoxes();
        }
    });
});

document.addEventListener('DOMContentLoaded', function() {
    var adminToggle = document.getElementById('adminPanelToggle');
    if (adminToggle) {
        // Set slider state from cookie
        var matches = document.cookie.match(/(?:^|; )admin_panel=([^;]*)/);
        if (matches && matches[1] === '1') {
            adminToggle.checked = true;
        } else {
            adminToggle.checked = false;
        }
        // Save state to cookie when changed
        adminToggle.addEventListener('change', function() {
            // You can add reload if needed: location.reload();
            if (this.checked) {
                showPanel();
            } else {
                hidePanel();
            }
        });
    }
}); //Admin panel