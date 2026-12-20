// Enhancements only: every control works without this file.
(function () {
    var menu = document.querySelector('.mobile-menu');
    if (!menu) {
        return;
    }
    var toggle = menu.querySelector('summary');

    // Escape closes the menu and puts focus back on "Menu".
    menu.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            toggle.focus();
        }
    });

    // A click or tap outside the open menu closes it.
    document.addEventListener('click', function (event) {
        if (menu.open && !menu.contains(event.target)) {
            menu.open = false;
        }
    });
})();
