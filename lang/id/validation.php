<?php

return [
    'required' => ':attribute wajib diisi.',
    'required_if' => ':attribute wajib diisi.',
    'email' => ':attribute harus berupa email yang valid.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'unique' => ':attribute sudah dipakai.',
    'integer' => ':attribute harus berupa angka.',
    'min' => ['numeric' => ':attribute minimal :min.', 'string' => ':attribute minimal :min karakter.', 'file' => ':attribute minimal :min KB.'],
    'max' => ['numeric' => ':attribute maksimal :max.', 'string' => ':attribute maksimal :max karakter.', 'file' => ':attribute maksimal :max KB.'],
    'image' => ':attribute harus berupa gambar.',
    'date' => ':attribute bukan tanggal yang valid.',
    'date_format' => ':attribute tidak sesuai format.',
    'after_or_equal' => ':attribute tidak boleh tanggal yang sudah lewat.',
    'before' => ':attribute di luar rentang booking.',
    'in' => ':attribute tidak valid.',
    'regex' => 'Format :attribute tidak valid.',
    'url' => ':attribute harus berupa link yang valid.',
    'boolean' => ':attribute tidak valid.',
    'string' => ':attribute harus berupa teks.',
    'attributes' => [
        'customer_name' => 'Nama', 'customer_phone' => 'Nomor WhatsApp', 'service_id' => 'Layanan', 'barber_id' => 'Kapster',
        'date' => 'Tanggal', 'slot' => 'Jam', 'proof' => 'Bukti transfer', 'password' => 'Kata sandi', 'name' => 'Nama',
        'price' => 'Harga', 'address' => 'Alamat', 'option' => 'Cara bayar', 'final_price' => 'Total',
    ],
];
