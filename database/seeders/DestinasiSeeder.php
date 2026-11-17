<?php

namespace Database\Seeders;

use App\Models\Destinasi;
use App\Models\FotoDestinasi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DestinasiSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'nama_destinasi'    => 'Pantai Kelingking',
                'lokasi'            => 'Nusa Penida, Klungkung',
                'jenis_wisata_alam' => 'Pantai',
                'deskripsi'         => 'Pantai Kelingking adalah salah satu pantai paling ikonik di Bali dengan tebing berbentuk dinosaurus yang menghadap ke Samudra Hindia. Pemandangan dari puncak tebing menawarkan gradasi warna laut biru-toska yang memukau, sering disebut sebagai "Hidden Beach" Bali. Trek menuju pantai cukup menantang namun sepadan dengan keindahan yang tersaji di bawah.',
                'informasi_lainnya' => 'Waktu terbaik berkunjung adalah saat pagi hari (07.00–09.00) untuk menghindari keramaian dan mendapat cahaya terbaik. Jalur turun ke pantai sangat curam, disarankan memakai alas kaki anti-slip. Bawa air minum sendiri karena tidak ada warung di bawah.',
                'harga_tiket'       => 15000,
                'slug'              => 'pantai-kelingking',
                'urutan'            => 1,
                'foto'              => 'pantai-kelingking.jpg',
            ],
            [
                'nama_destinasi'    => 'Sawah Terasering Jatiluwih',
                'lokasi'            => 'Tabanan',
                'jenis_wisata_alam' => 'Sawah Terasering',
                'deskripsi'         => 'Jatiluwih adalah hamparan sawah terasering yang telah diakui UNESCO sebagai Warisan Budaya Dunia. Sistem irigasi tradisional Subak yang berusia lebih dari 1.000 tahun mengaliri sawah-sawah ini, menciptakan lanskap hijau berlapis yang memanjang hingga kaki Gunung Batukaru. Suasana pedesaan yang tenang menjadikannya tempat sempurna untuk menikmati alam Bali yang sesungguhnya.',
                'informasi_lainnya' => 'Tersedia jalur trekking sepanjang 5 km, 7 km, dan 9 km. Waktu terbaik berkunjung adalah musim penghujan (Oktober–April) saat sawah berwarna hijau segar. Tersedia warung makan lokal dan penyewaan sepeda.',
                'harga_tiket'       => 20000,
                'slug'              => 'sawah-terasering-jatiluwih',
                'urutan'            => 2,
                'foto'              => 'jatiluwih.jpg',
            ],
            [
                'nama_destinasi'    => 'Gunung Batur',
                'lokasi'            => 'Kintamani, Bangli',
                'jenis_wisata_alam' => 'Gunung',
                'deskripsi'         => 'Gunung Batur (1.717 mdpl) adalah gunung berapi aktif yang menawarkan pengalaman sunrise terbaik di Bali. Pendakian dimulai dini hari sekitar pukul 03.00 untuk tiba di puncak saat fajar menyingsing. Dari puncak, wisatawan dapat menyaksikan lautan awan yang mengelilingi puncak Gunung Agung dan panorama Danau Batur yang menawan di bawahnya.',
                'informasi_lainnya' => 'Wajib menggunakan pemandu lokal resmi. Trek standar memakan waktu 2–3 jam naik. Suhu di puncak bisa mencapai 10°C, bawa jaket tebal. Tersedia sarapan sederhana di puncak dengan telur matang di uap kawah.',
                'harga_tiket'       => 50000,
                'slug'              => 'gunung-batur',
                'urutan'            => 3,
                'foto'              => 'gunung-batur.jpg',
            ],
            [
                'nama_destinasi'    => 'Air Terjun Sekumpul',
                'lokasi'            => 'Singaraja, Buleleng',
                'jenis_wisata_alam' => 'Air Terjun',
                'deskripsi'         => 'Sekumpul sering dijuluki sebagai air terjun paling indah di Bali. Terdiri dari 7 aliran air terjun yang menyatu, dengan tinggi mencapai 80 meter, dikelilingi tebing hijau berlumut dan hutan tropis yang lebat. Perjalanan menuju lokasi melewati trek yang cukup menantang namun menawarkan pemandangan pedesaan Bali Utara yang asri.',
                'informasi_lainnya' => 'Trek menuju air terjun sekitar 45–60 menit jalan kaki. Disarankan memakai sandal gunung atau sepatu yang bisa basah. Bawa pakaian ganti. Tersedia pemandu lokal yang direkomendasikan untuk navigasi trek.',
                'harga_tiket'       => 20000,
                'slug'              => 'air-terjun-sekumpul',
                'urutan'            => 4,
                'foto'              => 'air-terjun-sekumpul.jpg',
            ],
            [
                'nama_destinasi'    => 'Danau Beratan Bedugul',
                'lokasi'            => 'Tabanan',
                'jenis_wisata_alam' => 'Danau',
                'deskripsi'         => 'Danau Beratan di kawasan Bedugul adalah danau vulkanik yang terletak di dataran tinggi Bali pada ketinggian 1.239 mdpl. Di tengah danau berdiri Pura Ulun Danu Beratan yang ikonik, sebuah pura Hindu yang didedikasikan untuk Dewi Danu, dewi air. Kombinasi air danau yang tenang, kabut pegunungan, dan arsitektur pura menciptakan pemandangan yang sangat fotogenik.',
                'informasi_lainnya' => 'Suhu di Bedugul sejuk sepanjang tahun (17–25°C), bawa jaket tipis. Tersedia penyewaan perahu dan kano. Kawasan ini juga dekat dengan Kebun Raya Eka Karya Bali. Waktu terbaik berkunjung pagi hari sebelum kabut tebal datang.',
                'harga_tiket'       => 30000,
                'slug'              => 'danau-beratan-bedugul',
                'urutan'            => 5,
                'foto'              => 'danau-beratan.jpg',
            ],
            [
                'nama_destinasi'    => 'Air Terjun Nungnung',
                'lokasi'            => 'Petang, Badung',
                'jenis_wisata_alam' => 'Air Terjun',
                'deskripsi'         => 'Air Terjun Nungnung adalah salah satu air terjun tertinggi di Bali dengan ketinggian sekitar 50 meter. Terletak di pedalaman Kabupaten Badung, dikelilingi hutan hijau yang masih alami. Debit air yang deras menciptakan suara gemuruh yang terdengar dari kejauhan dan percikan air yang menyegarkan di sekitar kolam alaminya.',
                'informasi_lainnya' => 'Terdapat 170 anak tangga untuk turun ke lokasi air terjun. Siapkan fisik yang cukup karena perjalanan pulang menanjak. Waktu terbaik berkunjung di musim hujan saat debit air penuh. Hindari berkunjung setelah hujan lebat karena jalur bisa licin.',
                'harga_tiket'       => 15000,
                'slug'              => 'air-terjun-nungnung',
                'urutan'            => 6,
                'foto'              => null,
            ],
            [
                'nama_destinasi'    => 'Pantai Pasir Putih',
                'lokasi'            => 'Candidasa, Karangasem',
                'jenis_wisata_alam' => 'Pantai',
                'deskripsi'         => 'Pantai Pasir Putih atau Virgin Beach adalah pantai tersembunyi di Bali Timur yang masih relatif sepi. Pasir putihnya yang bersih dan air laut yang jernih menjadikannya surga tersembunyi bagi pencari ketenangan. Dikelilingi perbukitan hijau yang langsung berbatasan dengan laut, menciptakan teluk kecil yang terlindung dari ombak besar.',
                'informasi_lainnya' => 'Akses menuju pantai melalui jalan setapak sekitar 10 menit berjalan kaki. Tersedia warung seafood lokal di tepi pantai. Cocok untuk snorkeling karena terumbu karang masih terjaga. Hindari musim angin (Juli–Agustus) karena ombak lebih besar.',
                'harga_tiket'       => 15000,
                'slug'              => 'pantai-pasir-putih-candidasa',
                'urutan'            => 7,
                'foto'              => null,
            ],
            [
                'nama_destinasi'    => 'Hutan Mangrove Ngurah Rai',
                'lokasi'            => 'Denpasar',
                'jenis_wisata_alam' => 'Hutan',
                'deskripsi'         => 'Kawasan hutan mangrove terbesar di Bali seluas lebih dari 1.300 hektar, berdekatan langsung dengan Bandara Ngurah Rai. Jembatan kayu sepanjang 1,5 km memanjang di atas perairan mangrove, memberikan pengalaman berjalan di tengah ekosistem bakau yang masih terjaga. Tempat yang bagus untuk melihat burung-burung laut dan mempelajari ekosistem pesisir Bali.',
                'informasi_lainnya' => 'Tersedia penyewaan perahu untuk tur mangrove. Waktu terbaik sore hari menjelang sunset. Bawa obat anti-nyamuk. Tersedia area parkir luas dan warung di dekat pintu masuk.',
                'harga_tiket'       => 15000,
                'slug'              => 'hutan-mangrove-ngurah-rai',
                'urutan'            => 8,
                'foto'              => null,
            ],
        ];

        foreach ($data as $item) {
            $fotoFile = $item['foto'];
            unset($item['foto']);

            // Skip kalau slug sudah ada
            if (Destinasi::where('slug', $item['slug'])->exists()) {
                continue;
            }

            $destinasi = Destinasi::create($item);

            // Tambah foto kalau file ada di public/images/destinasi/
            if ($fotoFile) {
                $publicPath = "destinasi/{$fotoFile}";
                // Simpan path relatif — file harus ada di storage/app/public/destinasi/
                // atau admin bisa upload ulang lewat panel
                FotoDestinasi::create([
                    'destinasi_id' => $destinasi->id,
                    'path_foto'    => $publicPath,
                    'urutan'       => 1,
                ]);
            }
        }

        $this->command->info('✅ ' . Destinasi::count() . ' destinasi berhasil di-seed.');
    }
}
