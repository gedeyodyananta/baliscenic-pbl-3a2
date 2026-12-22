<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    public static function beginnerGuideContent(): array
    {
        return [
            'content_en' => <<<'HTML'
                <p>Before you leave for a walk, check where the route begins, what you need to carry, and how you will get back. Make a separate plan for any temple you intend to visit along the way.</p>
                <h2>Choose a route that suits your group</h2>
                <p>Start with the destination’s visitor information. Check opening hours, the meeting point, whether a guide is required, and how much walking the route involves. If you are visiting after rain, ask staff about trail conditions and follow any closure signs. Leave enough time to return at a comfortable pace.</p>
                <figure>
                    <img src="/images/destinations/jatiluwih-valley.webp" alt="Green rice terraces following the contours of the Jatiluwih valley" width="1920" height="1081">
                    <figcaption>Rice terraces at Jatiluwih, Tabanan.</figcaption>
                </figure>
                <h2>Dress for walking and sacred sites</h2>
                <p>Bring footwear that grips the surface you will walk on. If you plan to enter temple grounds, cover your shoulders and knees and check whether the temple asks you to wear a sarong or sash. Let ceremonies proceed without interruption and follow directions from temple staff. See the <a href="https://www.indonesia.travel/id/en/travel-ideas/heritage/6-must-visit-temples-in-bali-to-experience-bliss">Indonesia Travel temple guide</a>.</p>
                <h2>Carry water and take your rubbish with you</h2>
                <p>Fill a reusable bottle before setting out and bring enough water for the walk and the return. Pack out rubbish where bins are unavailable, and stay on visitor paths where they are marked. See the <a href="https://pariwisata.denpasarkota.go.id/berita/the-provincial-government-of-bali-issued-an-official-do-and-dont-card-for-foreign-tourist-while-in-bali">local visitor guidance</a>.</p>
                <h2>Check your ticket before leaving</h2>
                <p>If you booked through Bali Scenic, confirm the destination and visit date, then keep the e-ticket where you can find it at the entrance. Check the destination page for any separate arrangements for guides or entry.</p>
                HTML,
            'content_id' => <<<'HTML'
                <p>Sebelum berangkat, cek titik awal jalur, perlengkapan yang perlu dibawa, dan cara pulang. Siapkan juga pakaian dan perlengkapan yang diminta jika ingin singgah di pura.</p>
                <h2>Pilih jalur yang sesuai untuk rombongan</h2>
                <p>Lihat informasi kunjungan destinasi untuk mengecek jam buka, titik temu, kebutuhan pemandu, dan jarak yang harus ditempuh. Jika berkunjung setelah hujan, tanyakan kondisi jalur kepada petugas dan patuhi tanda penutupan. Sisakan waktu agar perjalanan kembali tidak terburu-buru.</p>
                <figure>
                    <img src="/images/destinations/jatiluwih-valley.webp" alt="Sawah hijau berundak mengikuti kontur lembah Jatiluwih" width="1920" height="1081">
                    <figcaption>Sawah terasering di Jatiluwih, Tabanan.</figcaption>
                </figure>
                <h2>Sesuaikan pakaian dengan jalur dan tempat suci</h2>
                <p>Pilih alas kaki dengan daya cengkeram yang sesuai dengan jalur. Jika ingin masuk ke area pura, tutupi bahu dan lutut serta cek apakah pengunjung perlu memakai kain atau selendang. Hormati upacara yang sedang berlangsung dan ikuti arahan petugas pura. Lihat <a href="https://www.indonesia.travel/id/en/travel-ideas/heritage/6-must-visit-temples-in-bali-to-experience-bliss">panduan pura dari Indonesia Travel</a>.</p>
                <h2>Bawa air minum dan sampah kembali</h2>
                <p>Isi botol minum pakai ulang sebelum berangkat dan bawa air yang cukup untuk perjalanan pergi dan pulang. Jika tidak ada tempat sampah, bawa kembali sampah Anda. Ikuti jalur pengunjung yang sudah ditandai. Lihat <a href="https://pariwisata.denpasarkota.go.id/berita/the-provincial-government-of-bali-issued-an-official-do-and-dont-card-for-foreign-tourist-while-in-bali">panduan berkunjung dari pemerintah daerah</a>.</p>
                <h2>Periksa tiket sebelum berangkat</h2>
                <p>Jika memesan lewat Bali Scenic, pastikan destinasi dan tanggal kunjungan sudah benar. Simpan e-tiket di tempat yang mudah ditemukan saat tiba di pintu masuk. Cek halaman destinasi untuk mengetahui ketentuan terpisah mengenai pemandu atau akses masuk.</p>
                HTML,
        ];
    }

    public static function waterfallGuideContent(): array
    {
        return [
            'content_en' => <<<'HTML'
                <p>Allow time for the walk back when choosing a waterfall. Some paths involve long stair climbs, while others include a river crossing.</p>
                <h2>Sekumpul, Buleleng</h2>
                <p>Two falls cascade side by side near the boundary between Sekumpul and Lemukih. The <a href="https://visitnorthbali.bulelengkab.go.id/informasi/detail?kode=34010101&amp;slug=air-terjun-sekumpul">Visit North Bali guide</a> describes stairs and a river crossing on the approach from below. Ask staff at the entrance which route suits your group.</p>
                <h2>Banyumala, Wanagiri</h2>
                <p><a href="https://disbudpar.bulelengkab.go.id/informasi/detail/artikel/65_megahnya-air-terjun-kembar-banyumala-sepotong-surga-di-bali-utara">Banyumala is in Wanagiri, Sukasada</a>. Several streams run down the rock face into a pool. Leave time for the climb back from the falls.</p>
                <h2>Pucak Manik, Wanagiri</h2>
                <p>Three falls fed by the same water source share a valley at Pucak Manik. The <a href="https://disbudpar.bulelengkab.go.id/informasi/detail/infografis/26_air-terjun-pucak-manik">Buleleng tourism office</a> describes a footpath and earthen steps that can get slippery in wet weather.</p>
                <h2>Melanting, Munduk</h2>
                <p><a href="https://visitnorthbali.bulelengkab.go.id/informasi/detail?kode=34010101&amp;slug=melanting-waterfall">Melanting is in Munduk village</a>, in the Banjar district of Buleleng. If you are staying in Munduk, ask your host where to start the walk to Melanting.</p>
                <h2>Nungnung, Badung</h2>
                <p>Reaching the falls means descending into a gorge. The <a href="https://sita.badungkab.go.id/en/destinations/the-beauty-of-nungnung-waterfall-in-north-badung-bali">Badung tourism office</a> describes a route with around 500 steps. Plan for the climb back when deciding how much time to spend there.</p>
                <h2>Before you set out</h2>
                <p>Bring drinking water and shoes with grip. After heavy rain, ask whether the trail is open and follow directions from staff.</p>
                HTML,
            'content_id' => <<<'HTML'
                <p>Saat memilih air terjun, sisakan waktu untuk perjalanan kembali. Beberapa jalur memiliki banyak anak tangga, sementara jalur lain mengharuskan pengunjung menyeberangi sungai.</p>
                <h2>Sekumpul, Buleleng</h2>
                <p>Dua aliran air jatuh berdampingan di dekat perbatasan Desa Sekumpul dan Lemukih. <a href="https://visitnorthbali.bulelengkab.go.id/informasi/detail?kode=34010101&amp;slug=air-terjun-sekumpul">Panduan Visit North Bali</a> menyebut adanya tangga dan penyeberangan sungai pada jalur menuju dasar lembah. Tanyakan kepada petugas di pintu masuk rute yang sesuai untuk rombongan Anda.</p>
                <h2>Banyumala, Wanagiri</h2>
                <p><a href="https://disbudpar.bulelengkab.go.id/informasi/detail/artikel/65_megahnya-air-terjun-kembar-banyumala-sepotong-surga-di-bali-utara">Banyumala berada di Desa Wanagiri, Kecamatan Sukasada</a>. Beberapa aliran turun dari dinding batu ke kolam di bawahnya. Sisakan waktu untuk berjalan menanjak kembali dari air terjun.</p>
                <h2>Pucak Manik, Wanagiri</h2>
                <p>Tiga air terjun dari satu sumber air mengalir ke lembah yang sama di Pucak Manik. <a href="https://disbudpar.bulelengkab.go.id/informasi/detail/infografis/26_air-terjun-pucak-manik">Dinas Pariwisata Buleleng</a> menyebut jalan setapak dan tangga tanah yang dapat licin saat hujan.</p>
                <h2>Melanting, Munduk</h2>
                <p><a href="https://visitnorthbali.bulelengkab.go.id/informasi/detail?kode=34010101&amp;slug=air-terjun-melanting">Melanting berada di Desa Munduk</a>, Kecamatan Banjar, Buleleng. Jika menginap di Munduk, tanyakan kepada tuan rumah di mana jalur pejalan kaki menuju Melanting bermula.</p>
                <h2>Nungnung, Badung</h2>
                <p>Untuk mencapai air terjun, pengunjung turun ke lembah. Menurut <a href="https://sita.badungkab.go.id/en/destinations/the-beauty-of-nungnung-waterfall-in-north-badung-bali">Dinas Pariwisata Badung</a>, jalurnya memiliki sekitar 500 anak tangga. Perhitungkan waktu untuk naik kembali saat menentukan lama kunjungan.</p>
                <h2>Sebelum berangkat</h2>
                <p>Bawa air minum dan alas kaki dengan daya cengkeram yang baik. Setelah hujan deras, tanyakan apakah jalur masih dibuka dan ikuti arahan petugas.</p>
                HTML,
        ];
    }

    public function run(): void
    {
        $authorId = User::where('role', 'admin')->orderBy('id')->value('id');

        $articles = [
            [
                'slug' => 'tips-wisata-alam-bali',
                'cover_image' => null,
                'category_id' => 'Tips Perjalanan',
                'category_en' => 'Travel Tips',
                'title_id' => 'Tips Wisata Alam Bali untuk Pemula',
                'title_en' => 'Bali Nature Tourism Tips for Beginners',
                'excerpt_id' => 'Panduan lengkap bagi kamu yang pertama kali ingin menjelajahi wisata alam Bali. Dari persiapan, perlengkapan, hingga etika berkunjung.',
                'excerpt_en' => 'A complete guide for first-time visitors to Bali\'s natural attractions. From preparation and gear to visitor etiquette.',
                ...self::beginnerGuideContent(),
                'status' => Article::STATUS_PUBLISHED,
                'published_at' => '2026-11-15 00:00:00',
                'user_id' => $authorId,
            ],
            [
                'slug' => 'destinasi-air-terjun-bali',
                'cover_image' => null,
                'category_id' => 'Destinasi',
                'category_en' => 'Destinations',
                'title_id' => '5 Air Terjun Tersembunyi di Bali yang Wajib Dikunjungi',
                'title_en' => '5 Hidden Waterfalls in Bali You Must Visit',
                'excerpt_id' => 'Bali menyimpan banyak air terjun indah yang jarang diketahui wisatawan. Berikut 5 air terjun tersembunyi yang sayang untuk dilewatkan.',
                'excerpt_en' => 'Bali hides many beautiful waterfalls that few tourists know about. Here are 5 hidden waterfalls you shouldn\'t miss.',
                ...self::waterfallGuideContent(),
                'status' => Article::STATUS_PUBLISHED,
                'published_at' => '2026-11-10 00:00:00',
                'user_id' => $authorId,
            ],
            [
                'slug' => 'etika-wisata-alam',
                'cover_image' => null,
                'category_id' => 'Panduan',
                'category_en' => 'Guide',
                'title_id' => 'Etika Berwisata Alam yang Perlu Kamu Tahu',
                'title_en' => 'Nature Tourism Etiquette You Should Know',
                'excerpt_id' => 'Menjadi wisatawan yang bertanggung jawab adalah kewajiban kita semua. Pelajari etika wisata alam agar keindahan Bali tetap terjaga.',
                'excerpt_en' => 'Being a responsible tourist is everyone\'s responsibility. Learn nature tourism etiquette to keep Bali beautiful.',
                'content_id' => '<p>Wisata alam yang bertanggung jawab berarti kita ikut menjaga kelestarian lingkungan untuk generasi mendatang.</p>
                             <p><strong>Jangan tinggalkan sampah.</strong> Bawa kembali semua sampahmu atau buang di tempat yang tersedia.</p>
                             <p><strong>Jangan merusak tanaman atau batu.</strong> Hindari mengambil apapun dari alam sebagai kenang-kenangan.</p>
                             <p><strong>Hormati ritual setempat.</strong> Bali penuh dengan tradisi dan upacara adat. Bersikaplah sopan dan tidak mengganggu.</p>',
                'content_en' => '<p>Responsible nature tourism means we also help preserve the environment for future generations.</p>
                             <p><strong>Don\'t leave trash.</strong> Take all your garbage back or dispose of it in available bins.</p>
                             <p><strong>Don\'t damage plants or rocks.</strong> Avoid taking anything from nature as a souvenir.</p>
                             <p><strong>Respect local rituals.</strong> Bali is full of traditions and ceremonies. Be respectful and non-disruptive.</p>',
                'status' => Article::STATUS_PUBLISHED,
                'published_at' => '2026-11-05 00:00:00',
                'user_id' => $authorId,
            ],
        ];

        foreach ($articles as $article) {
            Article::firstOrCreate(
                ['slug' => $article['slug']],
                $article
            );
        }
    }
}
