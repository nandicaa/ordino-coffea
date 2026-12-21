<?php

return [
    'required' => ':Attribute wajib diisi.',
    'required_if' => ':Attribute wajib diisi.',
    'email' => ':Attribute harus berupa alamat email yang benar.',
    'unique' => ':Attribute sudah dipakai.',
    'min' => ['numeric' => ':Attribute minimal :min.', 'string' => ':Attribute minimal :min karakter.', 'array' => ':Attribute minimal berisi :min.', 'file' => ':Attribute minimal :min KB.'],
    'max' => ['numeric' => ':Attribute maksimal :max.', 'string' => ':Attribute maksimal :max karakter.', 'array' => ':Attribute maksimal berisi :max.', 'file' => ':Attribute maksimal :max KB.'],
    'integer' => ':Attribute harus berupa angka bulat.',
    'numeric' => ':Attribute harus berupa angka.',
    'in' => 'Pilihan :attribute tidak dikenal.',
    'date' => ':Attribute harus berupa tanggal.',
    'date_format' => 'Format :attribute harus :format.',
    'after' => ':Attribute harus setelah :date.',
    'confirmed' => 'Konfirmasi :attribute belum sama.',
    'image' => ':Attribute harus berupa gambar.',
    'url' => ':Attribute harus berupa alamat website yang benar.',
    'boolean' => ':Attribute harus ya atau tidak.',
    'array' => ':Attribute tidak valid.',
    'string' => ':Attribute harus berupa teks.',
    'attributes' => [
        'name' => 'nama', 'email' => 'email', 'password' => 'kata sandi', 'wa' => 'nomor WhatsApp', 'price' => 'harga', 'stock' => 'stok',
        'category' => 'kategori', 'description' => 'deskripsi', 'number' => 'nomor meja', 'capacity' => 'kapasitas', 'area' => 'area',
        'time' => 'jam tiba', 'date' => 'tanggal', 'party' => 'jumlah orang', 'cash' => 'modal awal', 'counted' => 'uang yang dihitung',
        'note' => 'catatan', 'hold_minutes' => 'lama tahan meja', 'res_open' => 'jam mulai reservasi', 'res_close' => 'jam selesai reservasi',
        'current' => 'kata sandi sekarang', 'res_date' => 'tanggal reservasi', 'res_time' => 'jam tiba', 'table_number' => 'nomor meja',
    ],
];
