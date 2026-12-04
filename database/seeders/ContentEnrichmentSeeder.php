<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContentEnrichmentSeeder extends Seeder
{
    public function run(): void
    {
        [$destinations, $articles, $tickets] = DB::transaction(fn (): array => [
            $this->enrich('destinations', $this->destinations()),
            $this->enrich('articles', $this->articles()),
            $this->enrich('destinations', $this->ticketDescriptions()),
        ]);

        $this->command?->info("Updated {$destinations} destination stories, {$articles} article bodies, and {$tickets} ticket descriptions.");
    }

    private function enrich(string $table, array $records): int
    {
        $updated = 0;

        foreach ($records as $slug => $fields) {
            $record = DB::table($table)->where('slug', $slug)->lockForUpdate()->first();

            if ($record === null) {
                continue;
            }

            $changes = [];

            foreach ($fields as $column => [$replacement, $legacyHash]) {
                $current = $record->{$column};
                // Replace known seed copy while preserving later editorial changes.
                $isLegacy = $legacyHash !== null && hash('sha256', (string) $current) === $legacyHash;

                if ($current !== $replacement && (blank($current) || $isLegacy)) {
                    $changes[$column] = $replacement;
                }
            }

            if ($changes !== []) {
                DB::table($table)->where('id', $record->id)->update($changes);
                $updated++;
            }
        }

        return $updated;
    }

    private function ticketDescriptions(): array
    {
        $descriptions = [
            'pantai-kelingking' => [
                'Tiket masuk Pantai Kelingking untuk satu pengunjung pada tanggal kunjungan.',
                'Admission to Pantai Kelingking for one visitor on the selected visit date.',
            ],
            'sawah-terasering-jatiluwih' => [
                'Tiket masuk kawasan sawah terasering Jatiluwih untuk satu pengunjung pada tanggal kunjungan.',
                'Admission to the Jatiluwih rice terraces for one visitor on the selected visit date.',
            ],
            'gunung-batur' => [
                'Tiket masuk kawasan Gunung Batur untuk satu pengunjung pada tanggal kunjungan.',
                'Admission to the Gunung Batur area for one visitor on the selected visit date.',
            ],
            'air-terjun-sekumpul' => [
                'Tiket masuk kawasan Air Terjun Sekumpul untuk satu pengunjung pada tanggal kunjungan.',
                'Admission to the Sekumpul waterfall area for one visitor on the selected visit date.',
            ],
            'danau-beratan-bedugul' => [
                'Tiket masuk kawasan wisata Danau Beratan di Bedugul untuk satu pengunjung pada tanggal kunjungan.',
                'Admission to the Danau Beratan visitor area in Bedugul for one visitor on the selected visit date.',
            ],
            'air-terjun-nungnung' => [
                'Tiket masuk kawasan Air Terjun Nungnung untuk satu pengunjung pada tanggal kunjungan.',
                'Admission to the Nungnung waterfall area for one visitor on the selected visit date.',
            ],
            'pantai-pasir-putih-candidasa' => [
                'Tiket masuk Pantai Pasir Putih di Bugbug untuk satu pengunjung pada tanggal kunjungan.',
                'Admission to Pantai Pasir Putih in Bugbug for one visitor on the selected visit date.',
            ],
            'hutan-mangrove-ngurah-rai' => [
                'Tiket masuk kawasan pengunjung Hutan Mangrove Ngurah Rai untuk satu orang pada tanggal kunjungan.',
                'Admission to the Hutan Mangrove Ngurah Rai visitor area for one person on the selected visit date.',
            ],
        ];

        return array_map(static fn (array $copy): array => [
            'ticket_description_id' => [$copy[0], null],
            'ticket_description_en' => [$copy[1], null],
        ], $descriptions);
    }

    private function destinations(): array
    {
        return [
            // https://www.indonesia.travel/id/id/destination/bali-nusa-tenggara/bali/kelingking-beach-a-marvelous-wonder-in-the-southwest-of-nusa-penida
            // https://sisparnas.kemenpar.go.id/p/59557
            'pantai-kelingking' => [
                'description' => [
                    'Di Desa Bunga Mekar, Nusa Penida, tebing kapur Pantai Kelingking menjorok ke Samudra Hindia. Dari gardu pandang, lekuk tebing yang menyerupai kepala dinosaurus terlihat jelas di atas teluk berpasir pucat. Pemandangan dari atas sudah menjadi alasan untuk singgah, terutama jika jalur turun ditutup.',
                    '68e703c8c95d8e1a3c0070842171bffd5b083960d9682a69ac62b6fdb18a84db',
                ],
                'description_en' => [
                    'In Bunga Mekar on Nusa Penida, the limestone cliffs of Pantai Kelingking jut into the Indian Ocean. The headland\'s dinosaur-shaped profile is clearest from the upper viewpoint, with a pale strip of sand far below. The view from the top is worth the stop when the descent is closed.',
                    null,
                ],
                'additional_information' => [
                    'Sebelum menyeberang ke Nusa Penida, tanyakan kepada pengelola apakah area pandang dan jalur turun dibuka serta jam kunjungnya. Jika akses diizinkan, datang pagi saat terang. Area atas memiliki parkir dan toilet umum, sedangkan jalur turun sempit dan curam. Pakai sepatu berdaya cengkeram, patuhi pagar dan tanda larangan, serta jauhi ombak kuat di bawah.',
                    '41f008c3e5561d58c3f3424e9a9d9dcb3f97589d92cb16eb9341dc32f780a1e0',
                ],
                'additional_information_en' => [
                    'Before taking the boat to Nusa Penida, confirm with the site operator whether the viewpoint and descent are open and when you can visit. When access is permitted, go in the morning after daylight. Parking and public toilets are listed near the upper area. The descent is narrow and steep, so wear shoes with good grip, respect barriers and keep clear of heavy surf.',
                    '148de9c5a7a44d19e56cd9ae1a554bf67847afb0c58f6e12fa29ac7ddfca9940',
                ],
            ],

            // https://jatiluwih.id/
            // https://whc.unesco.org/en/list/1194/maps/
            'sawah-terasering-jatiluwih' => [
                'description' => [
                    'Sawah terasering Jatiluwih mengikuti lereng di kaki Gunung Batukaru, di Kecamatan Penebel, Tabanan. Petani setempat masih mengatur pengairan melalui subak, sistem yang menjadi bagian dari lanskap budaya Warisan Dunia UNESCO. Dari jalur antarsawah, Anda dapat melihat warna petak padi berubah mengikuti musim tanam.',
                    '941dbcc78bcd10fcf5fa7e9ef50e49b268e89a64e86a8997cea0ebaae0be9322',
                ],
                'description_en' => [
                    'The rice terraces of Jatiluwih follow the slopes below Mount Batukaru in Penebel, Tabanan. Local farmers still share water through subak, the irrigation system at the heart of this UNESCO World Heritage cultural landscape. From the paths between the plots, you can see how the colours change with the planting cycle.',
                    null,
                ],
                'additional_information' => [
                    'Pengelola buka setiap hari pukul 08.00–18.00 WITA dan menyarankan datang pukul 08.00–10.00 saat udara masih sejuk. Ada lima jalur jalan kaki berdurasi sekitar satu hingga empat jam. Parkir, toilet, dan tempat makan tersedia di sejumlah titik. Pakai sepatu berdaya cengkeram setelah hujan, tetap di jalur yang ditandai, dan jangan masuk ke petak sawah. Hubungi pengelola lebih dulu untuk kegiatan bersepeda atau izin drone.',
                    'de4fa7200eb8583513716857ee534836592cd2b9f87281bd6c46237540fd3b23',
                ],
                'additional_information_en' => [
                    'The site opens daily from 08:00 to 18:00 WITA. The operator suggests arriving between 08:00 and 10:00, while the air is still cool. Five marked walking routes take about one to four hours, with parking, toilets and places to eat at selected points. Wear shoes with good grip after rain, stay on the paths and keep out of the rice plots. Contact the operator in advance to arrange cycling or request drone permission.',
                    null,
                ],
            ],

            // https://www.unesco.org/en/iggp/batur-unesco-global-geopark?hub=67817
            // https://www.indonesia.travel/id/en/travel-ideas/adventure/tips-1-hari-di-kintamani-bali-dari-sunrise-sampai-sunset
            'gunung-batur' => [
                'description' => [
                    'Gunung Batur adalah gunung berapi aktif setinggi 1.717 meter di Kintamani, Bangli. Jalur pendakiannya naik dari kawasan kaldera yang termasuk dalam Batur UNESCO Global Geopark. Saat langit cerah, dari tempat tinggi terlihat Danau Batur di bawah dan pegunungan Bali di kejauhan.',
                    'ba16c5570f9d4572c870bb28c32bd4e36272d4f5876993a0df91a1e8a86b1079',
                ],
                'description_en' => [
                    'Gunung Batur is a 1,717-metre active volcano in Kintamani, Bangli. Hiking trails rise from the caldera within the Batur UNESCO Global Geopark. In clear weather, the higher slopes look out over Lake Batur and the mountains beyond.',
                    null,
                ],
                'additional_information' => [
                    'Untuk melihat matahari terbit, atur keberangkatan sebelum fajar dengan pemandu lokal. Tanyakan jam keberangkatan, titik temu, parkir, dan toilet di pangkal jalur karena pengaturannya bergantung pada rute. Pendakian melewati tanjakan dan batu lepas. Bawa lampu kepala, air minum, jaket, dan sepatu berdaya cengkeram. Periksa cuaca dan pemberitahuan jalur sebelum berangkat, lalu patuhi pembatasan dari petugas.',
                    '699c60f6fbfeac82281edacbb290b01f2cfaba33cb5e75047094776cc0666c6e',
                ],
                'additional_information_en' => [
                    'For sunrise, arrange a pre-dawn departure with a local guide. Ask about the start time, meeting point, parking and toilets at the trailhead because arrangements vary by route. Expect uphill sections and loose rock. Bring a headlamp, water, a warm layer and shoes with good grip. Check the weather and trail notices before setting out and follow any restrictions from local officials.',
                    null,
                ],
            ],

            // https://visitnorthbali.bulelengkab.go.id/informasi/detail?kode=340111&slug=sekumpul-tourism-village
            // https://www.sekumpulwaterfalls.com/
            'air-terjun-sekumpul' => [
                'description' => [
                    'Di perbatasan Desa Sekumpul dan Lemukih, Kecamatan Sawan, Buleleng, dua aliran Air Terjun Sekumpul jatuh berdampingan di lembah berhutan. Anda dapat melihat air terjun dari atas atau mengikuti jalur turun untuk melihatnya dari dasar lembah. Pilihan rute menentukan seberapa jauh dan terjal perjalanan.',
                    '8819566208c1762da35585b57b73827586adbb472e91e9fbe8b561e2808d9ffd',
                ],
                'description_en' => [
                    'At the boundary between Sekumpul and Lemukih villages in Sawan, Buleleng, the twin streams of Air Terjun Sekumpul fall side by side into a forested valley. You can see them from above or take a trail down for a closer view. The distance and difficulty depend on the route you choose.',
                    null,
                ],
                'additional_information' => [
                    'Datang pagi saat cuaca stabil dan tanyakan jam kunjung serta kondisi sungai di titik masuk. Area masuk memiliki parkir, dan pemandu lokal dapat membantu memilih rute. Jalur ke dasar lembah memiliki tangga curam, dengan penyeberangan sungai pada beberapa rute. Pakai alas kaki yang tetap mencengkeram saat basah, dan patuhi penutupan jalur atau arahan petugas setelah hujan.',
                    'e82d96e4c7dcbf83e4f39508657952480b8684c8d84d8790adf28c68a7cf7d04',
                ],
                'additional_information_en' => [
                    'Go in the morning in settled weather, and ask at the entrance about visiting hours and river conditions. The entrance area has parking, and local guides can help you choose a route. Reaching the valley floor means taking steep steps and, on some routes, crossing the river. Wear footwear that grips when wet, and follow trail closures or staff instructions after rain.',
                    null,
                ],
            ],

            // https://www.indonesia.travel/id/id/travel-ideas/heritage/6-must-visit-temples-in-bali-to-experience-bliss
            // https://sisparnas.kemenpar.go.id/p/18046
            'danau-beratan-bedugul' => [
                'description' => [
                    'Danau Beratan berada di dataran tinggi Bedugul, di kawasan Candikuning, Baturiti, Tabanan. Di tepi danau, meru bertingkat Pura Ulun Danu Beratan tampak seakan berdiri di atas air ketika permukaan danau naik. Jalur pengunjung di tepi danau memberi beberapa sudut untuk menikmati dan memotret pura dengan latar pegunungan.',
                    '6a97cc02860d90749178e73862e0df60b5efa32df089845d478dc04bc8c7e8cd',
                ],
                'description_en' => [
                    'Danau Beratan lies in the Bedugul highlands at Candikuning, Baturiti, Tabanan. The tiered meru shrines of Pura Ulun Danu Beratan can appear to stand on the water when the lake is high. Paths along the shore offer several views of the temple against the mountains.',
                    null,
                ],
                'additional_information' => [
                    'Datang pagi agar punya waktu menyusuri tepi danau sebelum kabut menutup pemandangan. Bawa jaket tipis dan konfirmasi jam masuk dengan pengelola, terutama saat ada upacara. Direktori Kementerian Pariwisata mencatat adanya toilet aksesibel. Jika memerlukan jalur tanpa tangga, tanyakan rute yang sesuai sebelum berangkat. Berpakaian sopan, tetap di area pengunjung, dan hormati kegiatan ibadah di pura.',
                    '54c04e1c31f286e9790226f141143aa8d7d4d81f2db132be6cd83abc071f067c',
                ],
                'additional_information_en' => [
                    'Go in the morning for time along the shore before mist obscures the view. Bring a light layer and confirm opening hours with the operator, especially on ceremony days. The Ministry of Tourism directory lists accessible toilets. If you need a step-free route, ask the operator before travelling. Dress respectfully, stay in visitor areas and give worshippers space.',
                    null,
                ],
            ],

            // https://sita.badungkab.go.id/destinasi/keindahan-air-terjun-nungnung-di-badung-utara-bali
            // https://peta-investasi.badungkab.go.id/opportunities/air-terjun-nungnung/detail
            'air-terjun-nungnung' => [
                'description' => [
                    'Di Desa Pelaga, Kecamatan Petang, Badung, Air Terjun Nungnung jatuh sekitar 50 meter ke dasar lembah berhutan. Suaranya mulai terdengar sebelum jalur mencapai dasar. Luangkan waktu di titik yang aman untuk melihat jatuhan air dan kabut halus yang terbentuk di sekitarnya tanpa mendekati arus.',
                    '569a89a97246a4d1496a403f7a96306bdea087cca11866c4deac8ae28446a4fb',
                ],
                'description_en' => [
                    'In Pelaga, Petang, Badung, Air Terjun Nungnung drops about 50 metres into a wooded valley. You can hear the water before the trail reaches the bottom. Stop at a safe spot to see the falls and the fine spray around them, clear of the current.',
                    null,
                ],
                'additional_information' => [
                    'Parkir dan toilet tersedia di area masuk. Perjalanan ke bawah melewati sekitar 500 anak tangga yang curam, sehingga naik kembali memerlukan waktu dan tenaga. Datang pagi saat cuaca kering, kenakan alas kaki berdaya cengkeram, dan tanyakan jam kunjung serta kondisi jalur sebelum berangkat. Hindari turun setelah hujan lebat, dan patuhi tanda penutupan bila tangga atau dasar lembah tidak aman.',
                    'b837ab381c2cd9f57c4485226fb05e4837cb808b377a89e982678d91d9a95017',
                ],
                'additional_information_en' => [
                    'Parking and toilets are available at the entrance. About 500 steep steps lead down to the falls, so allow time and energy for the climb back. Aim for a dry morning, wear shoes with good grip, and check visiting hours and trail conditions before travelling. Avoid descending after heavy rain and respect closure signs if the steps or valley floor are unsafe.',
                    null,
                ],
            ],

            // https://sisparnas.kemenpar.go.id/p/17466
            // https://tourism.karangasemkab.go.id/data/berkemah-sambil-menikmati-sunset-di-bukit-asah-bali/
            'pantai-pasir-putih-candidasa' => [
                'description' => [
                    'Pantai Pasir Putih, juga dikenal sebagai Virgin Beach, berada di wilayah Desa Adat Bugbug, Karangasem. Dari arah Bukit Asah, jalan menurun menuju teluk berpasir pucat yang diapit bukit. Garis pantainya pas untuk berjalan santai atau memotret pertemuan lereng dan laut Bali Timur.',
                    '5b3d81c707b5914969d65f6c2a208a683a68bd28cb107b50ecf62cd602d0929d',
                ],
                'description_en' => [
                    'Pantai Pasir Putih, also known as Virgin Beach, is in the customary village of Bugbug, Karangasem. The road from Bukit Asah descends to a pale sandy cove between hills. The shoreline is a place for a slow walk or a photograph of the hills meeting the sea in East Bali.',
                    null,
                ],
                'additional_information' => [
                    'Ada area parkir. Jika akses yang landai penting bagi Anda, tanyakan kondisi jalan turun dan jarak dari parkir ke pasir sebelum berangkat. Pilih pagi hari untuk berjalan sebelum matahari terik, dan konfirmasi jam akses setempat. Perhatikan tanda peringatan serta kondisi ombak. Jika ombak kuat atau petugas melarang masuk air, nikmati pantai dari darat.',
                    'e57dfcb4a621ee789472c2e9efd107815b2101eaa7c112653a6a97a80b0cf526',
                ],
                'additional_information_en' => [
                    'Parking is available. If you need a gentle approach, ask about the downhill road and the distance from parking to the sand before travelling. Go in the morning for a walk before the heat, and check local access hours. Follow warning signs and watch sea conditions. In heavy surf, or when local staff advise against entering the water, stay on shore.',
                    null,
                ],
            ],

            // https://bpkh21.planologi.kehutanan.go.id/news/kunjungan-kerja-ke-bali-wamenhut-tinjau-kawasan-mangrove-dan-gelar-dialog-perhutanan-sosial
            // https://peraturan.bpk.go.id/Download/417117/2026pw5109021.pdf#page=39
            // https://bmc.baliprov.go.id/news/title/pj-gubernur-bali-dampingi-presiden-joko-widodo-menyambut-pimpinan-negara-peserta-ktt-wwf-saat-mengunjungi-tahura-ngurah-rai
            'hutan-mangrove-ngurah-rai' => [
                'description' => [
                    'Hutan Mangrove Ngurah Rai melindungi kawasan pasang surut di sekitar Teluk Benoa, antara Denpasar dan Badung. Di kawasan konservasi ini, akar bakau terlihat di sela lumpur dan air. Mangrove Information Center di Pemogan menjadi titik awal untuk bertanya tentang kunjungan edukasi dan pembibitan mangrove.',
                    '9c892bd0707278108a7cfdf052e2350ac8e631f3de721d8982599af1fe54bda3',
                ],
                'description_en' => [
                    'Hutan Mangrove Ngurah Rai protects tidal habitat around Benoa Bay, between Denpasar and Badung. Mangrove roots are visible where mud and water meet in this conservation area. The Mangrove Information Center in Pemogan is a starting point for asking about educational visits and the mangrove nursery.',
                    null,
                ],
                'additional_information' => [
                    'Hubungi pengelola untuk memastikan jam kunjung dan jalur yang dibuka. Jika membutuhkan jalur tanpa tangga, tanyakan kondisi permukaan dan aksesnya sebelum datang. Pagi hari biasanya lebih nyaman untuk berjalan. Bawa air minum dan penolak nyamuk, tetap di jalur yang diizinkan, serta biarkan bibit dan akar bakau tumbuh tanpa gangguan.',
                    'cdc1e0118bbc1cf20ae79217848cc861706d1adffc83573effbbf0330144952c',
                ],
                'additional_information_en' => [
                    'Contact the site manager to confirm visiting hours and which routes are open. If you need step-free access, ask about the path surfaces and entrances before travelling. Mornings are usually more comfortable for walking. Bring water and insect repellent, stay on authorised routes and leave mangrove roots and seedlings undisturbed.',
                    null,
                ],
            ],

        ];
    }

    private function articles(): array
    {
        return [
            // Sekumpul and Nungnung use the same sources as the destination records above.
            // https://visitnorthbali.bulelengkab.go.id/informasi/detail?kode=3401010104&slug=banyumala-waterfall
            // https://disbudpar.bulelengkab.go.id/informasi/detail/infografis/26_air-terjun-pucak-manik
            // https://jdih.bulelengkab.go.id/uploads/produk_hukum/2025_pb_5108_010.pdf#page=76
            'destinasi-air-terjun-bali' => [
                'content_id' => [
                    <<<'HTML'
                    <p>Di bagian utara dan tengah Bali, jalur menuju air terjun melewati hutan, kebun, dan lembah yang curam. Lima tempat berikut bisa menjadi tujuan perjalanan tersendiri. Pilih sesuai waktu yang tersedia dan kemampuan berjalan Anda.</p>
                    <p><strong>Sekumpul, Sawan, Buleleng.</strong> Dua aliran jatuh berdampingan di perbatasan Desa Sekumpul dan Lemukih. Jika ingin turun ke lembah, tanyakan kepada pemandu tentang tangga dan penyeberangan sungai pada rute yang dipilih.</p>
                    <p><strong>Banyumala, Wanagiri, Buleleng.</strong> Di bagian Desa Wanagiri, Kecamatan Sukasada, jalur berhutan menuju dinding batu dengan beberapa aliran yang bertemu di kolam. Sisakan waktu untuk berjalan kembali ke atas.</p>
                    <p><strong>Pucak Manik, Wanagiri, Buleleng.</strong> Masih di Wanagiri, tiga air terjun berdekatan dapat dilihat dalam satu kunjungan. Tanyakan jalur masuk Pucak Manik secara khusus agar tidak mengikuti arah menuju Banyumala.</p>
                    <p><strong>Melanting, Munduk, Buleleng.</strong> Air terjun ini berada di Desa Munduk, Kecamatan Banjar. Jika menginap di desa, tanyakan kepada tuan rumah titik awal jalan kaki yang paling sesuai dengan rencana Anda.</p>
                    <p><strong>Nungnung, Pelaga, Badung.</strong> Di Kecamatan Petang, air jatuh sekitar 50 meter ke lembah. Sekitar 500 anak tangga memisahkan area masuk dari dasar, sehingga perjalanan naik perlu diperhitungkan sejak awal.</p>
                    <p>Berangkat pagi saat cuaca stabil. Bawa air minum, alas kaki berdaya cengkeram, dan kantong untuk membawa pulang sampah. Jika hujan deras baru turun, tanyakan apakah jalur masih dibuka. Ikuti tanda setempat dan jaga jarak dari kolam atau sungai ketika arus menguat.</p>
                    HTML,
                    '812f3e989efbb908d81a988afea5fdc44473894c777e8ec9129de446a9cadafd',
                ],
                'content_en' => [
                    <<<'HTML'
                    <p>In northern and central Bali, waterfall trails lead through forest, farmland and steep valleys. Each of these five stops can be a trip in its own right. Choose one that suits the time you have and the kind of walk you want.</p>
                    <p><strong>Sekumpul, Sawan, Buleleng.</strong> Twin streams drop side by side at the boundary of Sekumpul and Lemukih villages. If you plan to walk to the valley floor, ask a guide about the steps and any river crossings on your chosen route.</p>
                    <p><strong>Banyumala, Wanagiri, Buleleng.</strong> In Wanagiri village, Sukasada, a forest trail leads to a rock face where several streams meet in a pool. Leave time for the walk back uphill.</p>
                    <p><strong>Pucak Manik, Wanagiri, Buleleng.</strong> Also in Wanagiri, three neighbouring waterfalls can be seen on one visit. Ask for the Pucak Manik entrance specifically so you follow the right path from the village.</p>
                    <p><strong>Melanting, Munduk, Buleleng.</strong> This waterfall sits in Munduk village in Banjar. If you're staying in the village, ask your host which trailhead best suits your route for the day.</p>
                    <p><strong>Nungnung, Pelaga, Badung.</strong> In Petang, the stream falls about 50 metres into a valley. Around 500 steps separate the entrance from the valley floor, so plan for the climb back.</p>
                    <p>Start in the morning in settled weather. Bring drinking water, shoes with good grip and a bag for taking your rubbish out. After heavy rain, check whether the trail is open. Follow signs and keep clear of pools or rivers when the current is strong.</p>
                    HTML,
                    'f8396b1bbc32c6a858f2f200684461ece3f3e6bb468feb041fd4881afeaf25eb',
                ],
            ],
        ];
    }
}
