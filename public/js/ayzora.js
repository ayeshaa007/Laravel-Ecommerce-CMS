(function () {
    'use strict';

    var doc = document;
    var root = doc.documentElement;
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var REVEAL = [
        '.page-header',
        '.filter-bar',
        '.cart-page > *:not(.page-header)',
        '.orders-page > *:not(.page-header)',
        '.order-items-page > *:not(.page-header)',
        '.checkout-layout > *',
        '.confirmation-page > *',
        '.profile-layout > *',
        '.page-head',
        '.section-heading',
        '.category-card',
        '.product-card',
        '.similar-card',
        '.promo',
        '.details-card',
        '.details-description',
        '.similar-section > h2',
        '.stat-card',
        '.action-card'
    ].join(',');

    var IMAGE_BOXES = '.product-image img, .similar-image img, .details-image img, .category-icon img, .hero-tile img, .drawer-thumb img';

    var CHECK_ICON = '<svg class="icon icon-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';

    var drawer = null;
    var lastFocus = null;
    var toastStack = null;

    function ready(fn) {
        if (doc.readyState === 'loading') {
            doc.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    function initReveal() {
        var nodes = Array.prototype.slice.call(doc.querySelectorAll(REVEAL));
        if (!nodes.length) {
            return;
        }

        var groups = new Map();
        nodes.forEach(function (node) {
            var list = groups.get(node.parentNode) || [];
            list.push(node);
            groups.set(node.parentNode, list);
        });
        groups.forEach(function (list) {
            list.forEach(function (node, index) {
                node.style.setProperty('--reveal-delay', Math.min(index, 9) * 70 + 'ms');
            });
        });

        if (reduced || !('IntersectionObserver' in window)) {
            nodes.forEach(function (node) {
                node.classList.add('is-visible');
            });
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0, rootMargin: '0px 0px -8% 0px' });

        nodes.forEach(function (node) {
            observer.observe(node);
        });
    }

    function initImages() {
        doc.querySelectorAll(IMAGE_BOXES).forEach(function (img) {
            if (img.complete) {
                return;
            }
            var box = img.parentElement;
            box.classList.add('img-loading');
            var done = function () {
                box.classList.remove('img-loading');
            };
            img.addEventListener('load', done, { once: true });
            img.addEventListener('error', done, { once: true });
        });
    }

    function initNav() {
        var navbar = doc.querySelector('.navbar');
        var navToggle = doc.querySelector('.nav-toggle');

        function setNav(open) {
            navbar.classList.toggle('open', open);
            navToggle.setAttribute('aria-expanded', String(open));
        }

        if (navbar && navToggle) {
            navToggle.addEventListener('click', function () {
                setNav(!navbar.classList.contains('open'));
            });
            navbar.querySelectorAll('.nav-links a').forEach(function (link) {
                link.addEventListener('click', function () {
                    setNav(false);
                });
            });
            window.addEventListener('resize', function () {
                if (window.innerWidth > 1000) {
                    setNav(false);
                }
            });
        }

        var dashboard = doc.querySelector('.dashboard');
        var sidebarToggle = doc.querySelector('.sidebar-toggle');

        function setSidebar(open) {
            dashboard.classList.toggle('sidebar-open', open);
            sidebarToggle.setAttribute('aria-expanded', String(open));
        }

        if (dashboard && sidebarToggle) {
            sidebarToggle.addEventListener('click', function () {
                setSidebar(!dashboard.classList.contains('sidebar-open'));
            });
            var overlay = doc.querySelector('.sidebar-overlay');
            if (overlay) {
                overlay.addEventListener('click', function () {
                    setSidebar(false);
                });
            }
            dashboard.querySelectorAll('.sidebar nav a').forEach(function (link) {
                link.addEventListener('click', function () {
                    setSidebar(false);
                });
            });
            doc.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    setSidebar(false);
                }
            });
        }
    }

    function focusables() {
        return Array.prototype.slice.call(
            drawer.querySelectorAll('a[href], button:not([disabled])')
        );
    }

    function openDrawer() {
        if (!drawer || drawer.classList.contains('is-open')) {
            return;
        }
        lastFocus = doc.activeElement;
        drawer.inert = false;
        drawer.setAttribute('aria-hidden', 'false');
        drawer.classList.add('is-open');
        doc.querySelector('.drawer-overlay').classList.add('is-open');
        root.classList.add('drawer-lock');
        window.setTimeout(function () {
            var close = drawer.querySelector('.drawer-close');
            if (close) {
                close.focus();
            }
        }, 60);
    }

    function closeDrawer() {
        if (!drawer || !drawer.classList.contains('is-open')) {
            return;
        }
        drawer.classList.remove('is-open');
        doc.querySelector('.drawer-overlay').classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        drawer.inert = true;
        root.classList.remove('drawer-lock');
        if (lastFocus && lastFocus.focus) {
            lastFocus.focus();
        }
    }

    function initDrawer() {
        drawer = doc.getElementById('cart-drawer');
        if (!drawer) {
            return;
        }
        drawer.inert = true;

        doc.addEventListener('click', function (event) {
            if (event.target.closest('[data-drawer-close]')) {
                closeDrawer();
                return;
            }
            var cartLink = event.target.closest('.navbar a.cart');
            if (cartLink && cartLink.pathname !== window.location.pathname) {
                event.preventDefault();
                openDrawer();
            }
        });

        doc.addEventListener('keydown', function (event) {
            if (!drawer.classList.contains('is-open')) {
                return;
            }
            if (event.key === 'Escape') {
                closeDrawer();
                return;
            }
            if (event.key === 'Tab') {
                var items = focusables();
                if (!items.length) {
                    return;
                }
                var first = items[0];
                var last = items[items.length - 1];
                if (event.shiftKey && doc.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && doc.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
    }

    function updateBadge(count) {
        var cartLink = doc.querySelector('.navbar a.cart');
        if (!cartLink) {
            return;
        }
        var badge = cartLink.querySelector('.cart-count');
        if (!badge) {
            badge = doc.createElement('span');
            badge.className = 'cart-count';
            cartLink.appendChild(badge);
        }
        badge.textContent = count;
        badge.classList.remove('bump');
        void badge.offsetWidth;
        badge.classList.add('bump');
    }

    function flashButton(button, original) {
        button.classList.remove('is-loading');
        button.classList.add('is-added');
        button.innerHTML = button.classList.contains('cart-button') ? CHECK_ICON + ' Added' : CHECK_ICON;
        window.setTimeout(function () {
            button.classList.remove('is-added');
            button.innerHTML = original;
            button.disabled = false;
        }, 1700);
    }

    function addToCart(form) {
        var button = form.querySelector('button[type="submit"]');
        if (!button || button.disabled) {
            return;
        }
        var original = button.innerHTML;
        button.classList.add('is-loading');
        button.disabled = true;

        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, status: response.status, data: data };
                });
            })
            .then(function (result) {
                if (result.ok) {
                    var content = doc.getElementById('cart-drawer-content');
                    if (content) {
                        content.innerHTML = result.data.html;
                    }
                    updateBadge(result.data.count);
                    flashButton(button, original);
                    openDrawer();
                } else if (result.status === 422) {
                    button.classList.remove('is-loading');
                    button.innerHTML = original;
                    button.disabled = false;
                    toast(result.data.message, 'error');
                } else {
                    throw new Error('request failed');
                }
            })
            .catch(function () {
                form.submit();
            });
    }

    function initForms() {
        doc.addEventListener('submit', function (event) {
            var form = event.target;
            if (!form.matches) {
                return;
            }

            if (form.matches('form[action*="/cart/add/"]') && 'fetch' in window && 'FormData' in window) {
                event.preventDefault();
                addToCart(form);
                return;
            }

            if (event.defaultPrevented) {
                return;
            }

            var button = form.querySelector('button[type="submit"]');
            if (button) {
                button.classList.add('is-loading');
                button.setAttribute('aria-busy', 'true');
                window.setTimeout(function () {
                    button.disabled = true;
                }, 0);
            }
        });

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                doc.querySelectorAll('.is-loading').forEach(function (element) {
                    element.classList.remove('is-loading');
                    element.disabled = false;
                    element.removeAttribute('aria-busy');
                });
            }
        });
    }

    function toast(message, type) {
        if (!toastStack) {
            toastStack = doc.createElement('div');
            toastStack.className = 'toast-stack';
            toastStack.setAttribute('aria-live', 'polite');
            doc.body.appendChild(toastStack);
        }

        var element = doc.createElement('div');
        element.className = 'toast toast-' + (type || 'success');
        element.setAttribute('role', type === 'error' ? 'alert' : 'status');
        element.textContent = message;
        toastStack.appendChild(element);

        window.requestAnimationFrame(function () {
            element.classList.add('is-in');
        });

        window.setTimeout(function () {
            element.classList.remove('is-in');
            window.setTimeout(function () {
                element.remove();
            }, 400);
        }, 4200);
    }

    function initToasts() {
        doc.querySelectorAll('.flash-success, .success-message').forEach(function (element) {
            var message = element.textContent.trim();
            if (message) {
                toast(message, 'success');
            }
            element.remove();
        });
    }

    function initHeroVideo() {
        var video = doc.querySelector('.hero-video');
        if (!video) {
            return;
        }
        if (reduced) {
            video.removeAttribute('autoplay');
            video.pause();
            return;
        }
        var playing = video.play();
        if (playing && playing.catch) {
            playing.catch(function () {});
        }
    }

    ready(function () {
        initReveal();
        initImages();
        initNav();
        initDrawer();
        initForms();
        initToasts();
        initHeroVideo();
    });
}());
