<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const COPY_EDITS = [
        'pantai-kelingking' => [
            'description_en' => [
                'The view from the top — the headland, the sea, and the green-covered limestone cliffs — is itself the main reason to visit.'
                    => 'The main reason to visit is the view from the top, which takes in the headland, the sea, and the green-covered limestone cliffs.',
            ],
            'visitor_guidelines' => [
                'Jalur turun ke pantai sangat curam dan licin — kenakan alas kaki yang kuat'
                    => 'Jalur turun ke pantai sangat curam dan licin. Kenakan alas kaki yang kuat',
            ],
            'visitor_guidelines_en' => [
                'The descent to the beach is very steep and slippery — wear sturdy footwear'
                    => 'The descent to the beach is very steep and slippery. Wear sturdy footwear',
            ],
        ],
        'sawah-terasering-jatiluwih' => [
            'description_en' => [
                'shifts with the planting cycle — pale green when newly planted, gold at harvest.'
                    => 'shifts with the planting cycle, from pale green when newly planted to gold at harvest.',
            ],
            'visitor_guidelines' => [
                'Kawasan ini merupakan Warisan Budaya Dunia UNESCO — jaga kebersihan dan hormati lahan pertanian aktif'
                    => 'Kawasan ini merupakan Warisan Budaya Dunia UNESCO. Jaga kebersihan dan hormati lahan pertanian aktif',
            ],
            'visitor_guidelines_en' => [
                'This area is a UNESCO World Cultural Heritage site — keep it clean and respect active rice fields'
                    => 'This area is a UNESCO World Cultural Heritage site. Keep it clean and respect active rice fields',
            ],
        ],
        'air-terjun-sekumpul' => [
            'visitor_guidelines' => [
                'Beli tiket hanya di loket resmi dekat pintu masuk — abaikan kios tidak resmi di sepanjang jalan'
                    => 'Beli tiket hanya di loket resmi dekat pintu masuk dan abaikan kios tidak resmi di sepanjang jalan',
                'Jalur turun ke dasar air terjun curam dan licin — kenakan alas kaki yang kuat'
                    => 'Jalur turun ke dasar air terjun curam dan licin. Kenakan alas kaki yang kuat',
            ],
            'visitor_guidelines_en' => [
                'Buy tickets only at the official kiosk near the entrance — ignore roadside booths'
                    => 'Buy tickets only at the official kiosk near the entrance and ignore roadside booths',
                'The path down to the waterfall base is steep and slippery — wear sturdy footwear'
                    => 'The path down to the waterfall base is steep and slippery. Wear sturdy footwear',
            ],
        ],
        'danau-beratan-bedugul' => [
            'visitor_guidelines' => [
                'Pengunjung wajib mengenakan sarung dan selendang pinggang saat memasuki area pura — dapat disewa di loket masuk'
                    => 'Pengunjung wajib mengenakan sarung dan selendang pinggang saat memasuki area pura. Keduanya dapat disewa di loket masuk',
                'Kawasan berada di ketinggian ~1.200 m dan sering berkabut — bawa jaket atau lapisan pakaian tambahan'
                    => 'Kawasan berada di ketinggian ~1.200 m dan sering berkabut. Bawa jaket atau lapisan pakaian tambahan',
            ],
            'visitor_guidelines_en' => [
                'Visitors must wear a sarong and waist sash when entering the temple grounds — available for hire at the entrance'
                    => 'Visitors must wear a sarong and waist sash when entering the temple grounds. Both are available for hire at the entrance',
                'The site sits at ~1,200 m altitude and can be cool and misty — bring a jacket or extra layer'
                    => 'The site sits at ~1,200 m altitude and can be cool and misty. Bring a jacket or extra layer',
            ],
        ],
        'air-terjun-nungnung' => [
            'visitor_guidelines' => [
                'Jalur menuju air terjun mencakup ratusan anak tangga turun dan naik — persiapkan kondisi fisik yang baik'
                    => 'Jalur menuju air terjun mencakup ratusan anak tangga turun dan naik. Persiapkan kondisi fisik yang baik',
            ],
            'visitor_guidelines_en' => [
                'The trail involves hundreds of steps down and back up — a good level of fitness is required'
                    => 'The trail involves hundreds of steps down and back up and requires a good level of fitness',
            ],
        ],
        'pantai-pasir-putih-candidasa' => [
            'visitor_guidelines' => [
                'Jaga kebersihan pantai — bawa sampah kembali ke tempat yang tersedia'
                    => 'Jaga kebersihan pantai dengan membuang sampah di tempat yang tersedia',
            ],
            'visitor_guidelines_en' => [
                'Keep the beach clean — carry rubbish to the nearest bin'
                    => 'Keep the beach clean by carrying rubbish to the nearest bin',
            ],
        ],
        'hutan-mangrove-ngurah-rai' => [
            'visitor_guidelines' => [
                'Kawasan ini berjarak ~10 menit dari Bandara Ngurah Rai — waktu terbaik kunjungan adalah pagi atau sore hari'
                    => 'Kawasan ini berjarak ~10 menit dari Bandara Ngurah Rai. Waktu terbaik berkunjung adalah pagi atau sore hari',
            ],
            'visitor_guidelines_en' => [
                'The park is ~10 minutes from Ngurah Rai Airport — best visited in the morning or late afternoon'
                    => 'The park is ~10 minutes from Ngurah Rai Airport. Morning or late afternoon is the best time to visit',
            ],
        ],
    ];

    public function up(): void
    {
        $this->updateCopy();
    }

    public function down(): void
    {
        $this->updateCopy(reverse: true);
    }

    private function updateCopy(bool $reverse = false): void
    {
        DB::transaction(function () use ($reverse): void {
            foreach (self::COPY_EDITS as $slug => $fields) {
                $query = DB::table('destinations')->where('slug', $slug);
                $destination = $query->lockForUpdate()->first(array_keys($fields));

                if ($destination === null) {
                    continue;
                }

                $updates = [];
                foreach ($fields as $field => $replacements) {
                    $current = $destination->{$field};
                    if (! is_string($current)) {
                        continue;
                    }

                    $revised = strtr($current, $reverse ? array_flip($replacements) : $replacements);
                    if ($revised !== $current) {
                        $updates[$field] = $revised;
                    }
                }

                if ($updates !== []) {
                    $query->update($updates);
                }
            }
        });
    }
};
