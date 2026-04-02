document.addEventListener('DOMContentLoaded', () => {

    // ===== MOUSE SPOTLIGHT =====
    document.addEventListener('mousemove', (e) => {
        document.body.style.setProperty('--mouse-x', e.clientX + 'px');
        document.body.style.setProperty('--mouse-y', e.clientY + 'px');
    });

    // ===== ACTIVE NAV ON SCROLL =====
    const sections = document.querySelectorAll('.section[data-section]');
    const navLinks = document.querySelectorAll('.sidebar-nav a[data-section]');

    if (sections.length && navLinks.length) {
        const observerOptions = {
            root: null,
            rootMargin: '-20% 0px -60% 0px',
            threshold: 0
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    const sectionId = entry.target.getAttribute('data-section');
                    navLinks.forEach((link) => {
                        link.classList.toggle('active', link.getAttribute('data-section') === sectionId);
                    });
                }
            });
        }, observerOptions);

        sections.forEach((section) => observer.observe(section));
    }

    // ===== SCROLL REVEAL =====
    const revealItems = document.querySelectorAll('.reveal');
    if (revealItems.length) {
        const revealObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15 });

        revealItems.forEach((item, index) => {
            item.style.transitionDelay = `${index * 100}ms`;
            revealObserver.observe(item);
        });
    }

});
