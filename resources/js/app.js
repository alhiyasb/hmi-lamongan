```javascript
document.addEventListener('DOMContentLoaded', function () {
    const nav = document.getElementById('glass-nav');
    const indicator = document.getElementById('glass-indicator');

    if (!nav || !indicator) return;

    const links = nav.querySelectorAll('[data-glass-link]');

    let activeLink =
        nav.querySelector('[data-glass-link].active') || links[0];

    function moveIndicator(element) {
        if (!element || window.innerWidth < 768) return;

        const navRect = nav.getBoundingClientRect();
        const linkRect = element.getBoundingClientRect();

        indicator.style.left =
            (linkRect.left - navRect.left) + 'px';

        indicator.style.width = linkRect.width + 'px';
        indicator.style.opacity = '1';
    }

    function setActive(element) {
        links.forEach(link => link.classList.remove('active'));

        element.classList.add('active');
        activeLink = element;

        moveIndicator(activeLink);
    }

    links.forEach(link => {
        link.addEventListener('mouseenter', function () {
            moveIndicator(link);
        });

        link.addEventListener('click', function () {
            setActive(link);
        });

        link.addEventListener('focus', function () {
            moveIndicator(link);
        });
    });

    nav.addEventListener('mouseleave', function () {
        moveIndicator(activeLink);
    });

    document.addEventListener('click', function (event) {
        if (!nav.contains(event.target)) {
            moveIndicator(activeLink);
        }
    });

    window.addEventListener('resize', function () {
        moveIndicator(activeLink);
    });

    moveIndicator(activeLink);

    const navbar = document.getElementById('komisariat-navbar');

    window.addEventListener('scroll', function () {
        if (!navbar) return;

        if (window.scrollY > 30) {
            navbar.classList.add('shadow-lg');
            navbar.classList.remove('shadow-sm');
        } else {
            navbar.classList.remove('shadow-lg');
            navbar.classList.add('shadow-sm');
        }
    });
});
```