<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Booking;
use App\Models\PaymentAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Destination $destination;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->customer = User::create([
            'name' => 'Flow Tester',
            'email' => 'flow@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->destination = Destination::active()->firstOrFail();
    }

    public function test_customer_pages_load(): void
    {
        $this->actingAs($this->customer);

        foreach (['/profile', '/profile/edit', '/profile/bookings', '/profile/change-password', '/notifications'] as $path) {
            $this->get($path)->assertOk("Failed to load {$path}");
        }

        $this->get('/profil')->assertRedirect('/profile')->assertStatus(301);
        $this->get('/profil/edit')->assertRedirect('/profile/edit')->assertStatus(301);
        $this->get('/profil/pemesanan')->assertRedirect('/profile/bookings')->assertStatus(301);
        $this->get('/profil/ganti-password')->assertRedirect('/profile/change-password')->assertStatus(301);
        $this->get('/notifikasi')->assertRedirect('/notifications')->assertStatus(301);
    }

    public function test_booking_form_loads_with_destination(): void
    {
        $this->actingAs($this->customer)
            ->get('/pesan?destination_id='.$this->destination->id)
            ->assertOk()
            ->assertSee($this->destination->name);
    }

    public function test_customer_can_create_booking(): void
    {
        $this->actingAs($this->customer);

        $response = $this->post('/pesan', [
            'destination_id' => $this->destination->id,
            'customer_name' => 'Flow Tester',
            'address' => 'Denpasar',
            'phone' => '081234567890',
            'email' => 'flow@example.com',
            'visit_date' => now()->addDays(3)->toDateString(),
            'ticket_quantity' => 2,
        ]);

        $booking = Booking::firstOrFail();

        $response->assertRedirect(route('bookings.show', $booking->booking_code));
        $this->assertSame($this->customer->id, $booking->user_id);
        $this->assertSame($this->destination->id, $booking->destination_id);
        $this->assertSame(2, $booking->ticket_quantity);
        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->status);

        $this->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee($booking->booking_code);
    }


    public function test_customer_can_review_a_completed_booking(): void
    {
        $booking = $this->makeBooking();
        $booking->update(['status' => Booking::STATUS_COMPLETED]);

        $this->actingAs($this->customer)
            ->get(route('reviews.create', ['booking_code' => $booking->booking_code]))
            ->assertOk()
            ->assertSee($booking->booking_code);

        $this->post(route('reviews.store'), [
            'booking_id' => $booking->id,
            'rating' => 5,
            'comment' => 'A beautiful destination and an easy booking process.',
        ])
            ->assertRedirect(route('profile.bookings'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', [
            'booking_id' => $booking->id,
            'destination_id' => $this->destination->id,
            'rating' => 5,
            'status' => 'menunggu',
        ]);
    }

    public function test_customer_can_cancel_a_waiting_booking(): void
    {
        $booking = $this->makeBooking();

        $this->actingAs($this->customer)
            ->post(route('bookings.cancel', $booking->booking_code))
            ->assertRedirect(route('profile.bookings'));

        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
    }

    public function test_temporarily_closed_destination_is_visible_but_rejects_bookings(): void
    {
        $this->destination->update([
            'availability_status' => Destination::AVAILABILITY_TEMPORARILY_CLOSED,
        ]);

        $this->get('/destinations/' . $this->destination->slug)
            ->assertOk()
            ->assertSee(__('app.availability_temporarily_closed'));

        $this->actingAs($this->customer)
            ->get(route('bookings.create', ['destination_id' => $this->destination->id]))
            ->assertRedirect(route('destinations.show', $this->destination->slug));

        $this->actingAs($this->customer)
            ->post(route('bookings.store'), [
                'destination_id' => $this->destination->id,
                'customer_name' => $this->customer->name,
                'phone' => '081234567890',
                'email' => $this->customer->email,
                'visit_date' => now()->addDays(2)->toDateString(),
                'ticket_quantity' => 1,
            ])
            ->assertSessionHasErrors('destination_id');
    }

    private function makeBooking(): Booking
    {
        return Booking::create([
            'booking_code' => Booking::generateCode(),
            'user_id' => $this->customer->id,
            'destination_id' => $this->destination->id,
            'customer_name' => $this->customer->name,
            'address' => 'Denpasar',
            'phone' => '081234567890',
            'email' => $this->customer->email,
            'visit_date' => now()->addDays(2)->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => $this->destination->ticket_price,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'payment_deadline' => now()->addDay(),
        ]);
    }
}
