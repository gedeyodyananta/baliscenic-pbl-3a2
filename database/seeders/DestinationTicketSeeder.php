<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\DestinationPhoto;
use Illuminate\Database\Seeder;

class DestinationTicketSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'name'    => 'Pantai Kelingking',
                'location'            => 'Nusa Penida, Klungkung',
                'category' => 'Pantai',
                'description'         => 'Pantai Kelingking adalah salah satu pantai paling ikonik di Bali dengan tebing berbentuk dinosaurus yang menghadap ke Samudra Hindia. Pemandangan dari puncak tebing menawarkan gradasi warna laut biru-toska yang memukau, sering disebut sebagai "Hidden Beach" Bali. Trek menuju pantai cukup menantang namun sepadan dengan keindahan yang tersaji di bawah.',
                'additional_information' => 'Waktu terbaik berkunjung adalah saat pagi hari (07.00–09.00) untuk menghindari keramaian dan mendapat cahaya terbaik. Jalur turun ke pantai sangat curam, disarankan memakai alas kaki anti-slip. Bawa air minum sendiri karena tidak ada warung di bawah.',
                'ticket_price'       => 15000,
                'slug'              => 'pantai-kelingking',
                'is_active'         => false,
                'sort_order'            => 1,
                'photos'              => 'pantai-kelingking.jpg',
            ],
            [
                'name'    => 'Sawah Terasering Jatiluwih',
                'location'            => 'Tabanan',
                'category' => 'Sawah Terasering',
                'description'         => 'Jatiluwih adalah hamparan sawah terasering yang telah diakui UNESCO sebagai Warisan Budaya Dunia. Sistem irigasi tradisional Subak yang berusia lebih dari 1.000 tahun mengaliri sawah-sawah ini, menciptakan lanskap hijau berlapis yang memanjang hingga kaki Gunung Batukaru. Suasana pedesaan yang tenang menjadikannya tempat sempurna untuk menikmati alam Bali yang sesungguhnya.',
                'additional_information' => 'Tersedia jalur trekking sepanjang 5 km, 7 km, dan 9 km. Waktu terbaik berkunjung adalah musim penghujan (Oktober–April) saat sawah berwarna hijau segar. Tersedia warung makan lokal dan penyewaan sepeda.',
                'ticket_price'       => 20000,
                'slug'              => 'sawah-terasering-jatiluwih',
                'sort_order'            => 2,
                'photos'              => 'jatiluwih.jpg',
            ],
            [
                'name'    => 'Gunung Batur',
                'location'            => 'Kintamani, Bangli',
                'category' => 'Gunung',
                'description'         => 'Gunung Batur (1.717 mdpl) adalah gunung berapi aktif yang menawarkan pengalaman sunrise terbaik di Bali. Pendakian dimulai dini hari sekitar pukul 03.00 untuk tiba di puncak saat fajar menyingsing. Dari puncak, wisatawan dapat menyaksikan lautan awan yang mengelilingi puncak Gunung Agung dan panorama Danau Batur yang menawan di bawahnya.',
                'additional_information' => 'Wajib menggunakan pemandu lokal resmi. Trek standar memakan waktu 2–3 jam naik. Suhu di puncak bisa mencapai 10°C, bawa jaket tebal. Tersedia sarapan sederhana di puncak dengan telur matang di uap kawah.',
                'ticket_price'       => 50000,
                'slug'              => 'gunung-batur',
                'sort_order'            => 3,
                'photos'              => 'gunung-batur.jpg',
            ],
            [
                'name'    => 'Air Terjun Sekumpul',
                'location'            => 'Singaraja, Buleleng',
                'category' => 'Air Terjun',
                'description'         => 'Sekumpul sering dijuluki sebagai air terjun paling indah di Bali. Terdiri dari 7 aliran air terjun yang menyatu, dengan tinggi mencapai 80 meter, dikelilingi tebing hijau berlumut dan hutan tropis yang lebat. Perjalanan menuju location melewati trek yang cukup menantang namun menawarkan pemandangan pedesaan Bali Utara yang asri.',
                'additional_information' => 'Trek menuju air terjun sekitar 45–60 menit jalan kaki. Disarankan memakai sandal gunung atau sepatu yang bisa basah. Bawa pakaian ganti. Tersedia pemandu lokal yang direkomendasikan untuk navigasi trek.',
                'ticket_price'       => 20000,
                'slug'              => 'air-terjun-sekumpul',
                'sort_order'            => 4,
                'photos'              => 'air-terjun-sekumpul.jpg',
            ],
            [
                'name'    => 'Danau Beratan Bedugul',
                'location'            => 'Tabanan',
                'category' => 'Danau',
                'description'         => 'Danau Beratan di kawasan Bedugul adalah danau vulkanik yang terletak di dataran tinggi Bali pada ketinggian 1.239 mdpl. Di tengah danau berdiri Pura Ulun Danu Beratan yang ikonik, sebuah pura Hindu yang didedikasikan untuk Dewi Danu, dewi air. Kombinasi air danau yang tenang, kabut pegunungan, dan arsitektur pura menciptakan pemandangan yang sangat fotogenik.',
                'additional_information' => 'Suhu di Bedugul sejuk sepanjang tahun (17–25°C), bawa jaket tipis. Tersedia penyewaan perahu dan kano. Kawasan ini juga dekat dengan Kebun Raya Eka Karya Bali. Waktu terbaik berkunjung pagi hari sebelum kabut tebal datang.',
                'ticket_price'       => 30000,
                'slug'              => 'danau-beratan-bedugul',
                'is_active'         => false,
                'sort_order'            => 5,
                'photos'              => 'danau-beratan.jpg',
            ],
            [
                'name'    => 'Air Terjun Nungnung',
                'location'            => 'Petang, Badung',
                'category' => 'Air Terjun',
                'description'         => 'Air Terjun Nungnung adalah salah satu air terjun tertinggi di Bali dengan ketinggian sekitar 50 meter. Terletak di pedalaman Kabupaten Badung, dikelilingi hutan hijau yang masih alami. Debit air yang deras menciptakan suara gemuruh yang terdengar dari kejauhan dan percikan air yang menyegarkan di sekitar kolam alaminya.',
                'additional_information' => 'Terdapat 170 anak tangga untuk turun ke location air terjun. Siapkan fisik yang cukup karena perjalanan pulang menanjak. Waktu terbaik berkunjung di musim hujan saat debit air penuh. Hindari berkunjung setelah hujan lebat karena jalur bisa licin.',
                'ticket_price'       => 15000,
                'slug'              => 'air-terjun-nungnung',
                'is_active'         => false,
                'sort_order'            => 6,
                'photos'              => null,
            ],
            [
                'name'    => 'Pantai Pasir Putih',
                'location'            => 'Candidasa, Karangasem',
                'category' => 'Pantai',
                'description'         => 'Pantai Pasir Putih atau Virgin Beach adalah pantai tersembunyi di Bali Timur yang masih relatif sepi. Pasir putihnya yang bersih dan air laut yang jernih menjadikannya surga tersembunyi bagi pencari ketenangan. Dikelilingi perbukitan hijau yang langsung berbatasan dengan laut, menciptakan teluk kecil yang terlindung dari ombak besar.',
                'additional_information' => 'Akses menuju pantai melalui jalan setapak sekitar 10 menit berjalan kaki. Tersedia warung seafood lokal di tepi pantai. Cocok untuk snorkeling karena terumbu karang masih terjaga. Hindari musim angin (Juli–Agustus) karena ombak lebih besar.',
                'ticket_price'       => 15000,
                'slug'              => 'pantai-pasir-putih-candidasa',
                'is_active'         => false,
                'sort_order'            => 7,
                'photos'              => null,
            ],
            [
                'name'    => 'Hutan Mangrove Ngurah Rai',
                'location'            => 'Denpasar',
                'category' => 'Hutan',
                'description'         => 'Kawasan hutan mangrove terbesar di Bali seluas lebih dari 1.300 hektar, berdekatan langsung dengan Bandara Ngurah Rai. Jembatan kayu sepanjang 1,5 km memanjang di atas perairan mangrove, memberikan pengalaman berjalan di tengah ekosistem bakau yang masih terjaga. Tempat yang bagus untuk melihat burung-burung laut dan mempelajari ekosistem pesisir Bali.',
                'additional_information' => 'Tersedia penyewaan perahu untuk tur mangrove. Waktu terbaik sore hari menjelang sunset. Bawa obat anti-nyamuk. Tersedia area parkir luas dan warung di dekat pintu masuk.',
                'ticket_price'       => 15000,
                'slug'              => 'hutan-mangrove-ngurah-rai',
                'is_active'         => false,
                'sort_order'            => 8,
                'photos'              => null,
            ],
        ];

        foreach ($data as $item) {
            $photoFile = $item['photos'];
            unset($item['photos']);

            if (Destination::where('slug', $item['slug'])->exists()) {
                continue;
            }

            $destination = Destination::create($item);

            if ($photoFile) {
                $publicPath = "destinasi/{$photoFile}";
                DestinationPhoto::create([
                    'destination_id' => $destination->id,
                    'image_path' => $publicPath,
                    'sort_order' => 1,
                ]);
            }
        }

        $this->command?->info(Destination::count() . ' destinations seeded.');
    }
}
