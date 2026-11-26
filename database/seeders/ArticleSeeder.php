<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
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
                'content_id' => '<p>Bali memiliki kekayaan alam yang luar biasa. Sebelum berkunjung, pastikan kamu sudah mempersiapkan diri dengan baik.</p>
                             <h3>1. Pakai pakaian yang sopan</h3>
                             <p>Banyak destinasi wisata alam Bali berada dekat dengan tempat suci. Gunakan pakaian yang menutupi bahu dan lutut.</p>
                             <h3>2. Bawa air minum sendiri</h3>
                             <p>Kurangi sampah plastik dengan membawa tumbler atau botol minum isi ulang.</p>
                             <h3>3. Datang pagi hari</h3>
                             <p>Kebanyakan destinasi alam lebih indah dan tidak terlalu ramai di pagi hari, terutama saat matahari terbit.</p>
                             <h3>4. Pesan tiket online</h3>
                             <p>Gunakan Bali Scenic untuk pesan tiket sebelum berangkat agar tidak perlu antre di loket.</p>',
                'content_en' => '<p>Bali has extraordinary natural wealth. Before visiting, make sure you are well prepared.</p>
                             <h3>1. Wear appropriate clothing</h3>
                             <p>Many of Bali\'s natural attractions are located near sacred sites. Wear clothing that covers shoulders and knees.</p>
                             <h3>2. Bring your own water</h3>
                             <p>Reduce plastic waste by bringing a tumbler or refillable water bottle.</p>
                             <h3>3. Arrive in the morning</h3>
                             <p>Most natural destinations are more beautiful and less crowded in the morning, especially at sunrise.</p>
                             <h3>4. Book tickets online</h3>
                             <p>Use Bali Scenic to book tickets before you go so you don\'t have to queue at the counter.</p>',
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
                'content_id' => '<p>Selain pantai dan sawah, Bali juga memiliki banyak air terjun yang menakjubkan dan belum banyak dikenal.</p>
                             <p>Beberapa di antaranya hanya bisa dicapai dengan trekking singkat melalui hutan tropis yang sejuk, menjadikannya petualangan yang tak terlupakan.</p>
                             <p>Pastikan kamu memakai alas kaki yang nyaman dan membawa cukup bekal sebelum memulai perjalanan ke air terjun tersembunyi ini.</p>',
                'content_en' => '<p>Beyond beaches and rice terraces, Bali also has many stunning waterfalls that are not yet widely known.</p>
                             <p>Some can only be reached by a short trek through cool tropical forests, making them an unforgettable adventure.</p>
                             <p>Make sure you wear comfortable footwear and bring enough supplies before heading to these hidden waterfalls.</p>',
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
