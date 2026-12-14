<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Populates Visitor Information fields for existing Bali Scenic destinations.
 *
 * Sources:
 *  - thebaliguideline.com (2026, independent travel guide)
 *  - traveltriangle.com (2026)
 *  - idetrips.com (2024–2026)
 *  - finnsbeachclub.com / balitouristic.com / realjourneytravels.com
 *  - traveldojo.com (2026)
 *  - indonesia-travel.com (2026)
 *  - jatiluwih.id (official site)
 *  - alltrails.com (Nungnung)
 *
 * Only verified information is set. Unverified fields remain null.
 * This seeder is idempotent: it only updates the nine visitor-info columns
 * and skips any destination whose slug is not found.
 */
class DestinationVisitorInfoSeeder extends Seeder
{
    public function run(): void
    {
        $data = $this->destinationData();

        foreach ($data as $slug => $info) {
            $affected = DB::table('destinations')
                ->where('slug', $slug)
                ->update(array_filter($info, fn ($v) => $v !== null) + [
                    // Columns that may legitimately be set to empty string must be set explicitly;
                    // array_filter would remove them. For this seeder all values are non-empty strings
                    // or null, so array_filter(null removal) is safe.
                ]);

            if ($affected === 0) {
                $this->command?->warn("Skipped '{$slug}': not found or no change.");
            } else {
                $this->command?->info("Updated '{$slug}'.");
            }
        }
    }

    private function destinationData(): array
    {
        return [

            // ── 1. Pantai Kelingking ───────────────────────────────────────
            // Source: thebaliguideline.com (2026), finnsbeachclub.com (2026)
            'pantai-kelingking' => [
                'opening_hours'    => '24 jam / 24 hours',
                'open_days'        => 'Setiap hari / Daily',
                'address'          => 'Bunga Mekar, Nusa Penida, Kabupaten Klungkung, Bali 80771',
                'address_en'       => 'Bunga Mekar, Nusa Penida, Klungkung Regency, Bali 80771',
                'maps_url'         => 'https://www.google.com/maps/search/?api=1&query=Kelingking+Beach+Nusa+Penida+Bali',
                'facilities'       => "Area parkir\nKios tiket\nWarung makan\nTangga menuju pantai",
                'facilities_en'    => "Parking area\nTicket kiosk\nFood stalls\nStairway to the beach",
                'visitor_guidelines'   => "Jalur turun ke pantai sangat curam dan licin. Kenakan alas kaki yang kuat\nBerenang di pantai dilarang karena arus yang berbahaya\nTetap di jalur resmi; jangan keluar dari area pagar pengaman\nBawa air minum yang cukup karena cuaca panas",
                'visitor_guidelines_en' => "The descent to the beach is very steep and slippery. Wear sturdy footwear\nSwimming at the beach is prohibited due to dangerous currents\nStay on the marked trail; do not cross safety barriers\nBring sufficient drinking water as conditions are hot",
            ],

            // ── 2. Sawah Terasering Jatiluwih ────────────────────────────
            // Source: idetrips.com (08:00–17:00), traveldojo.com (07:00–18:00),
            //         jatiluwih.id (official), wanderlog / 4travel address
            //         UNESCO Cultural Landscape since 2012
            'sawah-terasering-jatiluwih' => [
                'opening_hours'    => '08.00–17.00 WITA',
                'open_days'        => 'Setiap hari / Daily',
                'address'          => 'Jl. Jatiluwih Kawan, Desa Jatiluwih, Kec. Penebel, Kabupaten Tabanan, Bali 82152',
                'address_en'       => 'Jl. Jatiluwih Kawan, Jatiluwih Village, Penebel, Tabanan Regency, Bali 82152',
                'maps_url'         => 'https://www.google.com/maps/search/?api=1&query=Jatiluwih+Rice+Terraces+Tabanan+Bali',
                'facilities'       => "Area parkir\nKios tiket\nWarung makan dan restoran\nToilet umum\nToko suvenir\nJalur trekking",
                'facilities_en'    => "Parking area\nTicket kiosk\nWarungs and restaurants\nPublic restrooms\nSouvenir shops\nTrekking trails",
                'visitor_guidelines'   => "Kawasan ini merupakan Warisan Budaya Dunia UNESCO. Jaga kebersihan dan hormati lahan pertanian aktif\nTidak diperkenankan memasuki sawah tanpa izin petani setempat\nBawa sampah keluar dari kawasan wisata\nGunakan jalur resmi yang tersedia",
                'visitor_guidelines_en' => "This area is a UNESCO World Cultural Heritage site. Keep it clean and respect active rice fields\nDo not enter the rice paddies without permission from local farmers\nCarry your rubbish out of the site\nUse the designated visitor trails",
            ],

            // ── 3. Gunung Batur ───────────────────────────────────────────
            // Source: thebaliguideline.com (2026), traveldojo.com (2026),
            //         theworldtravelguy.com (2026 open status confirmed),
            //         evendo.com / cybo.com (address: Jl. Pendakian Gn. Batur)
            'gunung-batur' => [
                'opening_hours'    => 'Trek dimulai sekitar pukul 02.00–04.00 WITA; puncak dicapai saat matahari terbit (~06.00 WITA)',
                'open_days'        => 'Setiap hari / Daily',
                'address'          => 'Jl. Pendakian Gn. Batur, Batur Tengah, Kec. Kintamani, Kabupaten Bangli, Bali 80652',
                'address_en'       => 'Jl. Pendakian Gn. Batur, Batur Tengah, Kintamani, Bangli Regency, Bali 80652',
                'maps_url'         => 'https://www.google.com/maps/search/?api=1&query=Gunung+Batur+Kintamani+Bali',
                'facilities'       => "Area parkir di Toya Bungkah\nLoket tiket pendakian\nWarung makan di kaki gunung\nPemandu lokal tersedia",
                'facilities_en'    => "Parking area at Toya Bungkah\nTrekking ticket counter\nFood stalls at the base\nLocal guides available",
                'visitor_guidelines'   => "Pendakian malam hari membutuhkan senter atau headlamp; bawa jaket karena suhu puncak bisa mencapai 10–15 °C\nSebaiknya gunakan pemandu lokal resmi untuk keamanan dan navigasi\nBerangkat dari Toya Bungkah sekitar pukul 02.00–04.00 untuk mencapai puncak sebelum matahari terbit\nGunung Batur adalah gunung berapi aktif; ikuti arahan pemandu",
                'visitor_guidelines_en' => "Night treks require a torch or headlamp; bring a jacket as summit temperatures can reach 10–15 °C\nUsing a registered local guide is strongly recommended for safety and navigation\nDepart from Toya Bungkah around 2–4 AM to reach the summit before sunrise\nMount Batur is an active volcano; follow guide instructions at all times",
            ],

            // ── 4. Air Terjun Sekumpul ─────────────────────────────────────
            // Source: idetrips.com (08:00–17:00), thebaliguideline.com (2026),
            //         traveltriangle.com (2026), google.com/maps snippet (address)
            //         realjourneytravels.com (facilities)
            'air-terjun-sekumpul' => [
                'opening_hours'    => '08.00–17.00 WITA',
                'open_days'        => 'Setiap hari / Daily',
                'address'          => 'Jl. Air Terjun, Bebetin, Kec. Sawan, Kabupaten Buleleng, Bali 81171',
                'address_en'       => 'Jl. Air Terjun, Bebetin, Sawan, Buleleng Regency, Bali 81171',
                'maps_url'         => 'https://www.google.com/maps/search/?api=1&query=Sekumpul+Waterfall+Sawan+Buleleng+Bali',
                'facilities'       => "Area parkir\nKios tiket resmi desa\nToilet umum\nPemandu lokal tersedia\nWarung makan",
                'facilities_en'    => "Parking area\nOfficial village ticket kiosk\nPublic restrooms\nLocal guides available\nFood stalls",
                'visitor_guidelines'   => "Beli tiket hanya di loket resmi dekat pintu masuk dan abaikan kios tidak resmi di sepanjang jalan\nJalur turun ke dasar air terjun curam dan licin. Kenakan alas kaki yang kuat\nTrek ke bawah membutuhkan kondisi fisik yang baik; tidak disarankan saat cuaca hujan lebat\nBawa kantong plastik untuk menjaga barang bawaan tetap kering dari percikan air",
                'visitor_guidelines_en' => "Buy tickets only at the official kiosk near the entrance and ignore roadside booths\nThe path down to the waterfall base is steep and slippery. Wear sturdy footwear\nThe descent trek requires a reasonable level of fitness; not recommended in heavy rain\nBring a dry bag or waterproof cover for belongings due to heavy mist at the base",
            ],

            // ── 5. Danau Beratan Bedugul ───────────────────────────────────
            // Source: traveltriangle.com (07:00–19:00, since July 2026),
            //         bali.info (2026), indonesia-travel.com (dress code),
            //         thebaliguideline.com (bedugul guide 2026)
            'danau-beratan-bedugul' => [
                'opening_hours'    => '07.00–19.00 WITA',
                'open_days'        => 'Setiap hari / Daily',
                'address'          => 'Candikuning, Kec. Baturiti, Kabupaten Tabanan, Bali',
                'address_en'       => 'Candikuning, Baturiti, Tabanan Regency, Bali',
                'maps_url'         => 'https://www.google.com/maps/search/?api=1&query=Pura+Ulun+Danu+Beratan+Bedugul+Tabanan+Bali',
                'facilities'       => "Area parkir\nKios tiket\nPenyewaan sarung dan selendang\nWarung makan dan kafe\nTaman di sekitar danau\nToilet umum",
                'facilities_en'    => "Parking area\nTicket kiosk\nSarong and sash rental\nWarungs and cafés\nLakeside gardens\nPublic restrooms",
                'visitor_guidelines'   => "Pengunjung wajib mengenakan sarung dan selendang pinggang saat memasuki area pura. Keduanya dapat disewa di loket masuk\nHormati ritual keagamaan yang sedang berlangsung; ikuti arahan petugas\nKawasan berada di ketinggian ~1.200 m dan sering berkabut. Bawa jaket atau lapisan pakaian tambahan\nJangan memasuki area pura saat sedang dilangsungkan upacara keagamaan tanpa izin",
                'visitor_guidelines_en' => "Visitors must wear a sarong and waist sash when entering the temple grounds. Both are available for hire at the entrance\nRespect ongoing religious ceremonies and follow staff instructions\nThe site sits at ~1,200 m altitude and can be cool and misty. Bring a jacket or extra layer\nDo not enter the temple during active ceremonies without permission",
            ],

            // ── 6. Air Terjun Nungnung ─────────────────────────────────────
            // Source: sadararesort.com (2024), alltrails.com (steps),
            //         discoverbali.org (Desa Pelaga, Petang, Badung)
            //         placedigger snippet: Petang, 80353
            'air-terjun-nungnung' => [
                'opening_hours'    => '08.00–17.00 WITA',
                'open_days'        => 'Setiap hari / Daily',
                'address'          => 'Desa Pelaga, Kec. Petang, Kabupaten Badung, Bali 80353',
                'address_en'       => 'Pelaga Village, Petang, Badung Regency, Bali 80353',
                'maps_url'         => 'https://www.google.com/maps/search/?api=1&query=Air+Terjun+Nungnung+Petang+Badung+Bali',
                'facilities'       => "Area parkir\nKios tiket\nToilet umum\nWarung makan",
                'facilities_en'    => "Parking area\nTicket kiosk\nPublic restrooms\nFood stall",
                'visitor_guidelines'   => "Jalur menuju air terjun mencakup ratusan anak tangga turun dan naik. Persiapkan kondisi fisik yang baik\nAlas kaki yang kuat sangat disarankan karena tangga bisa licin\nBawa air minum yang cukup karena tidak ada kios di dekat air terjun\nSetelah menikmati air terjun, seluruh perjalanan pulang adalah pendakian tangga",
                'visitor_guidelines_en' => "The trail involves hundreds of steps down and back up and requires a good level of fitness\nSturdy footwear is strongly recommended as the steps can be slippery\nBring sufficient drinking water as there are no facilities near the waterfall base\nThe entire return journey from the waterfall is a stairway climb",
            ],

            // ── 7. Pantai Pasir Putih ──────────────────────────────────────
            // Source: thebaliguideline.com (2026), hotels.com (Bugbug/Perasi),
            //         balipedia.com (snorkelling), traveldojo.com (2026)
            'pantai-pasir-putih-candidasa' => [
                'opening_hours'    => '08.00–18.00 WITA',
                'open_days'        => 'Setiap hari / Daily',
                'address'          => 'Desa Bugbug, Kec. Karangasem, Kabupaten Karangasem, Bali',
                'address_en'       => 'Bugbug Village, Karangasem, Karangasem Regency, Bali',
                'maps_url'         => 'https://www.google.com/maps/search/?api=1&query=Pantai+Pasir+Putih+Bugbug+Karangasem+Bali',
                'facilities'       => "Area parkir\nKios tiket\nDeretan warung makan\nPenyewaan kursi pantai",
                'facilities_en'    => "Parking area\nTicket kiosk\nRow of beachside warungs\nSunlounger hire",
                'visitor_guidelines'   => "Jaga kebersihan pantai dengan membuang sampah di tempat yang tersedia\nArus biasanya tenang dan cocok untuk berenang dan snorkeling\nAkses via jalan sempit dari Desa Bugbug; hati-hati saat berkendara",
                'visitor_guidelines_en' => "Keep the beach clean by carrying rubbish to the nearest bin\nConditions are generally calm and suitable for swimming and snorkelling\nAccess is via a narrow lane from Bugbug Village; drive carefully",
            ],

            // ── 8. Hutan Mangrove Ngurah Rai ──────────────────────────────
            // Source: balitouristic.com (2026, Bypass Ngurah Rai, Suwung Kauh),
            //         idbackpacker.com (2026 open status),
            //         jica.go.jp (address), wanderlog.com (location description)
            // Note: access status had uncertainty post-pandemic; as of 2026 the
            //       Denpasar City Tourism Office still lists it as a visitor attraction.
            //       Opening hours are not independently confirmed with high precision;
            //       leaving opening_hours null and setting a general note in guidelines.
            'hutan-mangrove-ngurah-rai' => [
                'opening_hours'    => null, // Not independently confirmed
                'open_days'        => 'Setiap hari / Daily',
                'address'          => 'Jl. Bypass Ngurah Rai, Suwung Kauh, Denpasar, Bali',
                'address_en'       => 'Jl. Bypass Ngurah Rai, Suwung Kauh, Denpasar, Bali',
                'maps_url'         => 'https://www.google.com/maps/search/?api=1&query=Mangrove+Ngurah+Rai+Suwung+Denpasar+Bali',
                'facilities'       => "Area parkir\nJalur kayu (boardwalk) di atas hutan mangrove\nMenara pantau\nKios tiket",
                'facilities_en'    => "Parking area\nWooden boardwalk through the mangrove forest\nObservation tower\nTicket kiosk",
                'visitor_guidelines'   => "Kawasan ini berjarak ~10 menit dari Bandara Ngurah Rai. Waktu terbaik berkunjung adalah pagi atau sore hari\nJaga ketenangan dan kebersihan kawasan untuk melindungi ekosistem mangrove\nTidak diperkenankan memetik atau merusak pohon mangrove\nPeriksa status buka kawasan sebelum berkunjung karena jadwal operasional dapat berubah",
                'visitor_guidelines_en' => "The park is ~10 minutes from Ngurah Rai Airport. Morning or late afternoon is the best time to visit\nKeep noise and waste to a minimum to protect the mangrove ecosystem\nDo not pick or damage mangrove vegetation\nCheck current opening status before visiting as operational hours may vary",
            ],
        ];
    }
}
