@php
    $data = $initialData ?? ['tetap' => [], 'kontrak' => [], 'outsourcing' => [], 'magang' => []];
    $tabs = [
        'tetap' => [
            'label' => __('Karyawan Tetap'),
            'empty' => __('Belum ada data karyawan tetap.'),
        ],
        'kontrak' => [
            'label' => __('Karyawan Kontrak'),
            'empty' => __('Belum ada karyawan kontrak. Isi Durasi PKWT pada data pegawai untuk menandai karyawan kontrak.'),
        ],
        'outsourcing' => [
            'label' => __('Outsourcing'),
            'empty' => __('Belum ada data karyawan outsourcing.'),
        ],
        'magang' => [
            'label' => __('Magang'),
            'empty' => __('Belum ada data karyawan magang.'),
        ],
    ];
@endphp

<div id="data-kontrak-pegawai">
    <div class="pg">
        @include('hris.data-pegawai._tabs', ['tab' => 'kontrak'])
        <p class="ds">{{ __('Daftar karyawan tetap dan kontrak. Sisa kontrak dihitung dari tanggal bergabung sampai tanggal keluar.') }}</p>

        <div class="kt-tabs" role="tablist" aria-label="{{ __('Jenis karyawan') }}">
            @foreach ($tabs as $key => $tab)
                <button
                    type="button"
                    role="tab"
                    id="kt-tab-{{ $key }}"
                    data-ktab="{{ $key }}"
                    aria-controls="kt-panel-{{ $key }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                    tabindex="{{ $loop->first ? '0' : '-1' }}"
                >
                    {{ $tab['label'] }}
                </button>
            @endforeach
        </div>

        @foreach ($tabs as $key => $tab)
            @php $rows = $data[$key] ?? []; @endphp
            <section
                id="kt-panel-{{ $key }}"
                class="box"
                role="tabpanel"
                aria-labelledby="kt-tab-{{ $key }}"
                data-kpanel="{{ $key }}"
                @if (! $loop->first) hidden @endif
            >
                <div class="kt-bar"><b>{{ count($rows) }}</b> pegawai</div>
                @if (empty($rows))
                    <div class="empty">{{ $tab['empty'] }}</div>
                @else
                    <table class="kt-table">
                        <colgroup>
                            @if ($key === 'kontrak')
                                <col style="width: 8%">
                                <col style="width: 14%">
                                <col style="width: 10%">
                                <col style="width: 10%">
                                <col style="width: 9%">
                                <col style="width: 10%">
                                <col style="width: 10%">
                                <col style="width: 10%">
                                <col style="width: 9%">
                                <col style="width: 10%">
                            @else
                                <col style="width: 10%">
                                <col style="width: 20%">
                                <col style="width: 16%">
                                <col style="width: 14%">
                                <col style="width: 13%">
                                <col style="width: 15%">
                                <col style="width: 12%">
                            @endif
                        </colgroup>
                        <thead>
                            <tr>
                                <th>NIK</th>
                                <th>Nama</th>
                                <th>Jabatan</th>
                                <th>Departemen</th>
                                <th>Divisi</th>
                                <th>Tanggal Bergabung</th>
                                <th>Status</th>
                                @if ($key === 'kontrak')
                                    <th>Tanggal Keluar</th>
                                    <th>Durasi PKWT</th>
                                    <th>Sisa Kontrak</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td data-l="NIK">{{ $row['nik'] }}</td>
                                    <td data-l="Nama" class="nm">{{ $row['nama'] }}</td>
                                    <td data-l="Jabatan">{{ $row['jabatan'] ?: '-' }}</td>
                                    <td data-l="Departemen">{{ $row['departemen'] ?: '-' }}</td>
                                    <td data-l="Divisi">{{ $row['divisi'] ?: '-' }}</td>
                                    <td data-l="Tanggal Bergabung">{{ $row['tanggal_bergabung'] ?: '-' }}</td>
                                    <td data-l="Status">
                                        <span class="bdg{{ $row['aktif'] ? ' ok' : '' }}">{{ $row['status'] ?: '-' }}</span>
                                    </td>
                                    @if ($key === 'kontrak')
                                        <td data-l="Tanggal Keluar">{{ $row['tanggal_keluar'] ?: '-' }}</td>
                                        <td data-l="Durasi PKWT">{{ $row['durasi_pkwt'] ? $row['durasi_pkwt'].' bulan' : '-' }}</td>
                                        <td data-l="Sisa Kontrak">{{ $row['sisa_kontrak'] ?? '-' }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        @endforeach
    </div>
</div>
