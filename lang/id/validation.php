<?php

return [
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'email' => 'Format email tidak valid.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'exists' => 'Pilihan :attribute tidak tersedia.',
    'unique' => ':Attribute sudah digunakan.',
    'in' => 'Pilihan :attribute tidak valid.',
    'date_format' => 'Format :attribute harus :format.',
    'before_or_equal' => ':Attribute melebihi batas tanggal yang diperbolehkan.',
    'after_or_equal' => ':Attribute lebih awal dari batas yang diperbolehkan.',
    'min' => [
        'numeric' => ':Attribute minimal :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],
    'max' => [
        'numeric' => ':Attribute maksimal :max.',
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'gte' => ['numeric' => 'Total tagihan minimal satu rupiah untuk setiap cicilan.'],
    'attributes' => [
        'name' => 'Nama',
        'email' => 'Email',
        'password' => 'Password',
        'channel' => 'Sumber hutang',
        'category_id' => 'Kategori',
        'debt_type_id' => 'Jenis hutang',
        'creditor' => 'Pemberi pinjaman',
        'count' => 'Jumlah cicilan',
        'total' => 'Total tagihan',
        'first_due' => 'Jatuh tempo pertama',
        'paid_on' => 'Tanggal bayar',
        'q' => 'Pencarian',
        'status' => 'Status',
    ],
];
