<?php

return [

  'titles' => ['Mr.', 'Mrs.', 'Ms.', 'Miss', 'Dr.', 'Prof.'],

  'journey_types' => [
    'general' => 'Custom Itinerary — Not sure yet',
    'multi_day' => 'Multi-Day Journey (5–14 days)',
    'day_tour' => 'Day Tour / Excursion (1 day)',
  ],

  'plan_journey_types' => [
    'multi_day' => 'Multi-Day Journey (5–14 days)',
    'day_tour' => 'Day Tour Excursion (1 day)',
  ],

  'travel_months' => [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December',
    'Flexible / Not decided',
  ],

  'duration_ranges' => [
    '3-5 Days' => '3–5 Days (Short break)',
    '6-8 Days' => '6–8 Days (Classic tour)',
    '9-11 Days' => '9–11 Days (In-depth)',
    '12+ Days' => '12+ Days (Extended journey)',
    'Flexible' => 'Flexible — advise me',
  ],

  'arrival_airports' => [
    'Colombo (BIA)' => 'Colombo Bandaranaike International (BIA)',
    'Mattala (MRIA)' => 'Mattala Rajapaksa International (MRIA)',
    'Not booked yet' => 'Flights not booked yet',
  ],

  'hotel_categories' => [
    '5-Star Luxury' => '5-Star Luxury Resorts',
    'Boutique Villas' => 'Boutique Villas & Small Luxury Hotels',
    '4-Star Premium' => '4-Star Premium Hotels',
    '3-Star Comfort' => '3-Star Comfort Hotels',
    'Mix of categories' => 'Mix — luxury + boutique',
  ],

  'room_types' => [
    'Double Room (1 bed)' => 'Double Room — 1 large bed',
    'Twin Room (2 beds)' => 'Twin Room — 2 separate beds',
    'Single Room' => 'Single Room — 1 traveller',
    'Triple Room' => 'Triple Room — 3 travellers',
    'Family Suite' => 'Family Suite / Connecting rooms',
    'Villa' => 'Private Villa',
  ],

  'budget_ranges' => [
    'under-1500' => 'Under $1,500 per person',
    '1500-2500' => '$1,500 – $2,500 per person',
    '2500-4000' => '$2,500 – $4,000 per person',
    '4000-plus' => '$4,000+ per person (Luxury)',
    'flexible' => 'Flexible — please advise',
    'not-sure' => 'Not sure yet',
  ],

  'travellers' => [
    'adults' => [
      'min' => 1,
      'max' => 99,
      'default' => 2,
      'label' => 'Adults',
      'hint' => 'Age 12+',
      'singular' => 'Adult',
      'plural' => 'Adults',
    ],
    'children' => [
      'min' => 0,
      'max' => 99,
      'default' => 0,
      'label' => 'Children',
      'hint' => 'Age 2–11',
      'singular' => 'Child',
      'plural' => 'Children',
    ],
    'infants' => [
      'min' => 0,
      'max' => 99,
      'default' => 0,
      'label' => 'Infants',
      'hint' => 'Under 2 years',
      'singular' => 'Infant',
      'plural' => 'Infants',
    ],
  ],

  'countries' => [
    'United Kingdom',
    'United States',
    'Australia',
    'Germany',
    'France',
    'Netherlands',
    'Switzerland',
    'Sweden',
    'Norway',
    'Denmark',
    'Belgium',
    'Italy',
    'Spain',
    'Ireland',
    'Austria',
    'Canada',
    'India',
    'United Arab Emirates',
    'Saudi Arabia',
    'Qatar',
    'Singapore',
    'Malaysia',
    'China',
    'Japan',
    'South Korea',
    'Thailand',
    'New Zealand',
    'Russia',
    'Poland',
    'Czech Republic',
    'South Africa',
    'Other',
  ],

  'interests' => [
    'Wildlife',
    'Luxury',
    'Beaches',
    'Culture',
    'Adventure',
    'Honeymoon',
    'Tea Country',
  ],

];
