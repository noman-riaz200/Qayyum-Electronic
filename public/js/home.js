(function () {
    const header = document.getElementById('siteHeader');
    const menu = document.getElementById('siteMenu');
    const menuLinks = Array.from(menu.querySelectorAll('a'));

    function closeMenu() {
        if (menu.classList.contains('show')) {
            bootstrap.Collapse.getOrCreateInstance(menu, { toggle: false }).hide();
        }
    }

    menuLinks.forEach(function (link) {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('click', function (event) {
        if (!header.contains(event.target)) {
            closeMenu();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && menu.classList.contains('show')) {
            closeMenu();
            header.querySelector('.menu-button').focus();
        }
    });

    const sections = menuLinks
        .map(function (link) {
            return document.querySelector(link.getAttribute('href') + ':not(body)');
        })
        .filter(Boolean);

    function onScroll() {
        header.classList.toggle('is-stuck', window.scrollY > 40);

        let current = 'home';
        sections.forEach(function (section) {
            if (section.getBoundingClientRect().top < window.innerHeight * 0.4) {
                current = section.id;
            }
        });
        menuLinks.forEach(function (link) {
            link.classList.toggle('active', link.getAttribute('href') === '#' + current);
        });
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -8% 0px' });

        document.documentElement.classList.add('can-reveal');
        document.querySelectorAll('.reveal').forEach(function (element) {
            observer.observe(element);
        });
    }
})();
