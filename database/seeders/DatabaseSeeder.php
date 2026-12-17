<?php

namespace Database\Seeders;

use App\Models\Aspirasi;
use App\Models\BalasanAspirasi;
use App\Models\FotoLaporan;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\TindakLanjut;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::create([
            'name' => 'Admin SIGAP',
            'email' => 'admin@example.com',
            'nik' => '-',
            'no_telp' => '-',
            'password' => 'password',
            'role' => 'admin',
            'status_akun' => true,
        ]);
    }

    // /**
    //  * Run the database seeders.
    //  */
    // public function run(): void
    // {
    //     if (app()->environment('production')) {
    //         return;
    //     }

    //     $usersByRole = $this->seedUsers();
    //     $categories = $this->seedCategories();

    //     $this->seedLaporans($usersByRole, $categories);
    //     $this->seedAspirasi($usersByRole);
    // }

    // /**
    //  * @return array{admin: list<User>, petugas: list<User>, masyarakat: list<User>}
    //  */
    // private function seedUsers(): array
    // {
    //     $users = [
    //         ['name' => 'Admin SIGAP', 'email' => 'admin@example.com', 'role' => 'admin'],
    //         ['name' => 'Petugas SIGAP 1', 'email' => 'petugas@example.com', 'role' => 'petugas'],
    //         ['name' => 'Petugas SIGAP 2', 'email' => 'petugas2@example.com', 'role' => 'petugas'],
    //         ['name' => 'Masyarakat SIGAP 1', 'email' => 'masyarakat1@example.com', 'role' => 'masyarakat'],
    //         ['name' => 'Masyarakat SIGAP 2', 'email' => 'masyarakat2@example.com', 'role' => 'masyarakat'],
    //         ['name' => 'Masyarakat SIGAP 3', 'email' => 'masyarakat3@example.com', 'role' => 'masyarakat'],
    //         ['name' => 'Masyarakat SIGAP 4', 'email' => 'masyarakat4@example.com', 'role' => 'masyarakat'],
    //         ['name' => 'Masyarakat SIGAP 5', 'email' => 'masyarakat5@example.com', 'role' => 'masyarakat'],
    //         ['name' => 'Masyarakat SIGAP 6', 'email' => 'masyarakat6@example.com', 'role' => 'masyarakat'],
    //         ['name' => 'Masyarakat SIGAP 7', 'email' => 'masyarakat7@example.com', 'role' => 'masyarakat'],
    //     ];

    //     $usersByRole = [
    //         'admin' => [],
    //         'petugas' => [],
    //         'masyarakat' => [],
    //     ];

    //     foreach ($users as $index => $userData) {
    //         $user = User::query()->updateOrCreate(
    //             ['email' => $userData['email']],
    //             [
    //                 'name' => $userData['name'],
    //                 'nik' => '327203180707'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
    //                 'no_telp' => '0812345678'.str_pad((string) ($index + 90), 2, '0', STR_PAD_LEFT),
    //                 'password' => 'password',
    //                 'role' => $userData['role'],
    //                 'status_akun' => true,
    //             ],
    //         );

    //         $usersByRole[$userData['role']][] = $user;
    //     }

    //     return $usersByRole;
    // }

    // /**
    //  * @return list<KategoriLaporan>
    //  */
    // private function seedCategories(): array
    // {
    //     $categoryNames = [
    //         'Infrastruktur',
    //         'Kebersihan Lingkungan',
    //         'Keamanan',
    //         'Kesehatan',
    //         'Pelayanan Publik',
    //     ];

    //     $categories = [];

    //     foreach ($categoryNames as $categoryName) {
    //         $categories[] = KategoriLaporan::query()->updateOrCreate(
    //             ['nama_kategori' => $categoryName],
    //         );
    //     }

    //     return $categories;
    // }

    // /**
    //  * @param  array{admin: list<User>, petugas: list<User>, masyarakat: list<User>}  $usersByRole
    //  * @param  list<KategoriLaporan>  $categories
    //  */
    // private function seedLaporans(array $usersByRole, array $categories): void
    // {
    //     $topics = [
    //         ['title' => 'Jalan berlubang', 'description' => 'Permukaan jalan mengalami kerusakan dan membahayakan pengguna jalan.'],
    //         ['title' => 'Lampu penerangan padam', 'description' => 'Lampu penerangan umum tidak menyala pada malam hari.'],
    //         ['title' => 'Drainase tersumbat', 'description' => 'Saluran drainase tersumbat dan air tidak mengalir dengan lancar.'],
    //         ['title' => 'Penumpukan sampah', 'description' => 'Sampah rumah tangga menumpuk dan belum diangkut sesuai jadwal.'],
    //         ['title' => 'Kebocoran pipa air', 'description' => 'Pipa distribusi air mengalami kebocoran dan mengganggu pasokan warga.'],
    //         ['title' => 'Pohon rawan tumbang', 'description' => 'Pohon di tepi jalan terlihat miring dan berpotensi membahayakan.'],
    //         ['title' => 'Rambu lalu lintas rusak', 'description' => 'Rambu lalu lintas rusak sehingga informasi bagi pengguna jalan tidak jelas.'],
    //         ['title' => 'Fasilitas umum rusak', 'description' => 'Fasilitas umum memerlukan pemeriksaan dan perbaikan agar dapat digunakan.'],
    //         ['title' => 'Gangguan keamanan lingkungan', 'description' => 'Warga meminta pemeriksaan atas gangguan keamanan di lingkungan sekitar.'],
    //         ['title' => 'Keterlambatan pelayanan administrasi', 'description' => 'Warga mengalami keterlambatan dalam memperoleh pelayanan administrasi.'],
    //     ];

    //     $locations = [
    //         'Jalan Melati, RT 01/RW 01',
    //         'Jalan Mawar, RT 02/RW 01',
    //         'Jalan Kenanga, RT 03/RW 01',
    //         'Jalan Anggrek, RT 01/RW 02',
    //         'Jalan Dahlia, RT 02/RW 02',
    //         'Jalan Cempaka, RT 03/RW 02',
    //         'Jalan Flamboyan, RT 01/RW 03',
    //         'Jalan Teratai, RT 02/RW 03',
    //         'Jalan Kamboja, RT 03/RW 03',
    //         'Jalan Merpati, RT 04/RW 03',
    //     ];

    //     $statuses = ['menunggu', 'verifikasi', 'proses', 'tolak', 'selesai'];
    //     $responses = [
    //         'menunggu' => 'Laporan telah diterima dan sedang menunggu verifikasi petugas.',
    //         'verifikasi' => 'Petugas sedang memeriksa informasi dan lokasi yang dilaporkan.',
    //         'proses' => 'Laporan telah diverifikasi dan sedang ditangani oleh petugas.',
    //         'tolak' => 'Laporan belum dapat ditindaklanjuti karena informasi pada contoh data belum memenuhi verifikasi.',
    //         'selesai' => 'Penanganan laporan telah selesai dan kondisi lokasi sudah diperiksa kembali.',
    //     ];
    //     $fotoPaths = [
    //         'nI30zwIKAKNoxoBYk0lO51CUAyX9gkEpFpQpkbzG.jpg',
    //         'WQ4Ak1MFWwo13F0QDdrMmHlDO2MNgIr2etCK4VEO.jpg',
    //     ];

    //     for ($index = 0; $index < 100; $index++) {
    //         $number = str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
    //         $topic = $topics[intdiv($index, count($locations))];
    //         $location = $locations[$index % count($locations)];
    //         $status = $statuses[$index % count($statuses)];
    //         $title = "{$topic['title']} di {$location} ({$number})";

    //         $laporan = Laporan::query()->updateOrCreate(
    //             ['judul_laporan' => $title],
    //             [
    //                 'user_id' => $usersByRole['masyarakat'][$index % count($usersByRole['masyarakat'])]->id,
    //                 'kategori_laporan_id' => $categories[intdiv($index, 20)]->id,
    //                 'deskripsi_laporan' => "{$topic['description']} Mohon petugas melakukan pengecekan dan penanganan di {$location}, Desa Sukamaju.",
    //                 'alamat' => "{$location}, Desa Sukamaju",
    //                 'status_laporan' => $status,
    //                 'catatan_petugas' => $responses[$status],
    //             ],
    //         );

    //         FotoLaporan::query()->updateOrCreate(
    //             ['laporan_id' => $laporan->id],
    //             ['foto_path' => $fotoPaths[$index % count($fotoPaths)]],
    //         );

    //         if (in_array($status, ['proses', 'tolak', 'selesai'], true)) {
    //             TindakLanjut::query()->updateOrCreate(
    //                 ['laporan_id' => $laporan->id],
    //                 [
    //                     'user_id' => $usersByRole['petugas'][$index % count($usersByRole['petugas'])]->id,
    //                     'status' => $status === 'tolak' ? 'batal' : $status,
    //                     'keterangan' => match ($status) {
    //                         'proses' => "Petugas telah menjadwalkan pemeriksaan lapangan untuk laporan {$number}.",
    //                         'tolak' => "Tindak lanjut dihentikan setelah pemeriksaan laporan {$number}.",
    //                         'selesai' => "Pemeriksaan dan penanganan laporan {$number} telah diselesaikan.",
    //                     },
    //                 ],
    //             );
    //         }
    //     }
    // }

    // /**
    //  * @param  array{admin: list<User>, petugas: list<User>, masyarakat: list<User>}  $usersByRole
    //  */
    // private function seedAspirasi(array $usersByRole): void
    // {
    //     $topics = [
    //         ['title' => 'Penataan taman warga', 'proposal' => 'penataan taman agar menjadi ruang terbuka yang nyaman'],
    //         ['title' => 'Penambahan tempat sampah', 'proposal' => 'penambahan tempat sampah terpilah di area umum'],
    //         ['title' => 'Kegiatan posyandu', 'proposal' => 'penambahan jadwal kegiatan posyandu untuk warga'],
    //         ['title' => 'Akses internet lingkungan', 'proposal' => 'penyediaan akses internet pada ruang belajar warga'],
    //         ['title' => 'Perbaikan saluran air', 'proposal' => 'perbaikan saluran air untuk mengurangi genangan'],
    //         ['title' => 'Penerangan jalan lingkungan', 'proposal' => 'penambahan lampu penerangan di jalan lingkungan'],
    //         ['title' => 'Pasar produk UMKM', 'proposal' => 'penyelenggaraan pasar berkala untuk produk UMKM'],
    //         ['title' => 'Taman baca masyarakat', 'proposal' => 'penyediaan taman baca dengan koleksi buku untuk anak'],
    //         ['title' => 'Ruang penyeberangan aman', 'proposal' => 'pembuatan fasilitas penyeberangan yang lebih aman'],
    //         ['title' => 'Informasi layanan kesehatan', 'proposal' => 'penyebaran informasi jadwal layanan kesehatan warga'],
    //     ];

    //     $locations = [
    //         'Jalan Melati, RT 01/RW 01',
    //         'Jalan Mawar, RT 02/RW 01',
    //         'Jalan Kenanga, RT 03/RW 01',
    //         'Jalan Anggrek, RT 01/RW 02',
    //         'Jalan Dahlia, RT 02/RW 02',
    //         'Jalan Cempaka, RT 03/RW 02',
    //         'Jalan Flamboyan, RT 01/RW 03',
    //         'Jalan Teratai, RT 02/RW 03',
    //         'Jalan Kamboja, RT 03/RW 03',
    //         'Jalan Merpati, RT 04/RW 03',
    //     ];

    //     $replies = [
    //         'Terima kasih atas usulannya. Kami akan membahas kebutuhan ini dalam rapat lingkungan.',
    //         'Usulan sudah dicatat dan akan kami koordinasikan dengan perangkat desa terkait.',
    //         'Petugas akan meninjau lokasi dan menghimpun masukan dari warga sekitar.',
    //         'Kami akan memeriksa ketersediaan anggaran dan menyampaikan perkembangan berikutnya.',
    //         'Usulan ini akan dipertimbangkan dalam penyusunan kegiatan lingkungan berikutnya.',
    //         'Terima kasih. Kami akan berkoordinasi dengan pihak yang menangani layanan tersebut.',
    //         'Masukan warga sudah diterima dan akan kami teruskan kepada bagian terkait.',
    //         'Kami akan mengumpulkan data kebutuhan sebelum menentukan tindak lanjut.',
    //         'Petugas akan menjadwalkan pembahasan bersama perwakilan warga.',
    //         'Usulan telah diterima. Informasi tindak lanjut akan disampaikan melalui pengurus setempat.',
    //     ];

    //     for ($index = 0; $index < 100; $index++) {
    //         $number = str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
    //         $topic = $topics[intdiv($index, count($locations))];
    //         $location = $locations[$index % count($locations)];
    //         $title = "{$topic['title']} untuk {$location} ({$number})";

    //         $aspirasi = Aspirasi::query()->updateOrCreate(
    //             ['judul_aspirasi' => $title],
    //             [
    //                 'user_id' => $usersByRole['masyarakat'][$index % count($usersByRole['masyarakat'])]->id,
    //                 'isi_aspirasi' => "Kami mengusulkan {$topic['proposal']} di {$location}, Desa Sukamaju. Usulan ini diharapkan memberi manfaat bagi warga sekitar.",
    //             ],
    //         );

    //         BalasanAspirasi::query()->updateOrCreate(
    //             ['aspirasi_id' => $aspirasi->id],
    //             [
    //                 'user_id' => $usersByRole['petugas'][$index % count($usersByRole['petugas'])]->id,
    //                 'isi_balasan' => "{$replies[$index % count($replies)]} Usulan nomor {$number} untuk {$location} akan kami pantau perkembangannya.",
    //             ],
    //         );
    //     }
    // }
}
