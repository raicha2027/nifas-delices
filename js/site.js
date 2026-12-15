/*
AI DECLARATION

AI contribution: 30%
Independent contribution: 70%

AI assisted with writing and correcting parts of the JavaScript code,
including interactive website behaviour and debugging.

I independently provided the requirements for the website interactions,
reviewed the code and tested the functionality.
*/

(function () {
    var toggle = document.querySelector('.nav-toggle');
    var mainNav = document.querySelector('.main-nav');
    var navActions = document.querySelector('.nav-actions');

    if (!toggle || !mainNav) {
        return;
    }

    toggle.addEventListener('click', function () {
        var isOpen = toggle.getAttribute('aria-expanded') === 'true';

        toggle.setAttribute('aria-expanded', String(!isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Open navigation menu' : 'Close navigation menu');
        toggle.classList.toggle('open', !isOpen);
        mainNav.classList.toggle('open', !isOpen);

        if (navActions) {
            navActions.classList.toggle('open', !isOpen);
        }
    });

    var navLinks = mainNav.querySelectorAll('a');
    navLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            toggle.setAttribute('aria-expanded', 'false');
            toggle.classList.remove('open');
            mainNav.classList.remove('open');
            if (navActions) {
                navActions.classList.remove('open');
            }
        });
    });
})();
