(function () {
    var current = null;

    function place(menu, btn) {
        var rect = btn.getBoundingClientRect();
        var gap = 4;

        menu.style.minWidth = rect.width + 'px';
        menu.style.visibility = 'hidden';
        menu.hidden = false;

        var height = menu.offsetHeight;
        var width = menu.offsetWidth;
        var below = window.innerHeight - rect.bottom;
        var top = below < height + gap && rect.top > height + gap ? rect.top - height - gap : rect.bottom + gap;

        menu.style.top = Math.max(8, top) + 'px';
        menu.style.left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8)) + 'px';
        menu.style.visibility = '';
    }

    function closeMenu(focusButton) {
        if (!current) {
            return;
        }

        var wrap = current;
        var btn = wrap.querySelector('.pr-status-btn');
        var menu = wrap.querySelector('.pr-status-menu');

        menu.hidden = true;
        btn.setAttribute('aria-expanded', 'false');
        current = null;

        if (focusButton) {
            btn.focus({ preventScroll: true });
        }
    }

    function openMenu(wrap, focusSelected) {
        if (current && current !== wrap) {
            closeMenu(false);
        }

        var btn = wrap.querySelector('.pr-status-btn');
        var menu = wrap.querySelector('.pr-status-menu');

        current = wrap;
        btn.setAttribute('aria-expanded', 'true');
        place(menu, btn);

        if (focusSelected) {
            var target = menu.querySelector('.pr-status-opt.on') || menu.querySelector('.pr-status-opt');

            if (target) {
                target.focus();
            }
        }
    }

    function apply(wrap, value) {
        var btn = wrap.querySelector('.pr-status-btn');
        var label = btn.querySelector('.pr-status-label');
        var option = wrap.querySelector('.pr-status-opt[data-value="' + value + '"]');

        wrap.dataset.current = value;

        btn.classList.remove('belum', 'sudah');
        btn.classList.add(value);

        if (option) {
            label.textContent = option.querySelector('.pr-status-opt-label').textContent;
        }

        wrap.querySelectorAll('.pr-status-opt').forEach(function (item) {
            var on = item.dataset.value === value;

            item.classList.toggle('on', on);
            item.setAttribute('aria-selected', on ? 'true' : 'false');
        });
    }

    function choose(option) {
        var wrap = option.closest('.pr-status');
        var value = option.dataset.value;

        closeMenu(true);

        if (!wrap || wrap.classList.contains('saving') || value === wrap.dataset.current) {
            return;
        }

        wrap.classList.add('saving');

        fetch(wrap.dataset.url, {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ status: value }),
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('status gagal disimpan');
                }

                apply(wrap, value);
            })
            .catch(function () {
                if (window.Alert) {
                    window.Alert.error('Status gagal diperbarui.');
                }
            })
            .finally(function () {
                wrap.classList.remove('saving');
            });
    }

    document.addEventListener('click', function (event) {
        var btn = event.target.closest('.pr-status-btn');

        if (btn) {
            var wrap = btn.closest('.pr-status');

            if (current === wrap) {
                closeMenu(true);
            } else {
                openMenu(wrap, false);
            }

            return;
        }

        var option = event.target.closest('.pr-status-opt');

        if (option) {
            choose(option);
            return;
        }

        // Klik di dalam dropdown (mis. area menu) bukan navigasi baris.
        if (event.target.closest('.pr-status')) {
            return;
        }

        if (current) {
            closeMenu(false);
        }

        var row = event.target.closest('.pr-list tr[data-href]');

        if (row) {
            window.location.href = row.dataset.href;
        }
    });

    document.addEventListener('keydown', function (event) {
        var btn = event.target.closest('.pr-status-btn');

        if (btn) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();

                var wrap = btn.closest('.pr-status');
                openMenu(wrap, true);

                if (event.key === 'ArrowUp') {
                    var options = wrap.querySelectorAll('.pr-status-opt');

                    options[options.length - 1].focus();
                }
            }

            return;
        }

        if (current) {
            var items = Array.prototype.slice.call(current.querySelectorAll('.pr-status-opt'));
            var index = items.indexOf(document.activeElement);

            if (event.key === 'Escape') {
                event.preventDefault();
                closeMenu(true);
                return;
            }

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();

                var step = event.key === 'ArrowDown' ? 1 : -1;

                items[(index + step + items.length) % items.length].focus();
                return;
            }

            if (event.key === 'Home' || event.key === 'End') {
                event.preventDefault();
                items[event.key === 'Home' ? 0 : items.length - 1].focus();
                return;
            }
        }

        // Baris hanya terbuka dengan Enter saat fokus ada di baris itu sendiri.
        if (event.key === 'Enter') {
            var row = event.target.closest('.pr-list tr[data-href]');

            if (row && event.target === row) {
                window.location.href = row.dataset.href;
            }
        }
    });

    window.addEventListener('resize', function () {
        closeMenu(false);
    });

    window.addEventListener(
        'scroll',
        function () {
            closeMenu(false);
        },
        true,
    );
})();
