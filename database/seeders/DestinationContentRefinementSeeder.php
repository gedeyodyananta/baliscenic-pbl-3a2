<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Refines descriptions, additional information, open_days, and opening_hours
 * for all existing Bali Scenic destinations.
 *
 * Changes per destination:
 *  - description / description_en: rewritten in natural, editorial English and Indonesian.
 *    Factual references sourced from: thebaliguideline.com (2026), balitraveller.com.au,
 *    traveltriangle.com (2026), palm-living.com, mountbatur.org, unesco.org,
 *    culturalheritageonline.com, jatiluwih.id, raftingbali.net, traveldojo.com (2026).
 *  - additional_information / additional_information_en: stripped of content already
 *    covered by opening_hours, address, facilities, and visitor_guidelines.
 *  - open_days: split into Indonesian only (English equivalent is "Daily" for all).
 *    The column has no locale variant; the view handles display.
 *  - opening_hours: Jatiluwih corrected from 17.00 to 18.00 per jatiluwih.id and
 *    traveldojo.com (multiple sources consistently report 07:00–18:00 / 08:00–18:00).
 *    Encoding artifacts (â€") corrected to en-dash (–).
 *
 * This seeder updates only the listed columns and skips unrelated fields.
 */
class DestinationContentRefinementSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->data() as $slug => $fields) {
            $affected = DB::table('destinations')
                ->where('slug', $slug)
                ->update($fields);

            if ($affected === 0) {
                $this->command?->warn("Skipped '{$slug}': not found or no change.");
            } else {
                $this->command?->info("Updated '{$slug}'.");
            }
        }
    }

    private function data(): array
    {
        return [

            // ── 1. Pantai Kelingking ──────────────────────────────────────────────
            // "kelingking" = little finger (Indonesian) — thebaliguideline.com 2026
            // Limestone headland ~180 m above beach, Karang Dawa hamlet, Bunga Mekar
            // Swimming prohibited due to currents — thebaliguideline.com 2026
            'pantai-kelingking' => [
                'open_days' => 'Setiap hari',

                'description' => 'Di Desa Bunga Mekar, Nusa Penida, tanjung kapur Pantai Kelingking menjorok ke Samudra Hindia. Kata "kelingking" berarti jari kelingking dalam bahasa Indonesia, dan dari gardu pandang di Dusun Karang Dawa, ujung tanjung yang sempit itu terlihat jelas memanjang di atas teluk sekitar 180 meter di bawahnya. Sebagian besar pengunjung melihat kesamaannya dengan siluet dinosaurus.

Jalur turun ke pantai sangat curam dan membutuhkan kondisi fisik yang baik. Pantai di bawah biasanya memiliki ombak dan arus yang kuat sehingga berenang dilarang. Pemandangan dari bagian atas sudah menjadi daya tarik tersendiri, dengan laut berwarna biru di latar belakang dan vegetasi hijau yang menutupi tebing kapur.',

                'description_en' => 'In Bunga Mekar on Nusa Penida, the limestone headland of Pantai Kelingking extends into the Indian Ocean. The word "kelingking" means little finger in Indonesian, and from the viewpoint in Karang Dawa hamlet the narrow promontory is visible stretching above a cove roughly 180 metres below. Most visitors recognise a resemblance to a dinosaur silhouette.

The path down to the beach is very steep and requires a reasonable level of fitness. The beach below typically has strong waves and currents, so swimming is not permitted. The main reason to visit is the view from the top, which takes in the headland, the sea, and the green-covered limestone cliffs.',

                'additional_information' => 'Nusa Penida dapat dicapai dari Sanur dengan kapal cepat sekitar 45 menit. Dari pelabuhan, perjalanan darat ke Pantai Kelingking membutuhkan waktu sekitar 45–60 menit.',

                'additional_information_en' => 'Nusa Penida is reached from Sanur by fast boat, roughly a 45-minute crossing. From the harbour, the drive to Pantai Kelingking takes about 45–60 minutes.',
            ],

            // ── 2. Sawah Terasering Jatiluwih ────────────────────────────────────
            // UNESCO World Heritage (2012) — culturalheritageonline.com
            // Subak irrigation since 9th century — indonesia-travel.com
            // ~700m elevation, near Mount Batukaru — bali.com
            // Five marked trails 1–4 hours — jatiluwih.id (official)
            // Opening hours corrected: 08.00–18.00 WITA — multiple sources
            'sawah-terasering-jatiluwih' => [
                'open_days'     => 'Setiap hari',
                'opening_hours' => '08.00–18.00 WITA',

                'description' => 'Sawah terasering Jatiluwih terletak di lereng Gunung Batukaru, Kecamatan Penebel, Tabanan, pada ketinggian sekitar 700 meter di atas permukaan laut. Kawasan ini merupakan bagian dari Warisan Budaya Dunia UNESCO "Lanskap Budaya Provinsi Bali: Sistem Subak" yang ditetapkan pada tahun 2012. Petani setempat masih mengolah sawah menggunakan subak, sistem pengairan kooperatif yang telah digunakan sejak abad ke-9 dan menghubungkan pengelolaan air dengan nilai-nilai budaya dan keagamaan Bali.

Dari jalur berjalan kaki yang tersebar di kawasan ini, pengunjung dapat melihat bagaimana petak-petak sawah berubah warna mengikuti siklus tanam, dari hijau muda saat baru ditanam hingga kuning keemasan saat panen. Ada lima jalur resmi dengan durasi sekitar satu hingga empat jam.',

                'description_en' => 'The rice terraces of Jatiluwih occupy the slopes of Mount Batukaru in Penebel, Tabanan, at about 700 metres above sea level. The site is part of the UNESCO World Heritage property "Cultural Landscape of Bali Province: the Subak System", inscribed in 2012. Local farmers continue to work the fields using subak, the cooperative irrigation system in use since the 9th century that connects water management with Balinese cultural and religious values.

From the walking paths across the site, visitors can see how the colour of the rice plots shifts with the planting cycle, from pale green when newly planted to gold at harvest. Five marked trails are available, with durations of roughly one to four hours.',

                'additional_information' => null,
                'additional_information_en' => null,
            ],

            // ── 3. Gunung Batur ───────────────────────────────────────────────────
            // 1,717m — mountbatur.org
            // Double caldera: outer ~29,300 years, inner ~20,150 years — wikiwand.com, tourbyspot.com
            // Active stratovolcano, Batur UNESCO Global Geopark — unesco.org
            // Last eruption recorded 2000 — wikipedia (non-verbatim fact)
            'gunung-batur' => [
                'open_days'     => 'Setiap hari',
                'opening_hours' => 'Trek dimulai sekitar pukul 02.00–04.00 WITA; puncak dicapai saat matahari terbit (~06.00 WITA)',

                'description' => 'Gunung Batur adalah gunung berapi aktif setinggi 1.717 meter di Kecamatan Kintamani, Bangli. Puncaknya berdiri di dalam sistem kaldera ganda: kaldera luar berdiameter sekitar 10 × 13 km terbentuk sekitar 29.300 tahun lalu, diikuti oleh kaldera dalam yang lebih kecil sekitar 20.150 tahun kemudian. Danau Batur mengisi bagian tenggara kaldera, dan kawasan ini termasuk dalam Batur UNESCO Global Geopark.

Pendakian menuju puncak dimulai sebelum fajar dari kawasan Toya Bungkah. Saat cuaca cerah, jalur atas menawarkan pandangan ke Danau Batur di bawah, pegunungan Bali di kejauhan, dan langit yang berangsur terang menjelang matahari terbit. Gunung Batur tetap aktif secara vulkanik dan terakhir kali tercatat meletus pada tahun 2000.',

                'description_en' => 'Gunung Batur is an active volcano at 1,717 metres in Kintamani, Bangli. Its summit sits inside a double-caldera system: the outer caldera, roughly 10 by 13 km across, formed about 29,300 years ago, with a smaller inner caldera collapsing some 20,150 years later. Lake Batur fills the southeastern floor of the caldera, and the wider area is part of the Batur UNESCO Global Geopark.

The hike to the summit begins before dawn from the Toya Bungkah area. In clear weather, the upper slopes look out over Lake Batur below, the mountains of Bali in the distance, and the sky brightening towards sunrise. Mount Batur remains volcanically active and was last recorded erupting in 2000.',

                'additional_information' => null,
                'additional_information_en' => null,
            ],

            // ── 4. Air Terjun Sekumpul ────────────────────────────────────────────
            // "Sekumpul" from "kumpulan" (a group) — palm-living.com
            // ~80m height generally cited; thebaliguideline.com notes no official measurement published
            // Two principal falls: one spring-fed (clear), one river-fed (can run brown after rain)
            // Cluster of falls, Sawan, Buleleng — traveltriangle.com 2026
            'air-terjun-sekumpul' => [
                'open_days'     => 'Setiap hari',
                'opening_hours' => '08.00–17.00 WITA',

                'description' => 'Air Terjun Sekumpul berada di perbatasan Desa Sekumpul dan Lemukih, Kecamatan Sawan, Buleleng, di perbukitan Bali Utara. Nama "sekumpul" berasal dari kata kumpulan, merujuk pada sekelompok air terjun yang berdekatan di lembah berhutan yang sama. Dua air terjun utama jatuh berdampingan dari ketinggian sekitar 80 meter: satu bersumber dari mata air gunung sehingga airnya jernih, satu lagi bersumber dari sungai dan dapat tampak lebih keruh setelah hujan lebat.

Pengunjung dapat melihat kedua air terjun dari gardu pandang di bagian atas, atau turun ke dasar lembah melalui jalur dengan anak tangga yang curam. Jalur turun membutuhkan kondisi fisik yang baik dan alas kaki berdaya cengkeram, terutama setelah hujan.',

                'description_en' => 'Air Terjun Sekumpul stands at the boundary of Sekumpul and Lemukih villages in Sawan, Buleleng, in the hills of North Bali. The name "sekumpul" comes from the word kumpulan, meaning a group, referring to a cluster of waterfalls that share the same forested valley. Two principal falls drop side by side from roughly 80 metres: one is fed by a mountain spring and runs clear, the other by a river and can run brown after heavy rain.

Visitors can see both falls from an upper viewpoint, or take a trail down to the valley floor for a closer look. The descent involves steep steps and requires a reasonable level of fitness and grippy footwear, particularly after rain.',

                'additional_information' => null,
                'additional_information_en' => null,
            ],

            // ── 5. Danau Beratan Bedugul ──────────────────────────────────────────
            // Founded 1633, Mengwi Kingdom — balitraveller.com.au, ubudcenter.com
            // Dedicated to Dewi Danu — wikipedia (non-verbatim fact), thebaliguideline.com
            // 11-storey meru — wikipedia fact
            // ~1,200m elevation — traveltriangle.com 2026
            'danau-beratan-bedugul' => [
                'open_days'     => 'Setiap hari',
                'opening_hours' => '07.00–19.00 WITA',

                'description' => 'Danau Beratan terletak di dataran tinggi Bedugul, Candikuning, Baturiti, Tabanan, pada ketinggian sekitar 1.200 meter di atas permukaan laut. Di tepi barat danau, Pura Ulun Danu Beratan berdiri dengan meru bertingkat sebelas yang dapat tampak seolah mengapung di atas permukaan air saat danau sedang tinggi. Pura ini dibangun pada tahun 1633 oleh Kerajaan Mengwi dan dipersembahkan kepada Dewi Danu, dewi air, danau, dan sungai yang dipercaya mengairi sawah-sawah di Bali Tengah.

Jalur pengunjung di sekitar tepi danau memberikan beberapa sudut pandang terhadap kompleks pura berlatar pegunungan. Kawasan ini sering diselimuti kabut tipis di pagi hari, dan suhu udara lebih sejuk dibandingkan kawasan pesisir.',

                'description_en' => 'Lake Beratan sits in the Bedugul highlands at Candikuning, Baturiti, Tabanan, at roughly 1,200 metres above sea level. On the western shore, Pura Ulun Danu Beratan rises with an eleven-tiered meru that can appear to float when the lake is at its highest. The temple was founded in 1633 by the Mengwi Kingdom and is dedicated to Dewi Danu, the goddess of water, lakes and rivers, who is venerated as the source of irrigation for central Bali.

Paths along the shore give several views of the temple complex against the mountains. The site is often covered by light mist in the morning, and the air is noticeably cooler than the coastal lowlands.',

                'additional_information' => null,
                'additional_information_en' => null,
            ],

            // ── 6. Air Terjun Nungnung ────────────────────────────────────────────
            // ~50m height — discoverbali.org, tripoto.com (consistent across multiple sources)
            // ~900m elevation — world-of-waterfalls.com
            // Dense forest, ~500 steps — alltrails.com, sadararesort.com
            'air-terjun-nungnung' => [
                'open_days'     => 'Setiap hari',
                'opening_hours' => '08.00–17.00 WITA',

                'description' => 'Air Terjun Nungnung terletak di Desa Pelaga, Kecamatan Petang, Badung, pada ketinggian sekitar 900 meter di atas permukaan laut. Air terjun ini memiliki lebar sekitar 20 meter dan jatuh sekitar 50 meter ke kolam berbatu di dasar lembah berhutan. Debit airnya relatif besar, menghasilkan percikan yang memengaruhi udara di sekitarnya dan terdengar dari jauh sebelum terlihat.

Jalur menuju air terjun melewati sekitar 500 anak tangga yang curam ke dasar lembah. Perjalanan kembali seluruhnya berupa pendakian tangga, sehingga membutuhkan kondisi fisik yang baik. Air Terjun Nungnung termasuk salah satu air terjun tertinggi di Bali dan lebih jarang dikunjungi dibandingkan destinasi serupa di sekitar Ubud.',

                'description_en' => 'Air Terjun Nungnung is in Pelaga Village, Petang, Badung, at an elevation of about 900 metres above sea level. The falls are roughly 20 metres wide and drop about 50 metres into a rocky pool at the base of a wooded valley. The volume of water is substantial, producing a persistent spray that cools the air nearby and can be heard well before the falls come into view.

The trail down involves roughly 500 steep steps, and the return journey is entirely uphill, so a good level of fitness is needed. Air Terjun Nungnung is among the tallest waterfalls in Bali and receives fewer visitors than similar sites closer to Ubud.',

                'additional_information' => null,
                'additional_information_en' => null,
            ],

            // ── 7. Pantai Pasir Putih ─────────────────────────────────────────────
            // Cove between Bugbug and Perasi villages — thebaliguideline.com 2026, hotels.com
            // ~8 km east of Candidasa — thebaliguideline.com 2026
            // Calm water, coral for snorkelling — thebaliguideline.com 2026, traveldojo.com
            // Sand mixed white and black — hotels.com
            'pantai-pasir-putih-candidasa' => [
                'open_days'     => 'Setiap hari',
                'opening_hours' => '08.00–18.00 WITA',

                'description' => 'Pantai Pasir Putih, dikenal juga sebagai Virgin Beach, adalah sebuah teluk berpasir yang terletak di antara dua bukit berhutan di wilayah Desa Adat Bugbug, sekitar 8 km di sebelah timur Candidasa, Karangasem. Pantai ini dapat dicapai melalui jalan turun dari arah Bukit Asah. Pasirnya berwarna putih cerah dengan corak hitam di beberapa bagian, dan kondisi air biasanya tenang karena terlindung oleh tanjung di kedua sisi.

Air yang jernih dan relatif tenang membuat pantai ini cocok untuk berenang dan snorkeling. Terumbu karang dapat ditemukan dekat garis pantai di sisi-sisinya. Deretan warung beratap sederhana menyediakan makanan dan minuman di sepanjang pantai.',

                'description_en' => 'Pantai Pasir Putih, also known as Virgin Beach, is a sandy cove between two wooded headlands in the customary village of Bugbug, about 8 km east of Candidasa, Karangasem. It is reached by a downhill road from the Bukit Asah direction. The sand is pale with darker streaks in places, and the water is usually calm because the bay is sheltered on both sides.

The clear, relatively calm conditions make it suitable for swimming and snorkelling. Coral can be found near the shoreline at either end of the cove. A row of simple warungs along the beach provides food and drinks.',

                'additional_information' => null,
                'additional_information_en' => null,
            ],

            // ── 8. Hutan Mangrove Ngurah Rai ─────────────────────────────────────
            // 1,373 hectares — raftingbali.net, balitouristic.com (consistent)
            // 2km wooden boardwalk — raftingbali.net
            // Benoa Bay tidal habitat — jica.go.jp, atlantis-press.com
            // Tahura = Taman Hutan Raya — raftingbali.net, balitouristic.com
            // Opening hours: not confirmed precisely; guidelines note to check
            'hutan-mangrove-ngurah-rai' => [
                'open_days'     => 'Setiap hari',
                'opening_hours' => null, // Not independently confirmed with precision

                'description' => 'Hutan Mangrove Ngurah Rai, atau Taman Hutan Raya (Tahura) Ngurah Rai, adalah kawasan konservasi mangrove seluas 1.373 hektare di sekitar Teluk Benoa, antara Kota Denpasar dan Kabupaten Badung. Hutan ini berfungsi sebagai habitat pasang surut yang melindungi garis pantai dan mendukung keanekaragaman hayati, termasuk ikan, burung, dan biota laut yang mengandalkan ekosistem mangrove.

Jembatan kayu sepanjang sekitar 2 km memungkinkan pengunjung berjalan di atas kawasan tanpa menginjak lumpur. Di Pemogan terdapat Mangrove Information Center yang memberikan informasi tentang konservasi, pembibitan, dan kunjungan edukasi. Lokasi kawasan ini berjarak sekitar 10–15 menit berkendara dari Bandara Ngurah Rai.',

                'description_en' => 'Hutan Mangrove Ngurah Rai, or the Ngurah Rai Grand Forest Park (Tahura), is a 1,373-hectare mangrove conservation area around Benoa Bay, between Denpasar and Badung. The forest acts as tidal habitat that protects the shoreline and supports biodiversity, including fish, birds, and marine life that depend on the mangrove ecosystem.

A wooden boardwalk of about 2 km lets visitors walk through the forest without stepping in the mud. The Mangrove Information Center in Pemogan provides information on conservation, the nursery, and educational visits. The site is about 10–15 minutes by vehicle from Ngurah Rai Airport.',

                'additional_information' => 'Hubungi pengelola untuk memastikan jam kunjung dan jalur yang dibuka, karena pengaturan operasional dapat berubah.',

                'additional_information_en' => 'Contact the site manager to confirm visiting hours and which routes are currently open, as operational arrangements can change.',
            ],
        ];
    }
}
