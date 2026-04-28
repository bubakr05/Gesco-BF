document.addEventListener('DOMContentLoaded', function () {
    var prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var navbar = document.querySelector('.navbar-gesco');
    var navLinks = document.querySelectorAll('.navbar-nav .nav-link');
    var sections = document.querySelectorAll('section[id]');
    var progressBar = document.querySelector('.page-progress-bar');

    if (!prefersReducedMotion && window.AOS && typeof window.AOS.init === 'function') {
        window.AOS.init({
            duration: 700,
            once: true,
            offset: 80,
            easing: 'ease-out-cubic'
        });
    }

    function getNavbarOffset() {
        return navbar ? navbar.offsetHeight + 16 : 96;
    }

    function updateNavbarState() {
        if (!navbar) {
            return;
        }
        if (window.scrollY > 24) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    }

    function updateReadingProgress() {
        if (!progressBar) {
            return;
        }

        var scrollTop = window.scrollY || window.pageYOffset;
        var docHeight = document.documentElement.scrollHeight - window.innerHeight;
        var progress = docHeight > 0 ? Math.min((scrollTop / docHeight) * 100, 100) : 0;
        progressBar.style.width = progress + '%';
    }

    function scrollToSection(target) {
        var targetTop = target.getBoundingClientRect().top + window.pageYOffset - getNavbarOffset();
        window.scrollTo({
            top: Math.max(targetTop, 0),
            behavior: prefersReducedMotion ? 'auto' : 'smooth'
        });
    }

    document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
        anchor.addEventListener('click', function (event) {
            var href = this.getAttribute('href');
            if (!href || href === '#') {
                return;
            }

            var target = document.querySelector(href);
            if (!target) {
                return;
            }

            event.preventDefault();
            scrollToSection(target);

            var navCollapse = document.querySelector('.navbar-collapse.show');
            if (navCollapse && window.bootstrap && bootstrap.Collapse) {
                var bsCollapse = bootstrap.Collapse.getOrCreateInstance(navCollapse);
                bsCollapse.hide();
            }
        });
    });

    var scrollTopBtn = document.createElement('button');
    scrollTopBtn.className = 'scroll-top';
    scrollTopBtn.type = 'button';
    scrollTopBtn.setAttribute('aria-label', 'Revenir en haut de page');
    scrollTopBtn.setAttribute('title', 'Revenir en haut');
    scrollTopBtn.innerHTML = '<i class="fas fa-arrow-up" aria-hidden="true"></i>';
    document.body.appendChild(scrollTopBtn);

    function updateScrollTopButton() {
        if (window.scrollY > 500) {
            scrollTopBtn.classList.add('visible');
        } else {
            scrollTopBtn.classList.remove('visible');
        }
    }

    scrollTopBtn.addEventListener('click', function () {
        window.scrollTo({
            top: 0,
            behavior: prefersReducedMotion ? 'auto' : 'smooth'
        });
    });

    var counters = document.querySelectorAll('.counter[data-target]');

    function animateCounter(counter) {
        if (counter.dataset.animated === 'true') {
            return;
        }

        var raw = counter.getAttribute('data-target') || '';
        var suffix = '';
        var cleaned = raw.replace(/[^0-9]/g, '');
        var target = parseInt(cleaned, 10);

        if (!Number.isFinite(target)) {
            return;
        }

        if (raw.indexOf('+') !== -1) {
            suffix = '+';
        }
        if (raw.indexOf('%') !== -1) {
            suffix = '%';
        }

        if (prefersReducedMotion) {
            counter.textContent = target.toLocaleString('fr-FR') + suffix;
            counter.dataset.animated = 'true';
            return;
        }

        var duration = 1600;
        var startTime = null;

        function updateCounter(timestamp) {
            if (!startTime) {
                startTime = timestamp;
            }

            var progress = Math.min((timestamp - startTime) / duration, 1);
            var value = Math.floor(progress * target);
            counter.textContent = value.toLocaleString('fr-FR') + suffix;

            if (progress < 1) {
                window.requestAnimationFrame(updateCounter);
            } else {
                counter.textContent = target.toLocaleString('fr-FR') + suffix;
                counter.dataset.animated = 'true';
            }
        }

        window.requestAnimationFrame(updateCounter);
    }

    if ('IntersectionObserver' in window) {
        var counterObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) {
                    return;
                }
                animateCounter(entry.target);
                counterObserver.unobserve(entry.target);
            });
        }, { threshold: 0.45 });

        counters.forEach(function (counter) {
            counterObserver.observe(counter);
        });
    } else {
        counters.forEach(animateCounter);
    }

    var enableTilt = !prefersReducedMotion && window.matchMedia && window.matchMedia('(pointer:fine)').matches;
    if (enableTilt) {
        document.querySelectorAll('.tilt-card').forEach(function (card) {
            card.addEventListener('mousemove', function (event) {
                var rect = card.getBoundingClientRect();
                var x = event.clientX - rect.left;
                var y = event.clientY - rect.top;
                var centerX = rect.width / 2;
                var centerY = rect.height / 2;
                var rotateX = (y - centerY) / 18;
                var rotateY = (centerX - x) / 18;
                card.style.transform = 'perspective(1000px) rotateX(' + rotateX + 'deg) rotateY(' + rotateY + 'deg) translateY(-6px)';
            });

            card.addEventListener('mouseleave', function () {
                card.style.transform = '';
            });
        });
    }

    function highlightNav() {
        var scrollPos = window.scrollY + getNavbarOffset() + 20;
        var activeId = '';

        sections.forEach(function (section) {
            var top = section.offsetTop;
            var height = section.offsetHeight;
            if (scrollPos >= top && scrollPos < top + height) {
                activeId = section.getAttribute('id') || '';
            }
        });

        navLinks.forEach(function (link) {
            var isActive = activeId && link.getAttribute('href') === '#' + activeId;
            link.classList.toggle('active', isActive);
            if (isActive) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    function handleScroll() {
        updateNavbarState();
        updateScrollTopButton();
        updateReadingProgress();
        highlightNav();
    }

    window.addEventListener('scroll', handleScroll, { passive: true });
    window.addEventListener('resize', highlightNav);

    handleScroll();
});
