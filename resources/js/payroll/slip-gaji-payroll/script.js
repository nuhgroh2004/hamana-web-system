const initPayrollSlipGajiRoots = new WeakSet();

function initPayrollSlipGaji() {
    const root = document.getElementById('payroll-slip-gaji');

    if (!root || initPayrollSlipGajiRoots.has(root)) {
        return;
    }

    initPayrollSlipGajiRoots.add(root);
    const $ = (id) => document.getElementById(id);
    const data = JSON.parse($('ps-data').textContent);
    const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const selected = data.selected || { bulan: new Date().getMonth() + 1, tahun: new Date().getFullYear() };
    const years = [...new Set((data.periods || []).map((period) => period.tahun))];
    if (!years.includes(selected.tahun)) {
        years.push(selected.tahun);
    }
    years.sort((a, b) => b - a);
    const esc = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    const wholeMoney = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const decimalMoney = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const formatMoney = (value) => Number.isInteger(Number(value))
        ? wholeMoney.format(value)
        : decimalMoney.format(value);
    const previewIcon = $('ps-preview-icon').innerHTML;
    const downloadIcon = $('ps-download-icon').innerHTML;
    const rows = data.data || [];

    $('bl').innerHTML = months.map((month, index) =>
        '<option value="' + (index + 1) + '"' + (index + 1 === selected.bulan ? ' selected' : '') + '>' + month + '</option>'
    ).join('');
    $('th').innerHTML = years.map((year) =>
        '<option value="' + year + '"' + (year === selected.tahun ? ' selected' : '') + '>' + year + '</option>'
    ).join('');

    const filteredRows = () => {
        const query = $('q').value.trim().toLocaleLowerCase('id');
        return rows.filter((row) =>
            !query ||
            row.nama.toLocaleLowerCase('id').includes(query) ||
            row.nik.toLocaleLowerCase('id').includes(query)
        );
    };
    const render = () => {
        const shown = filteredRows();
        $('tb').innerHTML = shown.length
            ? shown.map((row, index) => '<tr>' +
                '<td class="no">' + (index + 1) + '</td>' +
                '<td class="dt"><div class="nk">' + esc(row.nik) + '</div><div class="nm">' + esc(row.nama) + '</div><div class="jb">' + esc(row.jabatan) + '</div></td>' +
                '<td data-l="Bulan/Tahun">' + String(row.bulan).padStart(2, '0') + ' / ' + row.tahun + '</td>' +
                '<td class="n" data-l="Gaji Pokok">' + formatMoney(row.pokok) + '</td>' +
                '<td class="n" data-l="Tunjangan Gaji Tetap">' + formatMoney(row.tetap) + '</td>' +
                '<td class="n" data-l="Tunjangan Variabel">' + formatMoney(row.variabel) + '</td>' +
                '<td class="n" data-l="Tunjangan Lainnya">' + formatMoney(row.lain) + '</td>' +
                '<td class="n" data-l="Manfaat">' + formatMoney(row.manfaat) + '</td>' +
                '<td class="n" data-l="Potongan">' + formatMoney(row.potongan) + '</td>' +
                '<td class="n" data-l="Total">' + formatMoney(row.total) + '</td>' +
                '<td class="n bs" data-l="Gaji Bersih">' + formatMoney(row.bersih) + '</td>' +
                '<td class="ac"><a class="ib" href="' + esc(row.pdf) + '" target="_blank" rel="noopener" aria-label="Preview slip gaji" title="Preview">' + previewIcon + '</a>' +
                '<a class="ib dl" href="' + esc(row.download) + '" aria-label="Unduh slip gaji" title="Unduh">' + downloadIcon + '</a></td>' +
                '</tr>').join('')
            : '<tr class="er"><td colspan="12" class="empty" style="display:block;text-align:center">Tidak ada data slip gaji untuk filter ini.</td></tr>';

        $('ft').textContent = 'Menampilkan ' + shown.length + ' slip gaji — ' + months[selected.bulan - 1] + ' ' + selected.tahun;
    };
    const changePeriod = () => {
        const params = new URLSearchParams({ bulan: $('bl').value, tahun: $('th').value });
        window.location.href = window.location.pathname + '?' + params.toString();
    };

    $('bl').addEventListener('change', changePeriod);
    $('th').addEventListener('change', changePeriod);
    $('q').addEventListener('input', render);
    render();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPayrollSlipGaji);
} else {
    initPayrollSlipGaji();
}

document.addEventListener('livewire:navigated', initPayrollSlipGaji);
