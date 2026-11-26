<?php

namespace Database\Seeders;

use App\Models\Blog;
use App\Models\Booking;
use App\Models\DayTour;
use App\Models\Review;
use App\Models\Tour;
use Illuminate\Database\Seeder;

class DummyAdminDataSeeder extends Seeder
{
    public function run(): void
    {
        $tours = Tour::query()->get();
        $dayTours = DayTour::query()->get();

        $firstNames = ['Andi', 'Siti', 'Rina', 'Dewi', 'Agus', 'Budi', 'Made', 'Komang', 'Nadia', 'Rizky'];
        $lastNames = ['Pratama', 'Wijaya', 'Santoso', 'Putri', 'Kusuma', 'Rahman', 'Saputra', 'Lestari'];
        $countries = ['Indonesia', 'Malaysia', 'Singapore', 'Australia', 'Germany', 'United Kingdom', 'Japan'];
        $bookingStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
        $paymentStatuses = ['pending', 'verifying', 'paid', 'refunded'];
        $inquiryStatuses = ['new', 'replied', 'closed'];

        for ($i = 1; $i <= 30; $i++) {
            $name = $firstNames[($i - 1) % count($firstNames)] . ' ' . $lastNames[($i * 3) % count($lastNames)];
            $email = "dummy.booking{$i}@example.test";
            $isDayTour = $i % 3 !== 0;
            $tour = $tours->isNotEmpty() ? $tours->get(($i - 1) % $tours->count()) : null;
            $dayTour = $dayTours->isNotEmpty() ? $dayTours->get(($i - 1) % $dayTours->count()) : null;
            $status = $bookingStatuses[($i - 1) % count($bookingStatuses)];

            Booking::query()->updateOrCreate(
                ['customer_email' => $email],
                [
                    'booking_type' => $isDayTour ? 'day_tour' : 'enquiry',
                    'tour_id' => $isDayTour ? null : ($tour?->id),
                    'day_tour_id' => $isDayTour ? ($dayTour?->id) : null,
                    'customer_name' => $name,
                    'customer_phone' => '+62 812 ' . str_pad((string) (80000000 + $i), 8, '0', STR_PAD_LEFT),
                    'country' => $countries[($i - 1) % count($countries)],
                    'travel_date' => now()->addDays(7 + $i),
                    'guests_count' => (($i - 1) % 6) + 1,
                    'special_requirements' =>
                        $isDayTour
                            ? 'Dummy booking untuk pengujian fitur admin. Permintaan antar jemput hotel.'
                            : 'Dummy inquiry untuk pengujian menu Inquiries. Ingin itinerary khusus dan budget fleksibel.',
                    'status' => $status,
                    'payment_status' => $paymentStatuses[($i - 1) % count($paymentStatuses)],
                    'inquiry_status' => $inquiryStatuses[($i - 1) % count($inquiryStatuses)],
                    'admin_notes' => $i % 4 === 0 ? 'Data dummy: perlu dicek dan diperbarui sebelum diproses.' : null,
                ]
            );
        }

        for ($i = 1; $i <= 20; $i++) {
            $name = $firstNames[($i * 2) % count($firstNames)] . ' ' . $lastNames[($i + 2) % count($lastNames)];
            $email = "dummy.inquiry{$i}@example.test";

            Booking::query()->updateOrCreate(
                ['customer_email' => $email],
                [
                    'booking_type' => 'enquiry',
                    'tour_id' => $tours->isNotEmpty() ? $tours->get(($i - 1) % $tours->count())->id : null,
                    'day_tour_id' => null,
                    'customer_name' => $name,
                    'customer_phone' => '+62 813 ' . str_pad((string) (70000000 + $i), 8, '0', STR_PAD_LEFT),
                    'country' => $countries[($i + 1) % count($countries)],
                    'travel_date' => now()->addDays(14 + $i),
                    'guests_count' => (($i - 1) % 5) + 1,
                    'special_requirements' => "Pesan dummy {$i}: mohon rekomendasi itinerary, hotel, dan waktu perjalanan terbaik.",
                    'status' => 'pending',
                    'payment_status' => 'pending',
                    'inquiry_status' => $inquiryStatuses[($i - 1) % count($inquiryStatuses)],
                    'admin_notes' => $i % 5 === 0 ? 'Dummy inquiry sudah ditinjau.' : null,
                ]
            );
        }

        for ($i = 1; $i <= 15; $i++) {
            $name = 'Dummy Review ' . $i;
            $tour = $tours->isNotEmpty() ? $tours->get(($i - 1) % $tours->count()) : null;
            $dayTour = $dayTours->isNotEmpty() && $i % 2 === 0
                ? $dayTours->get(($i - 1) % $dayTours->count())
                : null;

            Review::query()->updateOrCreate(
                ['customer_name' => $name],
                [
                    'customer_country' => $countries[($i - 1) % count($countries)],
                    'rating' => 3 + ($i % 3),
                    'content' => "Ini ulasan dummy {$i} untuk menguji fitur moderasi, persetujuan, edit, dan hapus review.",
                    'tour_id' => $dayTour ? null : ($tour?->id),
                    'day_tour_id' => $dayTour?->id,
                    'status' => $i % 3 === 0 ? 'approved' : 'pending',
                ]
            );
        }

        $articles = [
            ['informasi-destinasi-bali', 'Rekomendasi Destinasi Wisata Bali'],
            ['tips-liburan-keluarga', 'Tips Liburan Keluarga yang Nyaman'],
            ['panduan-musim-hujan', 'Panduan Wisata Saat Musim Hujan'],
            ['festival-budaya-terbaru', 'Festival Budaya Terbaru di Bali'],
            ['wisata-alam-bali', 'Wisata Alam Bali yang Wajib Dikunjungi'],
            ['kuliner-khas-bali', 'Kuliner Khas Bali untuk Wisatawan'],
            ['penginapan-ramah-keluarga', 'Penginapan Ramah Keluarga di Bali'],
            ['pakaian-adat-dan-etika', 'Pakaian Adat dan Etika Berkunjung'],
        ];

        foreach ($articles as $index => [$slug, $title]) {
            Blog::query()->updateOrCreate(
                ['slug' => 'dummy-' . $slug],
                [
                    'title' => '[DUMMY] ' . $title,
                    'excerpt' => 'Artikel dummy untuk menguji publish, draft, edit, dan hapus pada fitur Informations.',
                    'content' => "Konten dummy {$index}.\n\nArtikel ini dibuat hanya untuk pengujian tampilan admin dan halaman publik Bali SCENIC.",
                    'category' => ['Berita Wisata', 'Panduan Perjalanan', 'Tips Wisata'][($index) % 3],
                    'status' => $index % 3 === 0 ? 'draft' : 'published',
                    'published_at' => $index % 3 === 0 ? null : now()->subDays($index),
                    'cover_image' => null,
                    'user_id' => null,
                ]
            );
        }

        $this->command?->info('Dummy admin data created: 30 bookings, 20 inquiries, 15 reviews, and 8 informations.');
    }
}
