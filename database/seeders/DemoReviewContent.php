<?php

namespace Database\Seeders;

final class DemoReviewContent
{
    public static function byDestination(): array
    {
        return [
            'pantai-kelingking' => [
                'id' => [5, 'Dari atas, bentuk tebingnya langsung terlihat. Kami akhirnya cukup lama di gardu pandang, meski semula hanya mau berhenti sebentar.'],
                'en' => [4, 'I stayed at the viewpoint. The headland was as striking as I had hoped, and watching the waves from up there was enough for me.'],
            ],
            'sawah-terasering-jatiluwih' => [
                'id' => [5, 'Saya pilih jalur yang pendek. Bagian favorit saya justru waktu berhenti di pinggir jalan setapak dan mendengar air irigasi mengalir.'],
                'en' => [4, 'Great morning walk. The ground was slick after a shower, so I was glad I wore hiking shoes.'],
            ],
            'gunung-batur' => [
                'id' => [4, 'Angin di atas lebih dingin dari perkiraan. Sempat tertutup awan, lalu Danau Batur terlihat waktu kami bersiap turun.'],
                'en' => [5, 'The headlamp earned its place in my bag. We climbed in the dark and waited in the cold, then the lake came into view as the sky lightened.'],
            ],
            'air-terjun-sekumpul' => [
                'id' => [4, 'Turun tangga terasa mudah. Pas naik baru saya sadar seberapa jauh tadi berjalan. Pemandangan dua aliran dari atas sudah bagus.'],
                'en' => [5, 'Seeing both falls from the upper trail was my favourite part. I would leave more time for the return climb next time.'],
            ],
            'danau-beratan-bedugul' => [
                'id' => [4, 'Kabut sempat menutup danau. Saya berjalan pelan di tepi air sampai meru dan latar pegunungannya kelihatan lagi.'],
                'en' => [5, 'The temple looked very different as the clouds moved across the lake. I came for a quick photo and ended up walking along the shore.'],
            ],
            'air-terjun-nungnung' => [
                'id' => [3, 'Air terjunnya bagus, tapi tangganya cukup menguras tenaga. Lain kali saya akan bawa lebih banyak air untuk naik kembali.'],
                'en' => [5, 'You hear it well before the last steps. I kept back from the spray and still got a good view of the whole drop.'],
            ],
            'pantai-pasir-putih-candidasa' => [
                'id' => [4, 'Paling suka melihat bukit dari tepi pasir. Ombaknya sedang kuat, jadi kami jalan kaki saja sampai ujung teluk.'],
                'en' => [3, 'Lovely shoreline once I got there, but the downhill approach took a bit of care. I would go earlier to make the walk more comfortable.'],
            ],
            'hutan-mangrove-ngurah-rai' => [
                'id' => [5, 'Saya baru bisa melihat jelas bentuk akar bakau setelah berhenti di dekat bagian yang berlumpur. Tempat yang tenang buat jalan pelan.'],
                'en' => [4, 'It was interesting to see how the roots meet the tidal water. Bring insect repellent if you are planning to linger.'],
            ],
        ];
    }
}
