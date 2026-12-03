<?php

// Baseline prokers. Weekday: 0 = Minggu ... 6 = Sabtu. Jobdesc come from config('proker.divisions').

return [
    [
        'id' => 1,
        'nama' => 'Techfest UC 2026',
        'short' => 'Techfest UC',
        'jenis' => 'Ulangi',
        'status' => 'Berjalan',
        'ketupel' => 'Rafael Santoso',
        'hariH' => '2026-12-12',
        'lokasi' => 'Auditorium UC',
        'rencana' => 48500000,
        'realisasi' => 26850000,
        'divisions' => [
            [
                'name' => 'Event',
                'koor' => ['Felicia Hartono'],
                'anggota' => ['Angeline Chandra', 'Samuel Budiman', 'Natasha Gozali', 'Jessica Lau'],
            ],
            [
                'name' => 'Inventory',
                'koor' => ['Bryan Santoso'],
                'anggota' => ['Marcus Halim', 'Daniel Kurnia', 'Ricky Tanoto'],
            ],
            [
                'name' => 'People Relation',
                'koor' => ['Kevin Pratama'],
                'anggota' => ['Olivia Gunadi', 'Michael Sutanto'],
            ],
            [
                'name' => 'Marketing',
                'koor' => ['Stella Rahardja'],
                'anggota' => ['Aldo Wongso', 'Melissa Darmawan'],
            ],
            [
                'name' => 'PDD Dokum',
                'koor' => ['Valerie Susanto'],
                'anggota' => ['Jonathan Kurniawan', 'Bella Wirawan', 'Nathan Setiadi'],
            ],
            [
                'name' => 'PDD Design',
                'koor' => ['Clarissa Putri'],
                'anggota' => ['Grace Tanuwijaya', 'Sherly Antonius'],
            ],
            [
                'name' => 'Tech',
                'koor' => ['Andreas Gunawan'],
                'anggota' => ['Stefanus Wijaya', 'Timothy Lee', 'Christian Salim'],
            ],
        ],
        'rapat' => [
            ['scope' => 'pleno', 'day' => 4, 'time' => '19:00', 'place' => 'Zoom'],
            ['scope' => 'koor', 'day' => 1, 'time' => '20:00', 'place' => 'Ruang Himpunan'],
        ],
    ],
    [
        'id' => 2,
        'nama' => 'IMT Orientation Camp',
        'short' => 'Orientation Camp',
        'jenis' => 'Ulangi',
        'status' => 'Pembentukan panitia',
        'ketupel' => 'Kevin Pratama',
        'hariH' => '2026-12-20',
        'lokasi' => 'Pacet, Mojokerto',
        'rencana' => 22000000,
        'realisasi' => 3200000,
        'divisions' => [
            [
                'name' => 'Event',
                'koor' => ['Jessica Lau'],
                'anggota' => ['Kenneth Alamsyah', 'Natasha Gozali'],
            ],
            [
                'name' => 'Inventory',
                'koor' => [],
                'anggota' => ['Livia Santosa', 'Shania Widjaja'],
            ],
            [
                'name' => 'PDD Dokum',
                'koor' => ['Cindy Hermawan'],
                'anggota' => [],
            ],
            [
                'name' => 'Marketing',
                'koor' => [],
                'anggota' => [],
            ],
            [
                'name' => 'Tech',
                'koor' => ['Evelyn Kusnadi'],
                'anggota' => ['Andreas Gunawan'],
            ],
        ],
        'rapat' => [
            ['scope' => 'pleno', 'day' => 3, 'time' => '19:00', 'place' => 'Zoom'],
        ],
    ],
    [
        'id' => 3,
        'nama' => 'National Hackathon UC',
        'short' => 'Hackathon',
        'jenis' => 'Baru',
        'status' => 'Usulan',
        'ketupel' => null,
        'hariH' => '2027-01-18',
        'lokasi' => 'Auditorium UC',
        'rencana' => 35000000,
        'realisasi' => 0,
        'divisions' => [
            [
                'name' => 'Event',
                'koor' => [],
                'anggota' => [],
            ],
            [
                'name' => 'Tech',
                'koor' => [],
                'anggota' => [],
            ],
            [
                'name' => 'Marketing',
                'koor' => [],
                'anggota' => [],
            ],
        ],
        'rapat' => [],
    ],
    [
        'id' => 4,
        'nama' => 'IMT Class Meeting 2025',
        'short' => 'Class Meeting 2025',
        'jenis' => 'Ulangi',
        'status' => 'Selesai',
        'ketupel' => 'Jessica Lau',
        'hariH' => '2026-06-14',
        'lokasi' => 'Lapangan UC',
        'rencana' => 18000000,
        'realisasi' => 17400000,
        'divisions' => [
            [
                'name' => 'Event',
                'koor' => ['Samuel Budiman'],
                'anggota' => ['Kenneth Alamsyah'],
            ],
            [
                'name' => 'Inventory',
                'koor' => ['Daniel Kurnia'],
                'anggota' => ['Ricky Tanoto'],
            ],
            [
                'name' => 'PDD Dokum',
                'koor' => ['Bella Wirawan'],
                'anggota' => ['Reynaldo Tjandra'],
            ],
        ],
        'rapat' => [],
    ],
    [
        'id' => 5,
        'nama' => 'Webinar Series: Career Talk',
        'short' => 'Webinar Career Talk',
        'jenis' => 'Baru',
        'status' => 'Berjalan',
        'ketupel' => 'Olivia Gunadi',
        'hariH' => '2026-11-28',
        'lokasi' => 'Zoom',
        'rencana' => 6000000,
        'realisasi' => 2100000,
        'divisions' => [
            [
                'name' => 'Event',
                'koor' => ['Angeline Chandra'],
                'anggota' => ['Kenneth Alamsyah'],
            ],
            [
                'name' => 'PDD Design',
                'koor' => ['Vincent Oey'],
                'anggota' => ['Priscilla Halim'],
            ],
            [
                'name' => 'Tech',
                'koor' => ['Andreas Gunawan'],
                'anggota' => ['Hans Pangestu', 'Gabriel Tan'],
            ],
            [
                'name' => 'Marketing',
                'koor' => ['Michael Sutanto'],
                'anggota' => [],
            ],
        ],
        'rapat' => [
            ['scope' => 'pleno', 'day' => 2, 'time' => '20:00', 'place' => 'Zoom'],
        ],
    ],
    [
        'id' => 6,
        'nama' => 'Alumni Night IMT',
        'short' => 'Alumni Night',
        'jenis' => 'Ulangi',
        'status' => 'LPJ',
        'ketupel' => 'Marcus Halim',
        'hariH' => '2026-10-24',
        'lokasi' => 'Ciputra Hall',
        'rencana' => 15000000,
        'realisasi' => 14200000,
        'divisions' => [
            [
                'name' => 'Event',
                'koor' => ['Natasha Gozali'],
                'anggota' => ['Samuel Budiman'],
            ],
            [
                'name' => 'Inventory',
                'koor' => ['Livia Santosa'],
                'anggota' => ['Ricky Tanoto'],
            ],
            [
                'name' => 'PDD Dokum',
                'koor' => ['Reynaldo Tjandra'],
                'anggota' => ['Nathan Setiadi'],
            ],
        ],
        'rapat' => [],
    ],
    [
        'id' => 7,
        'nama' => 'IMT Futsal Cup',
        'short' => 'Futsal Cup',
        'jenis' => 'Baru',
        'status' => 'Usulan',
        'ketupel' => null,
        'hariH' => '2027-02-07',
        'lokasi' => 'GOR UC',
        'rencana' => 12000000,
        'realisasi' => 0,
        'divisions' => [
            [
                'name' => 'Event',
                'koor' => [],
                'anggota' => [],
            ],
            [
                'name' => 'Inventory',
                'koor' => [],
                'anggota' => [],
            ],
        ],
        'rapat' => [],
    ],
];
