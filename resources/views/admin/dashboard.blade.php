@extends('layouts.app')

@section('title', 'Admin Dashboard | Avondora Travels')

@section('content')
    <section class="section-padding container">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--border-color); padding-bottom: 20px; margin-bottom: 40px;">
            <div>
                <span class="section-label">Management Portal</span>
                <h1 style="font-size: 32px; color: var(--primary);">Bookings & Enquiries Dashboard</h1>
            </div>
            <div>
                <a href="{{ url('/admin/logout') }}" class="btn btn-outline" style="font-size: 11px; padding: 8px 16px;">Sign Out <i class="fa-solid fa-right-from-bracket" style="margin-left: 5px;"></i></a>
            </div>
        </div>

        <!-- Dashboard Statistics Counters -->
        @php
            $total = $bookings->count();
            $pending = $bookings->where('status', 'pending')->count();
            $confirmed = $bookings->where('status', 'confirmed')->count();
            $cancelled = $bookings->where('status', 'cancelled')->count();
        @endphp
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 40px;">
            <div style="background-color: var(--white); padding: 20px; border-radius: 8px; box-shadow: var(--shadow); border-top: 4px solid var(--primary); text-align: center;">
                <span style="font-size: 12px; color: var(--gray-dark); text-transform: uppercase; font-weight: 500;">Total Bookings</span>
                <h3 style="font-size: 28px; color: var(--primary); margin-top: 5px;">{{ $total }}</h3>
            </div>
            <div style="background-color: var(--white); padding: 20px; border-radius: 8px; box-shadow: var(--shadow); border-top: 4px solid var(--accent); text-align: center;">
                <span style="font-size: 12px; color: var(--gray-dark); text-transform: uppercase; font-weight: 500;">Pending Requests</span>
                <h3 style="font-size: 28px; color: var(--accent); margin-top: 5px;">{{ $pending }}</h3>
            </div>
            <div style="background-color: var(--white); padding: 20px; border-radius: 8px; box-shadow: var(--shadow); border-top: 4px solid #198754; text-align: center;">
                <span style="font-size: 12px; color: var(--gray-dark); text-transform: uppercase; font-weight: 500;">Confirmed Bookings</span>
                <h3 style="font-size: 28px; color: #198754; margin-top: 5px;">{{ $confirmed }}</h3>
            </div>
            <div style="background-color: var(--white); padding: 20px; border-radius: 8px; box-shadow: var(--shadow); border-top: 4px solid #dc3545; text-align: center;">
                <span style="font-size: 12px; color: var(--gray-dark); text-transform: uppercase; font-weight: 500;">Cancelled Requests</span>
                <h3 style="font-size: 28px; color: #dc3545; margin-top: 5px;">{{ $cancelled }}</h3>
            </div>
        </div>

        <!-- Bookings Data List -->
        <div style="background-color: var(--white); border-radius: 8px; box-shadow: var(--shadow); border: 1px solid var(--border-color); overflow: hidden;">
            <div style="padding: 20px; background-color: var(--gray-light); border-bottom: 1px solid var(--border-color);">
                <h3 style="font-size: 18px; color: var(--primary);">Incoming Requests List</h3>
            </div>

            @if($bookings->isEmpty())
                <div style="padding: 40px; text-align: center; color: var(--gray-dark);">
                    <i class="fa-solid fa-folder-open" style="font-size: 40px; color: var(--accent); margin-bottom: 15px;"></i>
                    <p>No bookings or enquiries have been submitted yet.</p>
                </div>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 13px;">
                        <thead>
                            <tr style="background-color: #f7f5f0; border-bottom: 2px solid var(--border-color); color: var(--primary); font-weight: 600;">
                                <th style="padding: 15px 20px;">Client Info</th>
                                <th style="padding: 15px 20px;">Type</th>
                                <th style="padding: 15px 20px;">Selected Tour</th>
                                <th style="padding: 15px 20px;">Date & Guests</th>
                                <th style="padding: 15px 20px;">Special Requirements</th>
                                <th style="padding: 15px 20px;">Status</th>
                                <th style="padding: 15px 20px; text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bookings as $booking)
                                <tr style="border-bottom: 1px solid var(--border-color); transition: var(--transition);">
                                    <!-- Client info -->
                                    <td style="padding: 15px 20px; vertical-align: top;">
                                        <strong style="font-size: 14px; color: var(--primary); display: block; margin-bottom: 4px;">{{ $booking->customer_name }}</strong>
                                        <span style="display: block; color: var(--gray-dark); margin-bottom: 2px;"><i class="fa-solid fa-envelope" style="width: 16px;"></i> {{ $booking->customer_email }}</span>
                                        <span style="display: block; color: var(--gray-dark);"><i class="fa-solid fa-phone" style="width: 16px;"></i> {{ $booking->customer_phone }}</span>
                                    </td>
                                    <!-- Booking type -->
                                    <td style="padding: 15px 20px; vertical-align: top;">
                                        @if($booking->booking_type === 'day_tour')
                                            <span style="background-color: rgba(107, 45, 92, 0.1); color: var(--secondary); padding: 4px 8px; border-radius: 4px; font-weight: 600; font-size: 10px; text-transform: uppercase;">Day Tour</span>
                                        @else
                                            <span style="background-color: rgba(18, 60, 36, 0.1); color: var(--primary); padding: 4px 8px; border-radius: 4px; font-weight: 600; font-size: 10px; text-transform: uppercase;">Enquiry</span>
                                        @endif
                                    </td>
                                    <!-- Tour / Day Tour name -->
                                    <td style="padding: 15px 20px; vertical-align: top;">
                                        @if($booking->booking_type === 'day_tour' && $booking->dayTour)
                                            <a href="{{ url('/day-tours/' . $booking->dayTour->slug) }}" target="_blank" style="color: var(--secondary); font-weight: 600; text-decoration: underline;">{{ $booking->dayTour->title }}</a>
                                        @elseif($booking->booking_type === 'enquiry' && $booking->tour)
                                            <a href="{{ url('/tours/' . $booking->tour->slug) }}" target="_blank" style="color: var(--primary); font-weight: 600; text-decoration: underline;">{{ $booking->tour->title }}</a>
                                        @else
                                            <span style="color: var(--accent); font-weight: 600;">Custom Itinerary Request</span>
                                        @endif
                                    </td>
                                    <!-- Date & Guests -->
                                    <td style="padding: 15px 20px; vertical-align: top;">
                                        <span style="display: block; margin-bottom: 4px;"><i class="fa-solid fa-calendar-day" style="color: var(--accent); margin-right: 4px;"></i> {{ $booking->travel_date ? $booking->travel_date->format('d M Y') : 'Flexible Date' }}</span>
                                        <span><i class="fa-solid fa-users" style="color: var(--accent); margin-right: 4px;"></i> {{ $booking->guests_count }} {{ Str::plural('Guest', $booking->guests_count) }}</span>
                                    </td>
                                    <!-- Requirements -->
                                    <td style="padding: 15px 20px; vertical-align: top; max-width: 250px; color: var(--gray-dark); line-height: 1.5;">
                                        {{ $booking->special_requirements ?: 'None' }}
                                    </td>
                                    <!-- Status label -->
                                    <td style="padding: 15px 20px; vertical-align: top;">
                                        @if($booking->status === 'pending')
                                            <span style="background-color: #fff3cd; color: #664d03; padding: 4px 8px; border-radius: 4px; font-weight: 500; font-size: 11px;">Pending</span>
                                        @elseif($booking->status === 'confirmed')
                                            <span style="background-color: #d1e7dd; color: #0f5132; padding: 4px 8px; border-radius: 4px; font-weight: 500; font-size: 11px;">Confirmed</span>
                                        @else
                                            <span style="background-color: #f8d7da; color: #842029; padding: 4px 8px; border-radius: 4px; font-weight: 500; font-size: 11px;">Cancelled</span>
                                        @endif
                                    </td>
                                    <!-- Action forms -->
                                    <td style="padding: 15px 20px; vertical-align: top; text-align: center;">
                                        <div style="display: flex; gap: 6px; justify-content: center;">
                                            @if($booking->status !== 'confirmed')
                                                <form action="{{ url('/admin/bookings/' . $booking->id . '/status') }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="status" value="confirmed">
                                                    <button type="submit" title="Confirm booking" style="background-color: #198754; color: white; border: none; padding: 6px 10px; border-radius: 4px; cursor: pointer; transition: var(--transition);"><i class="fa-solid fa-check"></i></button>
                                                </form>
                                            @endif

                                            @if($booking->status !== 'pending')
                                                <form action="{{ url('/admin/bookings/' . $booking->id . '/status') }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="status" value="pending">
                                                    <button type="submit" title="Mark as pending" style="background-color: var(--accent); color: white; border: none; padding: 6px 10px; border-radius: 4px; cursor: pointer; transition: var(--transition);"><i class="fa-solid fa-clock-rotate-left"></i></button>
                                                </form>
                                            @endif

                                            @if($booking->status !== 'cancelled')
                                                <form action="{{ url('/admin/bookings/' . $booking->id . '/status') }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="status" value="cancelled">
                                                    <button type="submit" title="Cancel request" style="background-color: #dc3545; color: white; border: none; padding: 6px 10px; border-radius: 4px; cursor: pointer; transition: var(--transition);"><i class="fa-solid fa-xmark"></i></button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection
