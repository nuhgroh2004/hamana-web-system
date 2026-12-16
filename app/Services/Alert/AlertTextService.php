<?php

namespace App\Services\Alert;

class AlertTextService
{
    /**
     * Teks bawaan tiap alert. Nilai yang dioper (tidak null/kosong)
     * menimpa teks bawaan, sehingga pemanggil cukup mengubah teksnya.
     */
    public function get(string $type, array $overrides = []): array
    {
        $defaults = [
            'confirm' => [
                'title' => __('Apakah Anda yakin?'),
                'message' => __('Lanjutkan proses ini?'),
                'yes' => __('Ya'),
                'no' => __('Tidak'),
            ],
            'success' => [
                'title' => __('Berhasil'),
                'message' => __('Proses berhasil dilakukan.'),
                'ok' => 'OK',
            ],
            'error' => [
                'title' => __('Gagal'),
                'message' => __('Terjadi kesalahan. Silakan coba lagi.'),
                'ok' => __('Tutup'),
            ],
            'save' => [
                'title' => __('Simpan data?'),
                'message' => __('Data yang Anda isi akan disimpan.'),
                'yes' => __('Ya, simpan'),
                'no' => __('Tidak'),
            ],
            'update' => [
                'title' => __('Ubah data?'),
                'message' => __('Perubahan yang Anda buat akan menggantikan data sebelumnya.'),
                'yes' => __('Ya, ubah'),
                'no' => __('Tidak'),
            ],
            'logout' => [
                'title' => __('Keluar dari akun?'),
                'message' => __('Anda harus masuk kembali untuk mengakses halaman ini.'),
                'yes' => __('Ya, keluar'),
                'no' => __('Batal'),
            ],
        ];

        return array_replace(
            $defaults[$type] ?? [],
            array_filter($overrides, fn ($value) => $value !== null && $value !== '')
        );
    }
}
