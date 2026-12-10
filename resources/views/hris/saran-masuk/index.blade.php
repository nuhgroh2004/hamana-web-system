<div id="saran-masuk">
    <script type="application/json" data-hris-initial-data>@json($initialData ?? [])</script>
    <div class="pg">
        <h1>Saran Masuk</h1>
        <p class="ds">Daftar saran, kritik, dan pendapat yang masuk. Klik baris untuk melihat detail.</p>
        <div class="box">
            <div class="tw">
                <table>
                    <thead>
                        <tr><th>NIK</th><th>Nama</th><th>Waktu</th><th>Saran</th><th>Lampiran</th></tr>
                    </thead>
                    <tbody id="tb"></tbody>
                </table>
            </div>
            <div class="empty" id="empty" hidden>Belum ada saran masuk.</div>
            <div class="ft"><span id="cnt"></span><div class="pn" id="pn"></div></div>
        </div>
    </div>
</div>
