<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Akun Pihak Kampus (Admin Tunggal) & Mahasiswa
        $adminKampus = User::create([
            'name' => 'Admin Kampus (BIMA/BAA)',
            'email' => 'kampus@bakrie.ac.id',
            'nim_nip' => 'NIP-001',
            'organisasi_unit' => 'Pihak Kampus',
            'no_hp' => '081200000001',
            'role' => 'pihak_kampus',
            'password' => Hash::make('password'),
        ]);

        $mahasiswa = User::create([
            'name' => 'Anas Achmad Zuhdi',
            'email' => 'anas@student.bakrie.ac.id',
            'nim_nip' => '1252001001',
            'organisasi_unit' => 'HMTIF',
            'no_hp' => '081200000002',
            'role' => 'mahasiswa',
            'password' => Hash::make('password'),
        ]);

        // 2. Buat Master Ruangan (Gabungan Logbook BIMA & Jadwal Kuliah)
        $r1 = Room::create(['kode_ruangan' => 'R.01', 'nama_ruangan' => 'Ruang 1', 'gedung_lantai' => 'Kampus Utama', 'kapasitas' => 40, 'fasilitas' => 'Proyektor, AC, Whiteboard, Sound System']);
        $r2 = Room::create(['kode_ruangan' => 'R.02', 'nama_ruangan' => 'Ruang 2', 'gedung_lantai' => 'Kampus Utama', 'kapasitas' => 40, 'fasilitas' => 'Proyektor, AC, Whiteboard']);
        $r4 = Room::create(['kode_ruangan' => 'R.04', 'nama_ruangan' => 'Ruang 4', 'gedung_lantai' => 'Kampus Utama', 'kapasitas' => 35, 'fasilitas' => 'Proyektor, AC, Whiteboard']);
        $r6a = Room::create(['kode_ruangan' => 'R.06A', 'nama_ruangan' => 'Ruang 6A', 'gedung_lantai' => 'Kampus Utama', 'kapasitas' => 35, 'fasilitas' => 'Proyektor, AC, Whiteboard']);
        $r6b = Room::create(['kode_ruangan' => 'R.06B', 'nama_ruangan' => 'Ruang 6B', 'gedung_lantai' => 'Kampus Utama', 'kapasitas' => 35, 'fasilitas' => 'Proyektor, AC, Whiteboard']);
        $r8 = Room::create(['kode_ruangan' => 'R.08', 'nama_ruangan' => 'Ruang 8', 'gedung_lantai' => 'Kampus Utama', 'kapasitas' => 30, 'fasilitas' => 'Proyektor, AC']);
        $r10 = Room::create(['kode_ruangan' => 'R.10', 'nama_ruangan' => 'Ruang 10', 'gedung_lantai' => 'Kampus Utama', 'kapasitas' => 30, 'fasilitas' => 'Proyektor, AC']);
        $r11 = Room::create(['kode_ruangan' => 'R.11', 'nama_ruangan' => 'Ruang 11', 'gedung_lantai' => 'Kampus Utama', 'kapasitas' => 30, 'fasilitas' => 'Proyektor, AC']);
        $bt35 = Room::create(['kode_ruangan' => 'BT42-35', 'nama_ruangan' => 'Ruang 35 - BT42', 'gedung_lantai' => 'Bakrie Tower Lt. 42', 'kapasitas' => 45, 'fasilitas' => 'Smart TV, AC, Whiteboard']);
        $bt40 = Room::create(['kode_ruangan' => 'BT42-40', 'nama_ruangan' => 'Ruang 40 - BT42', 'gedung_lantai' => 'Bakrie Tower Lt. 42', 'kapasitas' => 45, 'fasilitas' => 'Smart TV, AC, Whiteboard']);
        $bt41 = Room::create(['kode_ruangan' => 'BT42-41', 'nama_ruangan' => 'Ruang 41 - BT42', 'gedung_lantai' => 'Bakrie Tower Lt. 42', 'kapasitas' => 45, 'fasilitas' => 'Smart TV, AC, Whiteboard']);
        $bt42 = Room::create(['kode_ruangan' => 'BT42-42', 'nama_ruangan' => 'Ruang 42 - BT42', 'gedung_lantai' => 'Bakrie Tower Lt. 42', 'kapasitas' => 45, 'fasilitas' => 'Smart TV, AC, Whiteboard']);

        // 3. Masukkan 7 Jadwal Kuliah Fisik Mingguan (1=Senin, 2=Selasa, 3=Rabu, 4=Kamis, 5=Jumat)
        ClassSchedule::create(['room_id' => $bt40->id, 'kode_mk' => 'INF504', 'nama_mk' => 'Manajemen Proyek Teknologi Informasi', 'nama_kelas' => 'INF51', 'hari_ke' => 1, 'jam_mulai' => '07:30:00', 'jam_selesai' => '10:00:00']);
        ClassSchedule::create(['room_id' => $bt35->id, 'kode_mk' => 'INF307', 'nama_mk' => 'Probabilitas dan Statistik', 'nama_kelas' => 'INF31', 'hari_ke' => 1, 'jam_mulai' => '13:00:00', 'jam_selesai' => '15:30:00']);
        ClassSchedule::create(['room_id' => $r6a->id, 'kode_mk' => 'INF306', 'nama_mk' => 'Kecerdasan Buatan', 'nama_kelas' => 'INF31', 'hari_ke' => 2, 'jam_mulai' => '07:30:00', 'jam_selesai' => '10:00:00']);
        ClassSchedule::create(['room_id' => $r6b->id, 'kode_mk' => 'INF302', 'nama_mk' => 'Basis Data I', 'nama_kelas' => 'INF31', 'hari_ke' => 3, 'jam_mulai' => '15:40:00', 'jam_selesai' => '18:10:00']);
        ClassSchedule::create(['room_id' => $r6a->id, 'kode_mk' => 'INF304', 'nama_mk' => 'Keamanan Sistem dan Jaringan', 'nama_kelas' => 'INF31', 'hari_ke' => 4, 'jam_mulai' => '10:10:00', 'jam_selesai' => '12:40:00']);
        ClassSchedule::create(['room_id' => $r6b->id, 'kode_mk' => 'INF301', 'nama_mk' => 'Rekayasa Perangkat Lunak', 'nama_kelas' => 'INF31', 'hari_ke' => 4, 'jam_mulai' => '15:40:00', 'jam_selesai' => '18:10:00']);
        ClassSchedule::create(['room_id' => $bt41->id, 'kode_mk' => 'INF303', 'nama_mk' => 'Pemrograman Bergerak dan Terdistribusi', 'nama_kelas' => 'INF31', 'hari_ke' => 5, 'jam_mulai' => '09:15:00', 'jam_selesai' => '11:45:00']);

        // 4. Masukkan Contoh Data Peminjaman dari Logbook Asli BIMA (Des 26) ke tabel bookings
        Booking::create([
            'user_id' => $mahasiswa->id,
            'room_id' => $r1->id,
            'approved_by' => $adminKampus->id,
            'prodi' => 'PSM',
            'event_name' => 'Latian Euphoria (PSM)',
            'description' => 'Latihan rutin paduan suara mahasiswa PSM (Data migrasi logbook BIMA, Kontak: 085781849448).',
            'participant_count' => 35,
            'equipment_needed' => 'Sound System, AC',
            'booking_date' => '2026-12-08',
            'start_time' => '18:30:00',
            'duration_hours' => 3,
            'end_time' => '21:30:00',
            'status' => 'approved',
            'admin_note' => 'Data migrasi logbook BIMA (Disetujui AF)',
            'source' => 'bima_logbook',
        ]);

        // Contoh peminjaman 2 ruangan dari Logbook BIMA (Ruang 1 & 2)
        foreach ([$r1->id, $r2->id] as $roomId) {
            Booking::create([
                'user_id' => $mahasiswa->id,
                'room_id' => $roomId,
                'approved_by' => $adminKampus->id,
                'prodi' => 'UKMA Tatra',
                'event_name' => 'Evaluasi Bulanan UKMA Tatra',
                'description' => 'Rapat evaluasi bulanan anggota UKMA Tatra (Data migrasi logbook BIMA, Kontak: 082213847370).',
                'participant_count' => 40,
                'equipment_needed' => 'Proyektor, Whiteboard',
                'booking_date' => '2026-12-12',
                'start_time' => '11:00:00',
                'duration_hours' => 3,
                'end_time' => '14:00:00',
                'status' => 'approved',
                'admin_note' => 'Data migrasi logbook BIMA (Disetujui MAS)',
                'source' => 'bima_logbook',
            ]);
        }
    }
}