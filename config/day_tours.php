<?php

return [

    'intro' => [
        'title' => 'Explore Sri Lanka One Day at a Time',
        'subtitle' => 'Perfect private day excursions for travellers already in Sri Lanka. Book online, travel with confidence, and discover the island with Bali SCENIC\'s expert driver guides.',
        'hero_image' => 'images/homepage/galle/sea sunset (3).jpeg',
    ],

    'featured_slugs' => ['sigiriya-day-tour', 'yala-safari-tour', 'whale-watching-tour'],

    'categories' => ['Wildlife', 'Culture', 'Nature', 'Beach'],

    'why_book' => [
        ['icon' => 'fa-car-side', 'title' => 'Private Transfers', 'text' => 'Modern air-conditioned vehicles with hotel pickup and drop-off included.'],
        ['icon' => 'fa-user-tie', 'title' => 'Local Driver Guide', 'text' => 'Licensed, English-speaking guides who know every hidden gem.'],
        ['icon' => 'fa-star', 'title' => 'Trusted Service', 'text' => 'Outstanding ratings from travellers worldwide — curated by Anton Nimesh.'],
        ['icon' => 'fa-calendar-check', 'title' => 'Easy Online Booking', 'text' => 'Reserve your spot in minutes — ideal for hotel-only visitors in Sri Lanka.'],
    ],

    'faqs' => [
        [
            'question' => 'Can I book today or tomorrow?',
            'answer' => 'Yes. For same-day or next-day departures, submit your booking online and contact Bali SCENIC via WhatsApp for instant confirmation.',
        ],
        [
            'question' => 'Is hotel pickup included?',
            'answer' => 'Yes — complimentary pickup and drop-off from hotels within the tour\'s departure region (e.g. Colombo, Kandy, Galle).',
        ],
        [
            'question' => 'Are these tours private or shared?',
            'answer' => 'All Bali SCENIC day tours are 100% private. Your group enjoys an exclusive vehicle and driver guide.',
        ],
        [
            'question' => 'What payment methods do you accept?',
            'answer' => 'We accept major credit/debit cards, bank transfer, or cash in USD, EUR, or LKR on the day of travel.',
        ],
        [
            'question' => 'What is your cancellation policy?',
            'answer' => 'Free cancellation up to 24 hours before your scheduled departure for a full refund.',
        ],
    ],

    'defaults' => [
        'inclusions' => [
            'Private air-conditioned transport',
            'Licensed English-speaking driver guide',
            'Hotel pickup & drop-off',
            'Fuel, parking & road tolls',
            'Bottled water during the tour',
        ],
        'exclusions' => [
            'Entrance ticket fees to sites & parks',
            'Lunch, snacks & beverages',
            'Tips & gratuities for driver',
            'Personal expenses & shopping',
        ],
        'reviews' => [
            ['author' => 'Johnathan K.', 'flag' => '🇦🇺 Australia', 'text' => 'Our day tour was exceptionally well managed. The driver guide was punctual, spoke fluent English, and gave us fantastic insights. An absolutely unforgettable experience!'],
            ['author' => 'Clara M.', 'flag' => '🇩🇪 Germany', 'text' => 'Perfect for travellers already in Colombo. Direct booking was simple and the private car was super comfortable. Highly recommend Bali SCENIC!'],
            ['author' => 'Priya S.', 'flag' => '🇮🇳 India', 'text' => 'Exceeded every expectation. The guide was incredibly knowledgeable and the scenery was breathtaking. Will definitely book again on our next Sri Lanka trip!'],
        ],
    ],

    'items' => [

        'sigiriya-day-tour' => [
            'tagline' => 'Climb the legendary Lion Rock and walk through 1,500 years of royal history.',
            'badge' => 'Bestseller',
            'gallery' => [
                'images/homepage/sigiriya/Aerial View of Sigiriya (Lions Rock) in Sri Lanka.jpg',
                'images/homepage/sigiriya/Sigiriya Frescoes 02.jpg',
                'images/homepage/sigiriya/Sigiriya Sri Lanka , The Ancient Rock Fortress.jpg',
                'images/homepage/sigiriya/shutterstock_404549587.jpg',
                'images/homepage/sigiriya/Sigiriya 03.jpg',
            ],
            'video' => 'images/homepage/sigiriya/191283-889685028_medium.mp4',
            'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3950.5!2d80.760!3d7.957!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3af2f5f5f5f5f5f5%3A0x0!2sSigiriya!5e0!3m2!1sen!2slk',
            'schedule' => [
                ['time' => '06:30 AM — Hotel Pickup', 'desc' => 'Early departure from your hotel in Dambulla, Sigiriya, or Habarana area.'],
                ['time' => '08:00 AM — Sigiriya Rock Climb', 'desc' => 'Guided ascent of the UNESCO-listed rock fortress — frescoes, mirror wall, and summit views.'],
                ['time' => '11:30 AM — Royal Gardens', 'desc' => 'Stroll through ancient water gardens and boulder gardens at the fortress base.'],
                ['time' => '01:00 PM — Lunch Break', 'desc' => 'Authentic Sri Lankan meal at a curated local restaurant.'],
                ['time' => '02:30 PM — Village Experience', 'desc' => 'Optional bullock cart ride and traditional cooking demonstration in a rural village.'],
                ['time' => '05:00 PM — Return Transfer', 'desc' => 'Comfortable drive back to your hotel.'],
            ],
            'related_slugs' => ['kandy-city-tour', 'colombo-city-tour', 'ella-day-tour'],
        ],

        'kandy-city-tour' => [
            'tagline' => 'Sacred temples, royal gardens, and the cultural heart of the hill country.',
            'gallery' => [
                'images/homepage/kandy/Temple of the tooth Kandy Sri Lanka.jpg',
                'images/homepage/kandy/KANDY PERADENIYA BOTANICAL GARDENS.jpg',
                'images/homepage/kandy/Kandy.jpg',
                'images/homepage/kandy/නුවර වැව රවුම _  Kandy Lake.jpg',
            ],
            'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3950.5!2d80.635!3d7.294!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae366d8973d151b%3A0x4b4e4b4e4b4e4b4e!2sKandy!5e0!3m2!1sen!2slk',
            'schedule' => [
                ['time' => '07:30 AM — Hotel Pickup', 'desc' => 'Collection from your Kandy or nearby hotel.'],
                ['time' => '08:30 AM — Temple of the Tooth', 'desc' => 'Visit Sri Lanka\'s most sacred Buddhist shrine and its museum.'],
                ['time' => '10:30 AM — Royal Botanical Gardens', 'desc' => 'Explore 147 acres of exotic flora at Peradeniya — orchids, palms, and avenue of royal palms.'],
                ['time' => '01:00 PM — Lunch & Kandy Lake', 'desc' => 'Lunch followed by a scenic walk around Kandy Lake with city viewpoints.'],
                ['time' => '03:00 PM — Cultural Highlights', 'desc' => 'Gem museum, woodcarving workshop, or optional Kandyan dance show.'],
                ['time' => '05:30 PM — Return Transfer', 'desc' => 'Drop-off at your hotel.'],
            ],
            'related_slugs' => ['sigiriya-day-tour', 'tea-factory-tour', 'colombo-city-tour'],
        ],

        'galle-day-tour' => [
            'tagline' => 'Colonial fort walls, ocean sunsets, and southern coast charm.',
            'gallery' => [
                'images/homepage/galle/Galle Fort.jpg',
                'images/homepage/galle/shutterstock_352001816.jpg',
                'images/homepage/galle/sea sunset (3).jpeg',
                'images/homepage/galle/port vila sea turtle sanctuary.jpg',
                'images/homepage/galle/download.jpg',
            ],
            'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3950.5!2d80.217!3d6.053!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae6b437401d8f49%3A0x0!2sGalle%20Fort!5e0!3m2!1sen!2slk',
            'schedule' => [
                ['time' => '07:00 AM — Hotel Pickup', 'desc' => 'Pickup from Galle, Unawatuna, or nearby southern coast hotels.'],
                ['time' => '08:30 AM — Galle Dutch Fort', 'desc' => 'Walking tour of the UNESCO World Heritage fort — lighthouse, ramparts, and colonial streets.'],
                ['time' => '11:00 AM — Dutch Reformed Church', 'desc' => 'Visit historic churches and artisan boutiques within the fort walls.'],
                ['time' => '01:00 PM — Lunch in the Fort', 'desc' => 'Seafood or international cuisine at a fort restaurant with ocean views.'],
                ['time' => '02:30 PM — Sea Turtle Project', 'desc' => 'Visit a conservation hatchery to learn about Sri Lanka\'s sea turtle protection efforts.'],
                ['time' => '05:00 PM — Sunset & Return', 'desc' => 'Optional Galle Face sunset stop before hotel drop-off.'],
            ],
            'related_slugs' => ['whale-watching-tour', 'bentota-river-safari', 'colombo-city-tour'],
        ],

        'yala-safari-tour' => [
            'tagline' => 'Track leopards and elephants in Sri Lanka\'s premier wildlife park.',
            'badge' => 'Wildlife Favourite',
            'gallery' => [
                'images/homepage/yala/shutterstock_1522275089 - Leopard.jpg',
                'images/homepage/yala/Yala National Park - Elephents.jpg',
                'images/homepage/yala/shutterstock_30691945.jpg',
                'images/homepage/yala/shutterstock_351667181.jpg',
                'images/homepage/yala/yala national park - yala  srilanka offcial.jpg',
            ],
            'video' => 'images/homepage/yala/Sri Lankan Elephants 🐘 .mp4',
            'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3950.5!2d81.42!3d6.37!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae6f5f5f5f5f5f5%3A0x0!2sYala%20National%20Park!5e0!3m2!1sen!2slk',
            'schedule' => [
                ['time' => '05:00 AM — Early Pickup', 'desc' => 'Pre-dawn departure for the best wildlife sightings — from Tissamaharama or nearby.'],
                ['time' => '06:00 AM — Morning Safari', 'desc' => 'Private 4x4 jeep safari in Block 1 — leopards, elephants, crocodiles, and exotic birds.'],
                ['time' => '09:30 AM — Breakfast Break', 'desc' => 'Packed breakfast or refreshment stop at park exit.'],
                ['time' => '10:30 AM — Second Safari Block', 'desc' => 'Extended game drive covering diverse habitats and waterholes.'],
                ['time' => '01:00 PM — Lunch', 'desc' => 'Local lunch near the park entrance.'],
                ['time' => '03:00 PM — Return Transfer', 'desc' => 'Drive back to your hotel — rest and relive the sightings.'],
            ],
            'inclusions' => [
                'Private 4x4 safari jeep with driver',
                'Licensed English-speaking driver guide',
                'Hotel pickup & drop-off',
                'Park coordination & safari arrangements',
                'Bottled water during the tour',
            ],
            'exclusions' => [
                'Yala National Park entrance fees',
                'Safari jeep hire fees (payable at park)',
                'Lunch, snacks & beverages',
                'Tips & gratuities',
            ],
            'related_slugs' => ['udawalawe-safari', 'whale-watching-tour', 'ella-day-tour'],
        ],

        'ella-day-tour' => [
            'tagline' => 'Nine Arches Bridge, misty peaks, and highland waterfalls.',
            'gallery' => [
                'images/homepage/ella/Ravana Ella Waterfall.jpg',
                'images/homepage/ella/little adams peak.jpg',
                'images/homepage/ella/Ella, Sri Lanka.jpg',
                'images/homepage/ella/shutterstock_1474840397.jpg',
                'images/homepage/ella/shutterstock_546769138.jpg',
            ],
            'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3950.5!2d81.046!3d6.866!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae465bc465bc465%3A0x0!2sElla!5e0!3m2!1sen!2slk',
            'schedule' => [
                ['time' => '07:00 AM — Hotel Pickup', 'desc' => 'Collection from Ella or nearby highland hotels.'],
                ['time' => '08:00 AM — Little Adam\'s Peak', 'desc' => 'Scenic hike to the summit for panoramic views over the Ella Gap.'],
                ['time' => '10:00 AM — Nine Arches Bridge', 'desc' => 'Walk to the iconic colonial-era railway bridge — watch trains pass through the valley.'],
                ['time' => '12:00 PM — Lunch in Ella', 'desc' => 'Café lunch with mountain views in Ella town.'],
                ['time' => '01:30 PM — Ravana Falls', 'desc' => 'Photo stop at the dramatic 25-metre waterfall linked to the Ramayana legend.'],
                ['time' => '03:30 PM — Demodara Loop', 'desc' => 'Viewpoint of the engineering marvel spiral railway loop.'],
                ['time' => '05:00 PM — Return Transfer', 'desc' => 'Drop-off at your hotel.'],
            ],
            'related_slugs' => ['tea-factory-tour', 'kandy-city-tour', 'sigiriya-day-tour'],
        ],

        'whale-watching-tour' => [
            'tagline' => 'Sail with blue whales and dolphins off Sri Lanka\'s southern coast.',
            'badge' => 'Marine Adventure',
            'gallery' => [
                'images/homepage/mirissa/whale-breaching.png',
                'images/homepage/whale/shutterstock_565369243- whale.jpg',
                'images/homepage/whale/dolphins.jpg',
                'images/homepage/whale/Dolphin-02 (2).jpg',
                'images/homepage/mirissa/parrot-rock-beach.png',
                'images/homepage/mirissa/secret-beach-aerial.png',
            ],
            'video' => 'images/homepage/whale/Whale watching in Sri Lanka 1.mp4',
            'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3950.5!2d80.25!3d5.948!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae6b437401d8f49%3A0x0!2sMirissa!5e0!3m2!1sen!2slk',
            'schedule' => [
                ['time' => '05:30 AM — Hotel Pickup', 'desc' => 'Early transfer from Galle, Mirissa, or Weligama area hotels.'],
                ['time' => '06:30 AM — Board Vessel', 'desc' => 'Safety briefing and departure from Mirissa harbour.'],
                ['time' => '07:00 AM — Whale Watching', 'desc' => 'Deep-sea cruise to encounter blue whales, sperm whales, and dolphin pods.'],
                ['time' => '10:30 AM — Return to Harbour', 'desc' => 'Return to shore with light refreshments on board.'],
                ['time' => '11:30 AM — Optional Beach Time', 'desc' => 'Relax at Mirissa or Unawatuna beach before return transfer.'],
                ['time' => '01:00 PM — Hotel Drop-off', 'desc' => 'Return to your hotel.'],
            ],
            'inclusions' => [
                'Hotel pickup & drop-off',
                'Whale watching boat coordination',
                'Licensed English-speaking driver guide',
                'Life jackets & safety equipment on vessel',
                'Bottled water',
            ],
            'exclusions' => [
                'Whale watching boat ticket fees',
                'Breakfast & lunch',
                'Seasickness medication',
                'Tips for boat crew & driver',
            ],
            'related_slugs' => ['galle-day-tour', 'bentota-river-safari', 'yala-safari-tour'],
        ],

        'bentota-river-safari' => [
            'tagline' => 'Mangrove caves, cinnamon islands, and tranquil river life.',
            'gallery' => [
                'images/homepage/bentota river safari/Bentota River Safari, Srilanka.jpg',
                'images/homepage/bentota river safari/Bentota River Safari - Ayuboway Tours.jpg',
                'images/homepage/bentota river safari/River Safari Bentota _ Compare Prices 2021.jpg',
                'images/homepage/bentota river safari/Traveling with camera.jpg',
                'images/homepage/bentota/golden-shore-palms.png',
                'images/homepage/bentota/palm-swing-sunset.png',
            ],
            'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3950.5!2d80.0!3d6.42!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae6b437401d8f49%3A0x0!2sBentota!5e0!3m2!1sen!2slk',
            'schedule' => [
                ['time' => '08:00 AM — Hotel Pickup', 'desc' => 'Collection from Bentota, Beruwala, or Kalutara hotels.'],
                ['time' => '09:00 AM — Madu Ganga Boat Safari', 'desc' => 'Scenic cruise through mangrove forests and river islands.'],
                ['time' => '10:30 AM — Cinnamon Island', 'desc' => 'Visit a cinnamon plantation and watch traditional peeling demonstrations.'],
                ['time' => '12:00 PM — Fish Spa & Temple Island', 'desc' => 'Optional natural fish spa and brief temple island visit.'],
                ['time' => '01:00 PM — Lunch', 'desc' => 'Riverside or beach lunch in Bentota.'],
                ['time' => '03:00 PM — Beach Leisure', 'desc' => 'Relax on Bentota\'s golden beach before return transfer.'],
                ['time' => '05:00 PM — Hotel Drop-off', 'desc' => 'Return to your hotel.'],
            ],
            'related_slugs' => ['galle-day-tour', 'whale-watching-tour', 'colombo-city-tour'],
        ],

        'colombo-city-tour' => [
            'tagline' => 'Colonial heritage, vibrant temples, and the pulse of the capital.',
            'gallery' => [
                'images/homepage/colombo city tour/Independence Square, Colombo, Sri Lanka.jpg',
                'images/homepage/colombo city tour/Gangaramaya Temple.jpg',
                'images/homepage/colombo city tour/GALLE FACE.jpg',
                'images/homepage/colombo city tour/Old Parliament Building - Colombo, SriLanka.jpg',
                'images/homepage/colombo city tour/Dutch Hospital Shopping Precinct, Galle, Sri Lanka.jpg',
                'images/homepage/colombo city tour/One day in Colombo (Guide) – Top Things To Do.jpg',
            ],
            'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3950.5!2d79.861!3d6.927!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae2593cf65a1e9d%3A0xe13da4b400e2d38c!2sColombo!5e0!3m2!1sen!2slk',
            'schedule' => [
                ['time' => '08:30 AM — Hotel Pickup', 'desc' => 'Collection from your Colombo or Negombo hotel.'],
                ['time' => '09:00 AM — Gangaramaya Temple', 'desc' => 'Explore one of Colombo\'s most important Buddhist temples and its museum.'],
                ['time' => '10:30 AM — Independence Square', 'desc' => 'Visit the memorial hall and surrounding colonial-era architecture.'],
                ['time' => '12:00 PM — Galle Face Green', 'desc' => 'Stroll along the oceanfront promenade with views of the old parliament.'],
                ['time' => '01:00 PM — Lunch', 'desc' => 'Curated lunch at Dutch Hospital precinct or a local favourite.'],
                ['time' => '02:30 PM — Pettah & Shopping', 'desc' => 'Optional market visit or shopping at Odel and local boutiques.'],
                ['time' => '04:30 PM — Return Transfer', 'desc' => 'Drop-off at your hotel.'],
            ],
            'related_slugs' => ['galle-day-tour', 'sigiriya-day-tour', 'kandy-city-tour'],
        ],

        'tea-factory-tour' => [
            'tagline' => 'Walk tea fields, tour a factory, and taste pure Ceylon tea.',
            'gallery' => [
                'images/homepage/nuwaraeliya/shutterstock_426154384- tea estate hill.jpg',
                'images/homepage/Tea Plucking 02.jpg',
                'images/homepage/nuwaraeliya/Hill Country - Rolling Tea Estates 02.jpg',
                'images/homepage/tea factory tour/Tea Plantations Nuwara Eliya_ The Heart of Ceylon Tea.jpg',
                'images/homepage/tea factory tour/Tea plantation 🌱.jpg',
            ],
            'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3950.5!2d80.789!3d6.949!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae465bc465bc465%3A0x0!2sNuwara%20Eliya!5e0!3m2!1sen!2slk',
            'schedule' => [
                ['time' => '07:30 AM — Hotel Pickup', 'desc' => 'Collection from Nuwara Eliya or nearby highland hotels.'],
                ['time' => '08:30 AM — Tea Plantation Walk', 'desc' => 'Stroll through manicured green estates with views over the highlands.'],
                ['time' => '09:30 AM — Tea Plucking', 'desc' => 'Try your hand at plucking the famous two leaves and a bud.'],
                ['time' => '10:30 AM — Factory Tour', 'desc' => 'See how fresh leaves are withered, rolled, fermented, and packed.'],
                ['time' => '12:00 PM — Tasting Session', 'desc' => 'Sample premium Ceylon teas — black, green, and specialty blends.'],
                ['time' => '01:00 PM — Lunch', 'desc' => 'Highland lunch with estate views.'],
                ['time' => '03:00 PM — Return Transfer', 'desc' => 'Drop-off at your hotel.'],
            ],
            'related_slugs' => ['ella-day-tour', 'kandy-city-tour', 'sigiriya-day-tour'],
        ],

        'udawalawe-safari' => [
            'tagline' => 'Hundreds of wild elephants and a heartwarming transit home visit.',
            'gallery' => [
                'images/homepage/udawalawa safari/Udawalawe National Park in Sri Lanka.jpg',
                'images/homepage/udawalawa safari/Udawalawa National Park Safari - elephant lovers.jpg',
                'images/homepage/udawalawa safari/Udawalawa National Park.jpg',
                'images/homepage/udawalawa safari/Sri Lanka Safari Tour – Udawalawa Wild Safari.jpg',
                'images/homepage/udawalawa safari/Udawalawe National Park Srilanka.jpg',
            ],
            'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3950.5!2d80.89!3d6.44!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae6f5f5f5f5f5f5%3A0x0!2sUdawalawe%20National%20Park!5e0!3m2!1sen!2slk',
            'schedule' => [
                ['time' => '06:00 AM — Hotel Pickup', 'desc' => 'Early departure from Udawalawe, Ella, or Tissamaharama area.'],
                ['time' => '07:00 AM — Morning Safari', 'desc' => 'Private jeep safari — elephants, deer, water buffalo, and eagles.'],
                ['time' => '10:00 AM — Elephant Transit Home', 'desc' => 'Watch orphaned calves being bottle-fed at the rehabilitation centre.'],
                ['time' => '11:30 AM — Second Safari Drive', 'desc' => 'Extended game drive covering reservoir and grassland habitats.'],
                ['time' => '01:00 PM — Lunch', 'desc' => 'Local lunch near the park.'],
                ['time' => '03:00 PM — Return Transfer', 'desc' => 'Drive back to your hotel.'],
            ],
            'inclusions' => [
                'Private 4x4 safari jeep with driver',
                'Licensed English-speaking driver guide',
                'Hotel pickup & drop-off',
                'Elephant Transit Home visit coordination',
                'Bottled water during the tour',
            ],
            'exclusions' => [
                'Udawalawe National Park entrance fees',
                'Safari jeep hire fees (payable at park)',
                'Elephant Transit Home donation (optional)',
                'Lunch & tips',
            ],
            'related_slugs' => ['yala-safari-tour', 'ella-day-tour', 'whale-watching-tour'],
        ],

    ],

];
