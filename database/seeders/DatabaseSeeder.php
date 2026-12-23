<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Siswa;
use App\Models\Kategori;
use App\Models\Inputaspirasi;
use App\Models\Aspirasi;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create admin user (username: admin, password: 1)
        Admin::create([
            'Username' => 'admin',
            'Password' => Hash::make('1'),
            'Telp' => '081234567890',
            'Email' => 'admin@school.id',
            'Hak' => 'Admin',
        ]);

        // Create petugas user
        Admin::create([
            'Username' => 'petugas',
            'Password' => Hash::make('1'),
            'Telp' => '081234567891',
            'Email' => 'petugas@school.id',
            'Hak' => 'Petugas',
        ]);

        // Create categories
        $categories = [
            'Kerusakan Kelas',
            'Toilet',
            'Kantin',
            'Laboratorium',
            'Perpustakaan',
            'Lapangan Olahraga',
            'Ruang Guru',
            'Parkir',
            'Lainnya',
        ];

        foreach ($categories as $cat) {
            Kategori::create(['Ket_Kategori' => $cat]);
        }

        // Create dummy students
        $students = [
            ['nis' => '1001', 'nama' => 'Ahmad Rizki', 'kelas' => '10A', 'telepon' => '081234567001', 'tgl_lahir' => '2008-05-15'],
            ['nis' => '1002', 'nama' => 'Siti Nurhaliza', 'kelas' => '10B', 'telepon' => '081234567002', 'tgl_lahir' => '2008-07-22'],
            ['nis' => '1003', 'nama' => 'Budi Santoso', 'kelas' => '11A', 'telepon' => '081234567003', 'tgl_lahir' => '2007-03-10'],
            ['nis' => '1004', 'nama' => 'Dewi Sartika', 'kelas' => '11B', 'telepon' => '081234567004', 'tgl_lahir' => '2007-11-05'],
            ['nis' => '1005', 'nama' => 'Eko Prasetyo', 'kelas' => '12A', 'telepon' => '081234567005', 'tgl_lahir' => '2006-09-18'],
            ['nis' => '1006', 'nama' => 'Fitri Handayani', 'kelas' => '12B', 'telepon' => '081234567006', 'tgl_lahir' => '2006-01-30'],
            ['nis' => '1007', 'nama' => 'Gunawan Wibowo', 'kelas' => '10A', 'telepon' => '081234567007', 'tgl_lahir' => '2008-08-12'],
            ['nis' => '1008', 'nama' => 'Hani Pratiwi', 'kelas' => '11A', 'telepon' => '081234567008', 'tgl_lahir' => '2007-04-25'],
        ];

        foreach ($students as $s) {
            Siswa::create([
                'NIS' => $s['nis'],
                'Nama' => $s['nama'],
                'Kelas' => $s['kelas'],
                'Telepon' => $s['telepon'],
                'TglLahir' => $s['tgl_lahir'],
                'Password' => Hash::make('1'),
            ]);
        }

        // Create dummy reports
        $reports = [
            [
                'nis' => '1001',
                'idk' => 1,
                'lokasi' => 'Ruang Kelas 10A',
                'ket' => 'AC bocor, air menetes ke meja siswa',
                'status' => 'Menunggu',
                'urgensi' => 'Tinggi',
                'foto' => '',
                'tanggal' => '2026-12-01 08:30:00',
            ],
            [
                'nis' => '1002',
                'idk' => 2,
                'lokasi' => 'Toilet Lantai 2',
                'ket' => 'Kran air tidak bisa ditutup, air terus mengalir',
                'status' => 'Proses',
                'urgensi' => 'Sedang',
                'foto' => '',
                'tanggal' => '2026-12-05 10:15:00',
            ],
            [
                'nis' => '1003',
                'idk' => 3,
                'lokasi' => 'Kantin Sekolah',
                'ket' => 'Meja makan pecah, berbahaya bagi siswa',
                'status' => 'Selesai',
                'urgensi' => 'Tinggi',
                'foto' => '',
                'tanggal' => '2026-12-10 12:00:00',
            ],
            [
                'nis' => '1004',
                'idk' => 4,
                'lokasi' => 'Lab IPA',
                'ket' => 'Mikroskop rusak, tidak bisa digunakan praktikum',
                'status' => 'Menunggu',
                'urgensi' => 'Sedang',
                'foto' => '',
                'tanggal' => '2026-12-12 09:45:00',
            ],
            [
                'nis' => '1005',
                'idk' => 5,
                'lokasi' => 'Perpustakaan',
                'ket' => 'Lemari buku roboh, buku-buku tersebar',
                'status' => 'Proses',
                'urgensi' => 'Tinggi',
                'foto' => '',
                'tanggal' => '2026-12-15 14:20:00',
            ],
            [
                'nis' => '1006',
                'idk' => 6,
                'lokasi' => 'Lapangan Olahraga',
                'ket' => 'Rumput tidak dipotong, lapangan tidak rata',
                'status' => 'Selesai',
                'urgensi' => 'Rendah',
                'foto' => '',
                'tanggal' => '2026-12-18 07:30:00',
            ],
            [
                'nis' => '1007',
                'idk' => 7,
                'lokasi' => 'Ruang Guru',
                'ket' => 'Proyektor tidak menyala, lampu indikator mati',
                'status' => 'Menunggu',
                'urgensi' => 'Sedang',
                'foto' => '',
                'tanggal' => '2026-12-20 11:00:00',
            ],
            [
                'nis' => '1008',
                'idk' => 8,
                'lokasi' => 'Area Parkir',
                'ket' => 'Lampu parkir mati total saat malam hari',
                'status' => 'Proses',
                'urgensi' => 'Tinggi',
                'foto' => '',
                'tanggal' => '2026-12-22 18:45:00',
            ],
        ];

        foreach ($reports as $r) {
            $report = Inputaspirasi::create([
                'NIS' => $r['nis'],
                'IDK' => $r['idk'],
                'Lokasi' => $r['lokasi'],
                'Ket' => $r['ket'],
                'Status' => $r['status'],
                'Urgensi' => $r['urgensi'],
                'Foto' => $r['foto'],
                'TanggalLaporan' => $r['tanggal'],
            ]);

            // Add some chat messages for reports
            if (in_array($report->IDPelaporan, [1, 2, 3, 5])) {
                // Student message
                Aspirasi::create([
                    'IDPelaporan' => $report->IDPelaporan,
                    'IDA' => 1,
                    'Feedback' => 'Mohon segera ditindaklanjuti',
                    'Foto' => null,
                ]);

                // Admin/Petugas reply
                Aspirasi::create([
                    'IDPelaporan' => $report->IDPelaporan,
                    'IDA' => 0,
                    'Feedback' => 'Sudah diteruskan ke tim teknis',
                    'Foto' => null,
                ]);
            }
        }
    }
}
