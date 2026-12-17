const initializedRoots = new WeakSet();

function initBaganJabatan() {
    const root = document.getElementById('data-bagan-jabatan');

    if (!root || initializedRoots.has(root)) {
        return;
    }

    initializedRoots.add(root);

    var $ = function (id) {
        return root.querySelector('#' + id);
    };

    var NAMES = ["Andi Saputra", "Budi Santoso", "Citra Lestari", "Dewi Anggraini", "Eko Prasetyo", "Fitri Handayani", "Gilang Ramadhan", "Hendra Wijaya", "Indah Permata", "Joko Susilo", "Kartika Sari", "Lukman Hakim", "Maya Puspita", "Nanda Putri", "Rizky Pratama"];

    function N(id, t, c) {
        return { id: id, t: t, m: [], c: c || [] };
    }

    function awal() {
        return { seq: 2, root: N(1, "Presiden Direktur") };
    }

    var KEY = "bagan-jabatan-v2", S, pick = null,
        MIN_ZOOM = 0.5, MAX_ZOOM = 2, ZOOM_STEP = 0.1, zoom = 1;

    function setZoom(value) {
        zoom = Math.max(MIN_ZOOM, Math.min(MAX_ZOOM, Math.round(value * 10) / 10));
        $("tree").style.setProperty("--zoom", zoom);
        $("zoom-reset").textContent = Math.round(zoom * 100) + "%";
        $("zoom-out").disabled = zoom <= MIN_ZOOM;
        $("zoom-in").disabled = zoom >= MAX_ZOOM;
    }

    try {
        S = JSON.parse(localStorage.getItem(KEY));
    } catch (e) {}

    if (!S || !S.root) {
        S = awal();
    }

    // Data versi lama: satu orang per posisi.
    (function ubah(n) {
        if (!n.m) {
            n.m = n.e == null ? [] : [n.e];
            delete n.e;
        }
        n.c.forEach(ubah);
    })(S.root);

    function all(n, p, out) {
        out = out || [];
        out.push({ n: n, p: p });
        n.c.forEach(function (x) {
            all(x, n, out);
        });
        return out;
    }

    function find(id) {
        return all(S.root, null).filter(function (o) {
            return o.n.id === id;
        })[0];
    }

    function holder(i) {
        return all(S.root, null).filter(function (o) {
            return o.n.m.indexOf(i) >= 0;
        })[0];
    }

    function keluarkan(emp) {
        var h = holder(emp);
        if (h) {
            h.n.m.splice(h.n.m.indexOf(emp), 1);
        }
    }

    function save() {
        try {
            localStorage.setItem(KEY, JSON.stringify(S));
        } catch (e) {}
    }

    function change(fn) {
        fn();
        pick = null;
        save();
        render();
    }

    function place(emp, id) {
        if (find(id).n.m.indexOf(emp) >= 0) {
            pick = null;
            render();
            return;
        }
        change(function () {
            keluarkan(emp);
            find(id).n.m.push(emp);
        });
    }

    function unplace(emp) {
        if (holder(emp)) {
            change(function () {
                keluarkan(emp);
            });
        } else {
            pick = null;
            render();
        }
    }

    function move(id, to) {
        var a = find(id);
        if (!a.p || id === to) {
            return;
        }
        if (all(a.n, null).some(function (o) {
            return o.n.id === to;
        })) {
            pick = null;
            render();
            return;
        }
        change(function () {
            var x = find(id);
            x.p.c.splice(x.p.c.indexOf(x.n), 1);
            find(to).n.c.push(x.n);
        });
    }

    function drop(item, id) {
        if (item.k === "e") {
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
            ev.dataTransfer.setData("text", JSON.stringify(item));
            ev.dataTransfer.effectAllowed = "move";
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
        b.textContent = "";
        if (tpl) {
            b.appendChild(tpl.content.cloneNode(true));
        }
        if (teks) {
            b.appendChild(document.createTextNode(teks));
        }
    }

    function card(i, sub) {
        var item = { k: "e", v: i },
            b = el("button", "card" + (same(item) ? " sel" : ""), NAMES[i]);
        b.type = "button";
        if (sub) {
            b.appendChild(el("small", null, sub));
        }
        b.dataset.i = NAMES[i].charAt(0);
        draggable(b, item);
        return b;
    }

    function node(n, isRoot) {
        var li = el("li"),
            d = el("div", "node");
        var t = el("input", "title");
        t.value = n.t;
        t.title = n.t;
        t.setAttribute("aria-label", "Nama jabatan");
        t.onchange = function () {
            var v = t.value.trim();
            if (v) {
                change(function () {
                    find(n.id).n.t = v;
                });
            } else {
                t.value = n.t;
            }
        };
        t.onclick = function (ev) {
            if (!pick) {
                ev.stopPropagation();
            }
        };
        var slot = el("div", "slot");
        if (!n.m.length) {
            slot.appendChild(el("button", "empty", "Kosong"));
        }
        n.m.forEach(function (i) {
            var c = card(i);
            c.onclick = function (ev) {
                ev.stopPropagation();
                if (pick && !same({ k: "e", v: i }) && !(pick.k === "e" && n.m.indexOf(pick.v) >= 0)) {
                    drop(pick, n.id);
                } else {
                    choose({ k: "e", v: i });
                }
            };
            slot.appendChild(c);
        });
        var acts = el("div", "acts");
        var add = el("button", null, "+ Bawahan");
        add.type = "button";
        add.onclick = function (ev) {
            ev.stopPropagation();
            change(function () {
                find(n.id).n.c.push(N(S.seq++, "Jabatan baru"));
            });
        };
        acts.appendChild(add);
        if (!isRoot) {
            var g = el("button", "grip" + (same({ k: "n", v: n.id }) ? " sel" : ""), "Pindah");
            g.type = "button";
            draggable(g, { k: "n", v: n.id });
            g.onclick = function (ev) {
                ev.stopPropagation();
                choose({ k: "n", v: n.id });
            };
            var del = el("button", "del", "Hapus");
            del.type = "button";
            del.title = "Bawahannya naik ke atasan";
            del.onclick = function (ev) {
                ev.stopPropagation();
                change(function () {
                    var x = find(n.id),
                        a = x.p.c;
                    a.splice.apply(a, [a.indexOf(x.n), 1].concat(x.n.c));
                });
            };
            acts.appendChild(g);
            acts.appendChild(del);
        }
        ikon(add, "bgj-ic-plus", "Bawahan");
        if (!isRoot) {
            ikon(g, "bgj-ic-move", "Pindah");
            ikon(del, "bgj-ic-trash");
            del.setAttribute("aria-label", "Hapus jabatan");
        }
        var nh = el("div", "nh"),
            jml = el("span", "badge", n.m.length);
        jml.title = n.m.length + " orang";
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
            d.classList.add("over");
        };
        d.ondragleave = function () {
            d.classList.remove("over");
        };
        d.ondrop = function (ev) {
            ev.preventDefault();
            d.classList.remove("over");
            var x = read(ev);
            if (x) {
                drop(x, n.id);
            }
        };
        li.appendChild(d);
        if (n.c.length) {
            var ul = el("ul");
            n.c.forEach(function (x) {
                ul.appendChild(node(x));
            });
            li.appendChild(ul);
        }
        return li;
    }

    function read(ev) {
        try {
            var x = JSON.parse(ev.dataTransfer.getData("text"));
            return x && x.k ? x : null;
        } catch (e) {
            return null;
        }
    }

    function saring() {
        var k = $("qk").value.trim().toLowerCase(),
            j = $("qj").value.trim().toLowerCase();
        $("list").querySelectorAll(".card").forEach(function (c) {
            c.hidden = c.textContent.toLowerCase().indexOf(k) < 0;
        });
        $("tree").querySelectorAll(".node").forEach(function (node) {
            var title = node.querySelector(".title").value.toLowerCase(),
                cardHit = false;
            node.querySelectorAll(".slot .card").forEach(function (c) {
                var name = c.textContent.toLowerCase(),
                    hit = (!!j && name.indexOf(j) >= 0) || (!!k && name.indexOf(k) >= 0);
                c.classList.toggle("hit", hit);
                if (hit) {
                    cardHit = true;
                }
            });
            node.classList.toggle("hit", (!!j && title.indexOf(j) >= 0) || cardHit);
        });
    }

    function arahkanKeKartu() {
        var tree = $("tree"),
            target = tree.querySelector(".node .card.hit") || tree.querySelector(".node.hit");
        if (target) {
            target.scrollIntoView({ block: "center", inline: "center", behavior: "instant" });
        }
    }

    function render() {
        var box = $("tree"),
            x = box.scrollLeft,
            y = box.scrollTop,
            lx = $("list").scrollLeft,
            ul = el("ul");
        ul.appendChild(node(S.root, true));
        box.innerHTML = "";
        box.appendChild(ul);
        $("list").innerHTML = "";
        var used = 0;
        NAMES.forEach(function (nm, i) {
            if (holder(i)) {
                used++;
                return;
            }
            var c = card(i);
            c.onclick = function (ev) {
                ev.stopPropagation();
                choose({ k: "e", v: i });
            };
            $("list").appendChild(c);
        });
        if (used === NAMES.length) {
            $("list").textContent = "Semua sudah ditempatkan.";
        }
        $("count").textContent = (NAMES.length - used) + " karyawan tersedia";
        saring();
        box.scrollLeft = x;
        box.scrollTop = y;
        $("list").scrollLeft = lx;
    }

    $("qk").oninput = function () {
        saring();
        arahkanKeKartu();
    };
    $("qj").oninput = function () {
        saring();
        arahkanKeKartu();
    };
    $("side").onclick = function (ev) {
        if (ev.target.tagName !== "INPUT" && pick && pick.k === "e") {
            unplace(pick.v);
        }
    };
    $("side").ondragover = function (ev) {
        ev.preventDefault();
    };
    $("side").ondrop = function (ev) {
        ev.preventDefault();
        var x = read(ev);
        if (x && x.k === "e") {
            unplace(x.v);
        }
    };
    $("zoom-in").onclick = function () {
        setZoom(zoom + ZOOM_STEP);
    };
    $("zoom-out").onclick = function () {
        setZoom(zoom - ZOOM_STEP);
    };
    $("zoom-reset").onclick = function () {
        setZoom(1);
    };
    $("tree").addEventListener("wheel", function (ev) {
        if (!ev.ctrlKey) {
            return;
        }
        ev.preventDefault();
        setZoom(zoom + (ev.deltaY < 0 ? ZOOM_STEP : -ZOOM_STEP));
    }, { passive: false });
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            pick = null;
            render();
        }
    });

    render();
    setZoom(1);
    $("tree").scrollLeft = ($("tree").scrollWidth - $("tree").clientWidth) / 2;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBaganJabatan);
} else {
    initBaganJabatan();
}

document.addEventListener('livewire:navigated', initBaganJabatan);
