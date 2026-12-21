<?php

declare(strict_types=1);

$jumlah = [
    'required' => 'Jumlah wajib diisi.',
    'integer' => 'Jumlah harus berupa bilangan bulat.',
    'min' => 'Jumlah harus lebih dari nol.',
    'max' => 'Jumlah terlalu besar.',
];

return [
    'required' => ':attribute wajib diisi.',
    'max' => ['string' => ':attribute maksimal :max karakter.'],
    'date_format' => 'Format :attribute tidak valid.',

    'custom' => [
        'tanggal' => [
            'date_format' => 'Format tanggal tidak valid.',
            'before_or_equal' => 'Tanggal tidak boleh melebihi hari ini.',
        ],
        'jumlah' => $jumlah,
        'tanggal_kedaluwarsa' => [
            'required' => 'Tanggal kedaluwarsa wajib diisi untuk barang ini.',
            'date_format' => 'Format tanggal kedaluwarsa tidak valid.',
            'after' => 'Tanggal kedaluwarsa harus setelah hari ini. Barang kedaluwarsa tidak boleh diterima.',
            'prohibited' => 'Barang ini tidak memiliki tanggal kedaluwarsa. Kosongkan isian ini.',
        ],
        'hasil_pemeriksaan' => [
            'required' => 'Pilih hasil pemeriksaan fisik barang.',
            'in' => 'Pilih hasil pemeriksaan fisik barang.',
        ],
        'tanggal_awal' => ['date_format' => 'Format tanggal awal tidak valid.'],
        'tanggal_akhir' => ['date_format' => 'Format tanggal akhir tidak valid.'],
    ],

    'attributes' => [
        'tanggal' => 'Tanggal',
        'nama_pemasok' => 'Nama pemasok',
        'no_surat_jalan' => 'Nomor surat jalan',
        'nama_peminta' => 'Nama peminta',
        'tanggal_awal' => 'Tanggal awal',
        'tanggal_akhir' => 'Tanggal akhir',
    ],
];
