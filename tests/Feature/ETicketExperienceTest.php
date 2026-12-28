<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\DestinationPhoto;
use App\Models\PaymentAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ETicketExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_booking_shows_a_ticket_with_its_details_actions_and_dot_navigation(): void
    {
        $this->seed();

        $customer = User::create([
            'name' => 'Ticket Visitor',
            'email' => 'ticket@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $destination = Destination::active()->firstOrFail();
        DestinationPhoto::where('destination_id', $destination->id)->delete();
        DestinationPhoto::create([
            'destination_id' => $destination->id,
            'image_path' => 'destinasi/missing-ticket-photo-test.jpg',
            'sort_order' => 1,
        ]);
        $booking = Booking::create([
            'booking_code' => Booking::generateCode(),
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => $customer->name,
            'address' => 'Denpasar',
            'phone' => '081234567890',
            'email' => $customer->email,
            'visit_date' => now()->addDays(2)->toDateString(),
            'ticket_quantity' => 2,
            'total_amount' => $destination->ticket_price * 2,
            'status' => Booking::STATUS_PAID,
            'payment_deadline' => now()->addDay(),
        ]);
        PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-' . $booking->booking_code . '-TICKET01',
            'gross_amount' => $booking->total_amount,
            'transaction_id' => 'verified-ticket-transaction',
            'transaction_status' => 'settlement',
            'status' => 'paid',
        ]);
        foreach (['pending', 'failed'] as $status) {
            PaymentAttempt::create([
                'booking_id' => $booking->id,
                'order_id' => 'BS-' . $booking->booking_code . '-' . $status,
                'gross_amount' => $booking->total_amount,
                'status' => $status,
            ]);
        }

        $response = $this->actingAs($customer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('assets/branding/baliscenic-dark.svg', false)
            ->assertSee($booking->booking_code)
            ->assertSee($destination->localizedName())
            ->assertSee($customer->name)
            ->assertSee('id="payment-status"', false)
            ->assertSee('How to use your ticket')
            ->assertSee('Present this e-ticket at the ticket counter on your selected visit date.')
            ->assertSee('id="download-ticket"', false)
            ->assertSee(route('bookings.ticket.download', $booking->booking_code))
            ->assertSee('id="print-ticket"', false)
            ->assertSee('id="copy-booking-code"', false)
            ->assertSee('data-site-notices', false)
            ->assertDontSee('class="bk-eticket-thumb"', false)
            ->assertSee('class="public-navigation-page page-booking page-booking--show page-eticket"', false)
            ->assertSee('id="homeNavigationTrigger"', false)
            ->assertSee('class="bs-footer bs-footer--compact"', false)
            ->assertDontSee('bs-footer__compact-wordmark', false)
            ->assertSee('class="bs-footer__compact-copyright"', false)
            ->assertDontSee('bs-footer__brand-statement', false)
            ->assertDontSee('class="container navbar"', false)
            ->assertDontSee('id="navMenu"', false);

        $this->assertSame(3, substr_count($response->getContent(), 'booking-progress__item--complete'));
        $response->assertDontSee('aria-current="step"', false);

        $this->withSession(['locale' => 'id'])->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('Kode pemesanan')
            ->assertSee('Cara menggunakan tiket')
            ->assertSee('Tunjukkan e-tiket ini di loket tiket pada tanggal kunjungan yang Anda pilih.')
            ->assertSee('Salin kode pemesanan')
            ->assertSee('Unduhan menyimpan salinan PDF yang dapat dibuka dan dicetak.')
            ->assertSee('bk-payment-status--success">Dibayar</span>', false)
            ->assertSee('bk-payment-status--pending">Menunggu</span>', false)
            ->assertSee('bk-payment-status--error">Gagal</span>', false)
            ->assertSee('Midtrans Snap')
            ->assertDontSee('>Settlement</span>', false);

        $url = route('bookings.ticket.download', $booking->booking_code);
        $pdf = $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('Bali-Scenic-' . $booking->booking_code . '.pdf');

        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertStringContainsString('no-store', $pdf->headers->get('Cache-Control'));

        $this->actingAs(User::factory()->create(['role' => 'customer', 'is_active' => true]))
            ->get($url)->assertNotFound();

        $this->actingAs($customer);
        $booking->paymentAttempts()->where('status', 'paid')->update(['transaction_id' => null]);
        $this->get($url)->assertNotFound();
    }
}
