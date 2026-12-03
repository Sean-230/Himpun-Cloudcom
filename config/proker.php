<?php

return [
    // Divisions a proker committee can switch on. jobdesc h = days before Hari-H (negative = after Hari-H).
    'divisions' => [
        [
            'name' => 'Event',
            'desc' => 'Rundown, konsep acara, pembicara dan talent',
            'jobdesc' => [
                ['title' => 'Finalisasi konsep dan master rundown', 'h' => 30],
                ['title' => 'Brief pembicara dan talent', 'h' => 21],
                ['title' => 'Gladi bersih', 'h' => 3],
                ['title' => 'Koordinasi on-site hari-H', 'h' => 0],
            ],
        ],
        [
            'name' => 'Inventory',
            'desc' => 'Venue, logistik, peralatan dan panggung',
            'jobdesc' => [
                ['title' => 'Booking venue dan izin penggunaan', 'h' => 35],
                ['title' => 'Daftar kebutuhan alat dan pengadaan', 'h' => 21],
                ['title' => 'Setup panggung dan sound', 'h' => 1],
                ['title' => 'Pembongkaran dan pengembalian alat', 'h' => -2],
            ],
        ],
        [
            'name' => 'People Relation',
            'desc' => 'Humas, izin kampus dan tamu undangan',
            'jobdesc' => [
                ['title' => 'Surat izin kampus dan perizinan', 'h' => 35],
                ['title' => 'Undangan tamu dan pembicara', 'h' => 21],
                ['title' => 'Penyambutan tamu hari-H', 'h' => 0],
            ],
        ],
        [
            'name' => 'Marketing',
            'desc' => 'Promosi, penjualan tiket dan sponsor',
            'jobdesc' => [
                ['title' => 'Rancangan campaign dan target tiket', 'h' => 30],
                ['title' => 'Proposal sponsor terkirim', 'h' => 28],
                ['title' => 'Penjualan tiket dibuka', 'h' => 21],
                ['title' => 'Laporan sponsor dan tiket', 'h' => -3],
            ],
        ],
        [
            'name' => 'PDD Dokum',
            'desc' => 'Foto, video dan aftermovie',
            'jobdesc' => [
                ['title' => 'Rencana liputan dan shotlist', 'h' => 14],
                ['title' => 'Dokumentasi hari-H (foto dan video)', 'h' => 0],
                ['title' => 'Aftermovie rilis', 'h' => -14],
            ],
        ],
        [
            'name' => 'PDD Design',
            'desc' => 'Logo, poster dan banner',
            'jobdesc' => [
                ['title' => 'Key visual dan logo proker', 'h' => 35],
                ['title' => 'Poster, banner dan feeds', 'h' => 28],
                ['title' => 'Tiket, name tag dan backdrop', 'h' => 10],
            ],
        ],
        [
            'name' => 'Tech',
            'desc' => 'Landing page, registrasi dan QR check-in',
            'jobdesc' => [
                ['title' => 'Landing page dan registrasi', 'h' => 28],
                ['title' => 'Sistem QR check-in', 'h' => 10],
                ['title' => 'Uji coba sistem', 'h' => 5],
                ['title' => 'Rekap data peserta', 'h' => -2],
            ],
        ],
    ],
];
