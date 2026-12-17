const initPayrollGeneratePayrollRoots = new WeakSet();

function initPayrollGeneratePayroll() {
    const root = document.getElementById('payroll-generate-payroll');

    if (!root || initPayrollGeneratePayrollRoots.has(root)) {
        return;
    }

    initPayrollGeneratePayrollRoots.add(root);
    const $ = (id) => document.getElementById(id);
    const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const history = JSON.parse($('gp-history').textContent);
    const menu = $('gp-menu');
    const chevron = $('gp-chevron').innerHTML;
    const iconView = $('gp-icon-view').innerHTML;
    const iconEdit = $('gp-icon-edit').innerHTML;
    const iconDelete = $('gp-icon-delete').innerHTML;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const esc = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    const localDate = (value) => {
        const [year, month, day] = value.split('-').map(Number);
        return new Date(year, month - 1, day);
    };
    const formatDate = (value) => localDate(value).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
    const formatMonth = (value) => localDate(value).toLocaleDateString('id-ID', {
        month: 'long',
        year: 'numeric',
    });
    const formatTime = (value) => value
        ? new Date(value).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })
        : '-';
    const say = (message) => {
        const toast = $('toast');
        toast.textContent = message;
        toast.classList.add('on');
        clearTimeout(toast.timer);
        toast.timer = setTimeout(() => toast.classList.remove('on'), 3000);
    };
    const setDefaults = () => {
        const now = new Date();
        const iso = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
        $('dr').value = iso(new Date(now.getFullYear(), now.getMonth() - 1, 16));
        $('sd').value = iso(new Date(now.getFullYear(), now.getMonth(), 15));
        updateLabel();
    };
    const updateLabel = () => {
        $('bln').textContent = $('sd').value ? formatMonth($('sd').value) : '-';
    };
    const renderHistory = () => {
        $('tb').innerHTML = history.length
            ? history.map((row) => '<tr>' +
                '<td class="ac">Tersimpan</td>' +
                '<td data-l="Di-generate Oleh">' + esc(row.user) + '</td>' +
                '<td data-l="Periode">' + formatDate(row.dari) + '<span class="mute">&nbsp;s/d&nbsp;</span>' + formatDate(row.sampai) + '</td>' +
                '<td data-l="Label Bulan"><span class="lbl">' + months[row.bulan - 1] + ' ' + row.tahun + '</span></td>' +
                '<td data-l="Waktu Generate" class="mute">' + formatTime(row.at) + '</td>' +
                '<td class="ac" data-l="Aksi"><button type="button" class="btn sm" data-history-menu="' + esc(row.id) + '" aria-haspopup="menu" aria-expanded="false">Aksi ' + chevron + '</button></td>' +
                '</tr>').join('')
            : '<tr class="empty-r"><td colspan="6" class="empty">Belum ada payroll yang disimpan.</td></tr>';
    };

    let activeMenuButton = null;
    const closeHistoryMenu = () => {
        menu.hidden = true;
        if (activeMenuButton) {
            activeMenuButton.setAttribute('aria-expanded', 'false');
        }
        activeMenuButton = null;
    };
    const openHistoryMenu = (button) => {
        const id = button.dataset.historyMenu;
        menu.innerHTML =
            '<button type="button" role="menuitem" data-history-action="view" data-id="' + esc(id) + '">' + iconView + '<span>Lihat</span></button>' +
            '<button type="button" role="menuitem" data-history-action="edit" data-id="' + esc(id) + '">' + iconEdit + '<span>Edit</span></button>' +
            '<hr role="separator">' +
            '<button type="button" role="menuitem" class="rm" data-history-action="delete" data-id="' + esc(id) + '">' + iconDelete + '<span>Hapus</span></button>';
        menu.hidden = false;
        activeMenuButton = button;
        button.setAttribute('aria-expanded', 'true');

        const bounds = button.getBoundingClientRect();
        const width = menu.offsetWidth;
        const height = menu.offsetHeight;
        const left = Math.max(8, Math.min(bounds.left, window.innerWidth - width - 8));
        const top = bounds.bottom + height + 8 <= window.innerHeight
            ? bounds.bottom + 4
            : Math.max(8, bounds.top - height - 4);
        menu.style.left = left + 'px';
        menu.style.top = top + 'px';
    };
    const deleteHistory = async (id, button) => {
        const row = history.find((item) => String(item.id) === String(id));
        if (!row) {
            return;
        }

        const confirmed = await window.Alert.confirm({
            title: 'Hapus payroll?',
            message: 'Payroll ' + months[row.bulan - 1] + ' ' + row.tahun + ', seluruh rinciannya, dan slip gaji akan dihapus permanen.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        });
        if (!confirmed) {
            return;
        }

        button.disabled = true;
        try {
            const response = await fetch('/api/generate-payroll/' + encodeURIComponent(id), {
                method: 'DELETE',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
            });
            const result = await response.json();

            if (!response.ok) {
                const validationMessage = Object.values(result.errors || {}).flat()[0];
                throw new Error(validationMessage || result.message || 'Payroll gagal dihapus.');
            }

            await window.Alert.success('Payroll dan seluruh slip terkait berhasil dihapus.', 'Berhasil');
            window.location.href = result.redirect_url;
        } catch (error) {
            window.Alert.error(error.message || 'Payroll gagal dihapus.', 'Gagal menghapus');
            button.disabled = false;
        }
    };

    root.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-history-menu]');
        if (toggle) {
            if (activeMenuButton === toggle) {
                closeHistoryMenu();
            } else {
                closeHistoryMenu();
                openHistoryMenu(toggle);
            }
            return;
        }

        const action = event.target.closest('[data-history-action]');
        if (!action || !menu.contains(action)) {
            return;
        }

        const id = action.dataset.id;
        const name = action.dataset.historyAction;
        closeHistoryMenu();

        if (name === 'view' || name === 'edit') {
            window.location.href = '/modul/generate-payroll/priview?draft_id=' +
                encodeURIComponent(id) + '&mode=' + name;
        } else if (name === 'delete') {
            deleteHistory(id, action);
        }
    });

    document.addEventListener('click', (event) => {
        if (activeMenuButton && !menu.contains(event.target) && !event.target.closest('[data-history-menu]')) {
            closeHistoryMenu();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && activeMenuButton) {
            closeHistoryMenu();
            activeMenuButton.focus();
        }
    });
    window.addEventListener('resize', closeHistoryMenu);

    $('dr').addEventListener('input', updateLabel);
    $('sd').addEventListener('input', updateLabel);
    $('go').addEventListener('click', async () => {
        const dari = $('dr').value;
        const sampai = $('sd').value;

        if (!dari || !sampai) {
            say('Tanggal wajib diisi.');
            return;
        }
        if (dari > sampai) {
            say('Tanggal awal tidak boleh melebihi tanggal akhir.');
            return;
        }

        const button = $('go');
        const spinner = $('gp-spinner');
        let redirecting = false;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        spinner.hidden = false;
        $('gt').textContent = 'Memproses...';
        try {
            const response = await fetch('/api/generate-payroll/preview', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ dari, sampai }),
            });
            const result = await response.json();

            if (!response.ok) {
                const validationMessage = Object.values(result.errors || {}).flat()[0];
                throw new Error(validationMessage || result.message || 'Payroll gagal dibuat.');
            }
            if (!result.preview_url) {
                throw new Error('Server tidak mengembalikan alamat preview payroll.');
            }

            redirecting = true;
            window.location.href = result.preview_url;
        } catch (error) {
            say(error.message || 'Payroll gagal dibuat.');
        } finally {
            if (!redirecting) {
                button.disabled = false;
                button.removeAttribute('aria-busy');
                spinner.hidden = true;
                $('gt').textContent = 'Generate';
            }
        }
    });

    setDefaults();
    renderHistory();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPayrollGeneratePayroll);
} else {
    initPayrollGeneratePayroll();
}

document.addEventListener('livewire:navigated', initPayrollGeneratePayroll);
