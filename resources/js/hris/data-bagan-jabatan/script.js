const initializedRoots = new WeakSet();

function initBaganJabatan() {
    const root = document.getElementById('data-bagan-jabatan');

    if (!root || initializedRoots.has(root)) {
        return;
    }

    initializedRoots.add(root);

    var API = '/api/data-admin/bagan-jabatan',
        $ = function (id) {
            return root.querySelector('#' + id);
        },
        data = JSON.parse($('data-bagan-jabatan-initial-data').textContent),
        tree = data.tree,
        employees = data.employees || [],
        pick = null,
        MIN_ZOOM = 0.5, MAX_ZOOM = 2, ZOOM_STEP = 0.1, zoom = 1;

    function setZoom(value) {
        zoom = Math.max(MIN_ZOOM, Math.min(MAX_ZOOM, Math.round(value * 10) / 10));
        $('tree').style.setProperty('--zoom', zoom);
        $('zoom-reset').textContent = Math.round(zoom * 100) + '%';
        $('zoom-out').disabled = zoom <= MIN_ZOOM;
        $('zoom-in').disabled = zoom >= MAX_ZOOM;
    }

    function errMsg(e) {
        var errors = e && e.response && e.response.data && e.response.data.errors,
            first = errors ? Object.keys(errors)[0] : null;

        return first ? errors[first][0] : (e && e.response && e.response.data && e.response.data.message) || 'Data gagal diproses.';
    }

    function fail(e, title) {
        window.Alert.error(errMsg(e), title || 'Gagal menyimpan');
    }

    function pakaiTree(res) {
        tree = res.data.data;
        pick = null;
        render();
    }

    function all(n, p, out) {
        out = out || [];
        out.push({ n: n, p: p });
        n.children.forEach(function (x) {
            all(x, n, out);
        });
        return out;
    }

    function find(id) {
        return all(tree, null).filter(function (o) {
            return o.n.id === id;
        })[0];
    }

    function holder(emp) {
        return all(tree, null).filter(function (o) {
            return o.n.employees.some(function (e) {
                return e.id === emp;
            });
        })[0];
    }

    function place(emp, id) {
        var target = find(id);

        if (!target) {
            return;
        }

        if (target.n.employees.some(function (e) { return e.id === emp; })) {
            pick = null;
            render();
            return;
        }

        window.axios
            .post(API + '/' + id + '/pegawai', { employee_id: emp })
            .then(pakaiTree)
            .catch(function (e) {
                pick = null;
                render();
                fail(e, 'Gagal menempatkan pegawai');
            });
    }

    function unplace(emp) {
        var h = holder(emp);

        if (!h) {
            pick = null;
            render();
            return;
        }

        window.axios
            .delete(API + '/' + h.n.id + '/pegawai/' + emp)
            .then(pakaiTree)
            .catch(function (e) {
                pick = null;
                render();
                fail(e, 'Gagal melepas pegawai');
            });
    }

    function move(id, to) {
        var a = find(id);

        if (!a || !a.p || id === to) {
            return;
        }

        if (all(a.n, null).some(function (o) {
            return o.n.id === to;
        })) {
            pick = null;
            render();
            return;
        }

        window.axios
            .put(API + '/' + id + '/pindah', { parent_id: to })
            .then(pakaiTree)
            .catch(function (e) {
                pick = null;
                render();
                fail(e, 'Gagal memindahkan jabatan');
            });
    }

    function drop(item, id) {
        if (item.k === 'e') {
            place(item.v, id);
        } else {
            move(item.v, id);
        }
    }

    function el(tag, cls, text) {
        var e = document.createElement(tag);

        if (cls) {
            e.className = cls;
        }

        if (text != null) {
            e.textContent = text;
        }

        return e;
    }

    function draggable(e, item) {
        e.draggable = true;
        e.ondragstart = function (ev) {
            ev.stopPropagation();
            ev.dataTransfer.setData('text', JSON.stringify(item));
            ev.dataTransfer.effectAllowed = 'move';
        };
    }

    function same(item) {
        return pick && pick.k === item.k && pick.v === item.v;
    }

    function choose(item) {
        pick = same(item) ? null : item;
        render();
    }

    function ikon(b, id, teks) {
        var tpl = $(id);

        b.textContent = '';
        if (tpl) {
            b.appendChild(tpl.content.cloneNode(true));
        }
        if (teks) {
            b.appendChild(document.createTextNode(teks));
        }
    }

    function card(emp) {
        var item = { k: 'e', v: emp.id },
            b = el('button', 'card' + (same(item) ? ' sel' : ''), emp.nama);

        b.type = 'button';
        b.dataset.i = emp.nama.charAt(0);
        draggable(b, item);
        return b;
    }

    function node(n, isRoot) {
        var li = el('li'),
            d = el('div', 'node'),
            t = el('input', 'title');

        t.value = n.nama;
        t.title = n.nama;
        t.setAttribute('aria-label', 'Nama jabatan');
        t.onchange = function () {
            var v = t.value.trim();

            if (!v) {
                t.value = n.nama;
                return;
            }

            if (v === n.nama) {
                return;
            }

            window.axios
                .put(API + '/' + n.id, { nama: v })
                .then(pakaiTree)
                .catch(function (e) {
                    t.value = n.nama;
                    fail(e, 'Gagal mengubah nama jabatan');
                });
        };
        t.onclick = function (ev) {
            if (!pick) {
                ev.stopPropagation();
            }
        };

        var slot = el('div', 'slot');

        if (!n.employees.length) {
            slot.appendChild(el('button', 'empty', 'Kosong'));
        }

        n.employees.forEach(function (emp) {
            var c = card(emp);

            c.onclick = function (ev) {
                ev.stopPropagation();
                if (pick && !same({ k: 'e', v: emp.id }) && !(pick.k === 'e' && n.employees.some(function (e) { return e.id === pick.v; }))) {
                    drop(pick, n.id);
                } else {
                    choose({ k: 'e', v: emp.id });
                }
            };
            slot.appendChild(c);
        });

        var acts = el('div', 'acts'),
            add = el('button', null, '+ Bawahan');

        add.type = 'button';
        add.onclick = function (ev) {
            ev.stopPropagation();
            window.axios
                .post(API, { parent_id: n.id, nama: 'Jabatan baru' })
                .then(pakaiTree)
                .catch(function (e) {
                    fail(e, 'Gagal menambah jabatan');
                });
        };
        acts.appendChild(add);

        if (!isRoot) {
            var g = el('button', 'grip' + (same({ k: 'n', v: n.id }) ? ' sel' : ''), 'Pindah');

            g.type = 'button';
            draggable(g, { k: 'n', v: n.id });
            g.onclick = function (ev) {
                ev.stopPropagation();
                choose({ k: 'n', v: n.id });
            };

            var del = el('button', 'del', 'Hapus');

            del.type = 'button';
            del.title = 'Bawahannya naik ke atasan';
            del.onclick = function (ev) {
                ev.stopPropagation();
                window.Alert.confirm({
                    title: 'Hapus jabatan?',
                    message: 'Jabatan "' + n.nama + '" akan dihapus. Bawahan langsungnya naik ke jabatan atasan.',
                    yes: 'Hapus',
                    no: 'Batal',
                    danger: true,
                }).then(function (ok) {
                    if (!ok) {
                        return;
                    }

                    window.axios
                        .delete(API + '/' + n.id)
                        .then(function (res) {
                            pakaiTree(res);
                            return window.Alert.success('Jabatan "' + n.nama + '" berhasil dihapus.', 'Terhapus');
                        })
                        .catch(function (e) {
                            fail(e, 'Gagal menghapus jabatan');
                        });
                });
            };
            acts.appendChild(g);
            acts.appendChild(del);
        }

        ikon(add, 'bgj-ic-plus', 'Bawahan');
        if (!isRoot) {
            ikon(g, 'bgj-ic-move', 'Pindah');
            ikon(del, 'bgj-ic-trash');
            del.setAttribute('aria-label', 'Hapus jabatan');
        }

        var nh = el('div', 'nh'),
            jml = el('span', 'badge', n.employees.length);

        jml.title = n.employees.length + ' orang';
        nh.appendChild(t);
        nh.appendChild(jml);
        d.appendChild(nh);
        d.appendChild(slot);
        d.appendChild(acts);
        d.onclick = function () {
            if (pick) {
                drop(pick, n.id);
            }
        };
        d.ondragover = function (ev) {
            ev.preventDefault();
            d.classList.add('over');
        };
        d.ondragleave = function () {
            d.classList.remove('over');
        };
        d.ondrop = function (ev) {
            ev.preventDefault();
            d.classList.remove('over');
            var x = read(ev);
            if (x) {
                drop(x, n.id);
            }
        };
        li.appendChild(d);

        if (n.children.length) {
            var ul = el('ul');
            n.children.forEach(function (x) {
                ul.appendChild(node(x));
            });
            li.appendChild(ul);
        }

        return li;
    }

    function read(ev) {
        try {
            var x = JSON.parse(ev.dataTransfer.getData('text'));
            return x && x.k ? x : null;
        } catch (e) {
            return null;
        }
    }

    function saring() {
        var k = $('qk').value.trim().toLowerCase(),
            j = $('qj').value.trim().toLowerCase();

        $('list').querySelectorAll('.card').forEach(function (c) {
            c.hidden = c.textContent.toLowerCase().indexOf(k) < 0;
        });
        $('tree').querySelectorAll('.node').forEach(function (node) {
            var title = node.querySelector('.title').value.toLowerCase(),
                cardHit = false;

            node.querySelectorAll('.slot .card').forEach(function (c) {
                var name = c.textContent.toLowerCase(),
                    hit = !!j && name.indexOf(j) >= 0;

                c.classList.toggle('hit', hit);
                if (hit) {
                    cardHit = true;
                }
            });
            node.classList.toggle('hit', (!!j && title.indexOf(j) >= 0) || cardHit);
        });
    }

    function arahkanKeKartu() {
        var box = $('tree'),
            target = box.querySelector('.node .card.hit') || box.querySelector('.node.hit');

        if (target) {
            target.scrollIntoView({ block: 'center', inline: 'center', behavior: 'instant' });
        }
    }

    function render() {
        var box = $('tree'),
            x = box.scrollLeft,
            y = box.scrollTop,
            lx = $('list').scrollLeft,
            ul = el('ul');

        ul.appendChild(node(tree, true));
        box.innerHTML = '';
        box.appendChild(ul);

        $('list').innerHTML = '';
        var avail = employees.filter(function (emp) {
            return !holder(emp.id);
        });

        avail.forEach(function (emp) {
            var c = card(emp);

            c.onclick = function (ev) {
                ev.stopPropagation();
                choose({ k: 'e', v: emp.id });
            };
            $('list').appendChild(c);
        });

        if (!employees.length) {
            $('list').textContent = 'Belum ada data pegawai aktif.';
        } else if (!avail.length) {
            $('list').textContent = 'Semua sudah ditempatkan.';
        }

        $('count').textContent = avail.length + ' karyawan tersedia';
        saring();
        box.scrollLeft = x;
        box.scrollTop = y;
        $('list').scrollLeft = lx;
    }

    $('qk').oninput = function () {
        saring();
    };
    $('qj').oninput = function () {
        saring();
        arahkanKeKartu();
    };
    $('side').onclick = function (ev) {
        if (ev.target.tagName !== 'INPUT' && pick && pick.k === 'e') {
            unplace(pick.v);
        }
    };
    $('side').ondragover = function (ev) {
        ev.preventDefault();
    };
    $('side').ondrop = function (ev) {
        ev.preventDefault();
        var x = read(ev);
        if (x && x.k === 'e') {
            unplace(x.v);
        }
    };
    $('zoom-in').onclick = function () {
        setZoom(zoom + ZOOM_STEP);
    };
    $('zoom-out').onclick = function () {
        setZoom(zoom - ZOOM_STEP);
    };
    $('zoom-reset').onclick = function () {
        setZoom(1);
    };
    $('tree').addEventListener('wheel', function (ev) {
        if (!ev.ctrlKey) {
            return;
        }
        ev.preventDefault();
        setZoom(zoom + (ev.deltaY < 0 ? ZOOM_STEP : -ZOOM_STEP));
    }, { passive: false });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            pick = null;
            render();
        }
    });

    render();
    setZoom(1);
    $('tree').scrollLeft = ($('tree').scrollWidth - $('tree').clientWidth) / 2;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBaganJabatan);
} else {
    initBaganJabatan();
}

document.addEventListener('livewire:navigated', initBaganJabatan);
