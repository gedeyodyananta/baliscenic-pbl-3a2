<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourDay;
use App\Models\DayTour;
use App\Models\Blog;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function seedTourPackages(): void
    {
        $toursData = [
            [
                'slug' => 'echoes-of-ceylon',
                'title' => 'Echoes of Ceylon',
                'subtitle' => 'Sri Lanka Heritage & Cultural Discovery Tour',
                'duration_days' => 8,
                'duration_nights' => 7,
                'overview' => 'Sri Lanka is a living museum of ancient kingdoms, sacred temples, UNESCO World Heritage Sites, and timeless traditions. Echoes of Ceylon is a carefully curated cultural journey designed to showcase the island’s most iconic historical landmarks, spiritual sites, colonial heritage, and vibrant local culture. From ancient cities and sacred Buddhist temples to royal capitals and colonial fortresses, this tour offers a deep and meaningful exploration of Sri Lanka’s rich past and living traditions.',
                'highlights' => [
                    'Colombo colonial & cultural landmarks',
                    'Anuradhapura sacred ancient city',
                    'Polonnaruwa medieval kingdom ruins',
                    'Sigiriya Rock Fortress (UNESCO World Heritage Site)',
                    'Dambulla Cave Temple',
                    'Traditional village cultural experiences',
                    'Sacred Buddhist pilgrimage sites',
                    'Royal heritage of Kandy'
                ],
                'inclusions' => [
                    '7 nights accommodation in handpicked hotels',
                    'Private air-conditioned vehicle with chauffeur-guide',
                    'Daily breakfast',
                    'Entrance fees to selected UNESCO sites',
                    'Airport transfers',
                    'Cultural guide assistance at key heritage sites'
                ],
                'image_path' => 'images/homepage/sigiriya/Sigiriya 03.jpg',
                'rating' => 4.9,
                'reviews_count' => 120,
                'price' => 1490,
                'category' => 'Culture',
                'travel_style' => 'Heritage',
                'days' => [
                    [
                        'day_number' => 1,
                        'title' => 'Arrival | Airport to Colombo',
                        'description' => 'Arrive at Bandaranaike International Airport and meet your representative from Bali SCENIC. Transfer to Colombo, Sri Lanka’s capital city. Enjoy an evening city orientation or relax after your journey.',
                        'overnight_location' => 'Colombo',
                        'travel_time' => 'Approx. 1 hour'
                    ],
                    [
                        'day_number' => 2,
                        'title' => 'Colombo City Heritage Tour',
                        'description' => 'Explore the cultural and colonial history of Colombo, including: Gangaramaya Temple, Independence Square, Old Parliament & Galle Face Green, and the Dutch Hospital Precinct. Experience the blend of modern life and colonial heritage.',
                        'overnight_location' => 'Colombo',
                        'travel_time' => 'Full Day'
                    ],
                    [
                        'day_number' => 3,
                        'title' => 'Colombo to Anuradhapura (Ancient Kingdom)',
                        'description' => 'Travel north to Anuradhapura, one of the oldest continuously inhabited cities in the world and a UNESCO World Heritage Site. Visit sacred stupas, monasteries, and ancient reservoirs.',
                        'overnight_location' => 'Anuradhapura',
                        'travel_time' => 'Approx. 4–5 hours'
                    ],
                    [
                        'day_number' => 4,
                        'title' => 'Anuradhapura Sacred City Exploration',
                        'description' => 'Discover the spiritual heart of Sri Lanka: Sri Maha Bodhi (Sacred Bo Tree), Ruwanwelisaya Stupa, Abhayagiriya Monastery, and Jetavanaramaya Dagoba. Experience centuries of Buddhist heritage and ancient engineering.',
                        'overnight_location' => 'Anuradhapura',
                        'travel_time' => 'Full Day'
                    ],
                    [
                        'day_number' => 5,
                        'title' => 'Anuradhapura to Polonnaruwa',
                        'description' => 'Travel to Polonnaruwa, the medieval capital of Sri Lanka. Explore well-preserved ruins, statues, and royal complexes. Highlights include the Royal Palace complex, Gal Vihara rock carvings, and the Parakrama Samudra reservoir.',
                        'overnight_location' => 'Polonnaruwa',
                        'travel_time' => 'Approx. 2.5–3 hours'
                    ],
                    [
                        'day_number' => 6,
                        'title' => 'Polonnaruwa to Sigiriya (Cultural Triangle)',
                        'description' => 'Travel to Sigiriya, the heart of Sri Lanka’s Cultural Triangle. Enjoy a Sigiriya village experience, visit local artisan workshops, and optional sunset views of Sigiriya Rock Fortress.',
                        'overnight_location' => 'Sigiriya',
                        'travel_time' => 'Approx. 1.5 hours'
                    ],
                    [
                        'day_number' => 7,
                        'title' => 'Sigiriya Rock Fortress & Dambulla Cave Temple',
                        'description' => 'Climb the iconic Sigiriya Rock Fortress, a UNESCO World Heritage Site featuring ancient frescoes and royal gardens. Later, visit the Dambulla Cave Temple, home to stunning Buddha statues and murals dating back over 2,000 years.',
                        'overnight_location' => 'Sigiriya',
                        'travel_time' => 'Full Day'
                    ],
                    [
                        'day_number' => 8,
                        'title' => 'Sigiriya to Kandy & Departure',
                        'description' => 'Travel to Kandy, Sri Lanka’s last royal capital. Visit the Temple of the Sacred Tooth Relic before continuing to Colombo or the airport for departure.',
                        'overnight_location' => 'Departure / Airport',
                        'travel_time' => 'Approx. 3–4 hours'
                    ],
                ]
            ],
            [
                'slug' => 'cascades-of-ceylon',
                'title' => 'Cascades of Ceylon',
                'subtitle' => 'Waterfalls & Highlands Tour of Sri Lanka',
                'duration_days' => 9,
                'duration_nights' => 8,
                'overview' => 'Sri Lanka is home to some of the most beautiful waterfalls in South Asia, cascading through emerald tea plantations, misty mountains, and lush rainforests. Cascades of Ceylon is a carefully designed journey that takes you through the island’s most breathtaking waterfall regions, combined with scenic train rides, hill country villages, and serene nature experiences. This itinerary is ideal for nature lovers, photographers, hikers, and travellers seeking a refreshing escape into Sri Lanka’s highlands.',
                'highlights' => [
                    'Ramboda, Devon & St. Clair’s Falls viewpoints',
                    'Lover’s Leap Waterfall experience',
                    'Ravana Falls (Ella region)',
                    'Baker’s Falls (Horton Plains)',
                    'Horton Plains National Park trek',
                    'Ella mountain landscapes & hikes',
                    'Kitulgala rainforest & river adventures',
                    'Tea plantation scenery throughout the highlands'
                ],
                'inclusions' => [
                    '8 nights accommodation in handpicked hotels',
                    'Private air-conditioned vehicle with chauffeur-guide',
                    'Daily breakfast',
                    'Horton Plains National Park entrance fee',
                    'Selected guided hikes and nature walks',
                    'Airport transfers',
                    'Bottled water during travel'
                ],
                'image_path' => 'images/homepage/nuwaraeliya/Hill Country - Rolling Tea Estates 02.jpg',
                'rating' => 4.9,
                'reviews_count' => 95,
                'price' => 1650,
                'category' => 'Nature',
                'travel_style' => 'Adventure',
                'days' => [
                    [
                        'day_number' => 1,
                        'title' => 'Arrival | Airport to Kandy',
                        'description' => 'Arrive at Bandaranaike International Airport and meet your representative from Bali SCENIC. Transfer to Kandy, the gateway to Sri Lanka’s central highlands. Enjoy a relaxed evening by the lake.',
                        'overnight_location' => 'Kandy',
                        'travel_time' => 'Approx. 3 hours'
                    ],
                    [
                        'day_number' => 2,
                        'title' => 'Kandy Waterfalls & Cultural Highlights',
                        'description' => 'Visit nearby waterfalls including Ramboda Falls (via scenic route option) or smaller cascading streams around the Kandy region. Continue with a visit to the Temple of the Sacred Tooth Relic and Udawattekele Forest Reserve.',
                        'overnight_location' => 'Kandy',
                        'travel_time' => 'Full Day'
                    ],
                    [
                        'day_number' => 3,
                        'title' => 'Kandy to Nuwara Eliya (Waterfall Route)',
                        'description' => 'Travel through the scenic hill country towards Nuwara Eliya, stopping at Ramboda Falls viewpoint, tea plantations, and a tea factory visit. Arrive in the charming colonial town of Nuwara Eliya.',
                        'overnight_location' => 'Nuwara Eliya',
                        'travel_time' => 'Approx. 3–4 hours'
                    ],
                    [
                        'day_number' => 4,
                        'title' => 'Nuwara Eliya Waterfalls Exploration',
                        'description' => 'Explore some of Sri Lanka’s most famous waterfalls: Lover’s Leap Waterfall, St. Clair’s Falls viewpoint, and Devon Falls viewpoint. Enjoy a relaxed evening in cool mountain weather.',
                        'overnight_location' => 'Nuwara Eliya',
                        'travel_time' => 'Full Day'
                    ],
                    [
                        'day_number' => 5,
                        'title' => 'Horton Plains & World’s End Experience',
                        'description' => 'Early morning visit to Horton Plains National Park, a UNESCO-listed cloud forest. Hike to World’s End cliff viewpoint and Baker’s Falls. Return to Nuwara Eliya for rest.',
                        'overnight_location' => 'Nuwara Eliya',
                        'travel_time' => 'Approx. 4 hours hiking'
                    ],
                    [
                        'day_number' => 6,
                        'title' => 'Nuwara Eliya to Ella (Scenic Waterfall Route)',
                        'description' => 'Travel to Ella, one of Sri Lanka’s most scenic mountain towns. En route, visit Ravana Falls, tea plantations, and mountain valleys. Arrive in Ella and enjoy sunset views.',
                        'overnight_location' => 'Ella',
                        'travel_time' => 'Approx. 2–3 hours'
                    ],
                    [
                        'day_number' => 7,
                        'title' => 'Ella Waterfalls & Scenic Hiking',
                        'description' => 'Explore Ella’s iconic natural attractions: Nine Arches Bridge, Little Adam’s Peak hike, Ravana Falls swimming area, and hidden forest trails. Enjoy a relaxed evening in Ella town.',
                        'overnight_location' => 'Ella',
                        'travel_time' => 'Full Day'
                    ],
                    [
                        'day_number' => 8,
                        'title' => 'Ella to Kitulgala (Rainforest & Adventure Region)',
                        'description' => 'Travel down towards Kitulgala, Sri Lanka’s adventure capital and rainforest region. Enjoy optional activities: white-water rafting on the Kelani River, jungle walks, birdwatching, and exploring hidden waterfalls.',
                        'overnight_location' => 'Kitulgala',
                        'travel_time' => 'Approx. 3–4 hours'
                    ],
                    [
                        'day_number' => 9,
                        'title' => 'Kitulgala to Colombo / Airport Departure',
                        'description' => 'Enjoy a final morning in the rainforest before transferring to Colombo or Bandaranaike International Airport for departure.',
                        'overnight_location' => 'Departure / Airport',
                        'travel_time' => 'Approx. 2.5–3.5 hours'
                    ],
                ]
            ],
            [
                'slug' => 'wild-romance-in-ceylon',
                'title' => 'Wild Romance in Ceylon',
                'subtitle' => 'Luxury Wildlife Honeymoon Escape',
                'duration_days' => 12,
                'duration_nights' => 11,
                'overview' => 'Sri Lanka offers a rare combination of untamed wilderness and intimate luxury, making it one of the world’s most unique honeymoon destinations. Wild Romance in Ceylon is a premium wildlife journey designed for couples who want to experience thrilling safaris by day and luxury comfort by night. From leopard safaris in Yala to elephant gatherings in Minneriya and misty mountain escapes in tea country, this itinerary blends adventure, romance, and high-end eco-luxury accommodation for an unforgettable experience.',
                'highlights' => [
                    'Private leopard safaris in Wilpattu & Yala',
                    'Elephant encounters in Minneriya National Park',
                    'Luxury eco-lodges & tented safari camps',
                    'Romantic bush dining experiences',
                    'Scenic train journey through tea country',
                    'Boutique heritage stays in Kandy',
                    'Private guided cultural experiences',
                    'Spa & wellness treatments in nature'
                ],
                'inclusions' => [
                    '11 nights luxury accommodation',
                    'Private chauffeur-driven air-conditioned vehicle',
                    'All safari jeep experiences with naturalist guides',
                    'Daily breakfast and selected gourmet dining experiences',
                    'Airport transfers',
                    'All national park entrance fees',
                    'Scenic train tickets (first/second class reserved seating)'
                ],
                'image_path' => 'images/homepage/galle/sea sunset (3).jpeg',
                'rating' => 4.9,
                'reviews_count' => 130,
                'price' => 2490,
                'category' => 'Honeymoon',
                'travel_style' => 'Luxury',
                'days' => [
                    [
                        'day_number' => 1,
                        'title' => 'Arrival in Sri Lanka | Airport to Negombo',
                        'description' => 'Arrive at Bandaranaike International Airport and meet your representative from Bali SCENIC. Transfer to a luxury coastal hotel in Negombo. Enjoy a relaxing evening by the ocean.',
                        'overnight_location' => 'Negombo (Luxury Beach Resort)',
                        'travel_time' => 'Approx. 20 mins'
                    ],
                    [
                        'day_number' => 2,
                        'title' => 'Negombo Lagoon & Leisure',
                        'description' => 'Enjoy a private lagoon boat safari exploring mangroves, birdlife, and traditional fishing villages. Spend the afternoon at leisure with spa treatments or beach relaxation.',
                        'overnight_location' => 'Negombo',
                        'travel_time' => 'Half Day'
                    ],
                    [
                        'day_number' => 3,
                        'title' => 'Negombo to Wilpattu National Park',
                        'description' => 'Travel north to Wilpattu National Park, Sri Lanka’s most untouched wilderness reserve. Check into a luxury eco-lodge surrounded by jungle serenity.',
                        'overnight_location' => 'Wilpattu (Luxury Safari Lodge)',
                        'travel_time' => 'Approx. 4 hours'
                    ],
                    [
                        'day_number' => 4,
                        'title' => 'Wilpattu Big Game Safari',
                        'description' => 'Enjoy a full-day private jeep safari in Wilpattu National Park, home to leopards, sloth bears, elephants, crocodiles, and rare bird species. Enjoy picnic-style bush dining inside the wilderness.',
                        'overnight_location' => 'Wilpattu',
                        'travel_time' => 'Full Day Safari'
                    ],
                    [
                        'day_number' => 5,
                        'title' => 'Wilpattu to Sigiriya',
                        'description' => 'Depart Wilpattu and travel to the Cultural Triangle. Arrive in Sigiriya and check into a luxury jungle resort. Enjoy a romantic candlelit dinner in nature.',
                        'overnight_location' => 'Sigiriya (Luxury Eco Resort)',
                        'travel_time' => 'Approx. 4.5 hours'
                    ],
                    [
                        'day_number' => 6,
                        'title' => 'Sigiriya Rock Fortress & Elephant Safari',
                        'description' => 'Visit the iconic Sigiriya Rock Fortress early morning. In the afternoon, enjoy a Minneriya or Kaudulla National Park safari to witness large elephant herds in their natural habitat.',
                        'overnight_location' => 'Sigiriya',
                        'travel_time' => 'Full Day'
                    ],
                    [
                        'day_number' => 7,
                        'title' => 'Sigiriya to Kandy',
                        'description' => 'Travel to Kandy through scenic countryside. En route, visit spice gardens and rural villages. Arrive at a boutique hill-country hotel overlooking lush valleys.',
                        'overnight_location' => 'Kandy (Boutique Luxury Stay)',
                        'travel_time' => 'Approx. 3 hours'
                    ],
                    [
                        'day_number' => 8,
                        'title' => 'Kandy Cultural & Nature Experience',
                        'description' => 'Explore Kandy with a relaxed romantic touch: Temple of the Sacred Tooth Relic, Royal Botanical Gardens, Peradeniya, and a private nature walk in Udawattekele Forest. Enjoy a romantic lakeside evening.',
                        'overnight_location' => 'Kandy',
                        'travel_time' => 'Full Day'
                    ],
                    [
                        'day_number' => 9,
                        'title' => 'Scenic Train to Hatton (Tea Country Romance)',
                        'description' => 'Enjoy one of the world’s most scenic train journeys through emerald tea plantations and misty mountains. Arrive in Hatton and check into a luxury tea estate bungalow.',
                        'overnight_location' => 'Hatton (Luxury Tea Estate Bungalow)',
                        'travel_time' => 'Approx. 3.5 hours train ride'
                    ],
                    [
                        'day_number' => 10,
                        'title' => 'Tea Estate Experience & Relaxation',
                        'description' => 'Spend the day in complete relaxation. Enjoy guided tea factory tours, plantation walks, and private spa treatments surrounded by nature.',
                        'overnight_location' => 'Hatton',
                        'travel_time' => 'Full Day'
                    ],
                    [
                        'day_number' => 11,
                        'title' => 'Hatton to Yala National Park',
                        'description' => 'Travel south towards Yala National Park, home to the highest density of leopards in the world. Check into a luxury tented safari camp and enjoy a romantic bush dinner.',
                        'overnight_location' => 'Yala (Luxury Safari Camp)',
                        'travel_time' => 'Approx. 5–6 hours'
                    ],
                    [
                        'day_number' => 12,
                        'title' => 'Yala Safari & Departure / Beach Extension',
                        'description' => 'Early morning private safari in Yala National Park for a chance to spot leopards, elephants, sloth bears, and crocodiles. After the safari, transfer to Colombo Airport or extend your journey to a luxury beach resort in the south.',
                        'overnight_location' => 'Departure / Airport',
                        'travel_time' => 'Approx. 5 hours'
                    ],
                ]
            ],
            [
                'slug' => 'wild-trails-of-ceylon',
                'title' => 'Wild Trails of Ceylon',
                'subtitle' => 'Sri Lanka Wildlife & Nature Safari Tour',
                'duration_days' => 10,
                'duration_nights' => 9,
                'overview' => 'Sri Lanka is one of Asia’s most rewarding wildlife destinations, offering an extraordinary variety of national parks, rainforests, bird habitats, and coastal ecosystems within a compact island. From elephants roaming free in national parks to elusive leopards in the jungle and vibrant birdlife in wetlands, this journey is designed for nature lovers and wildlife enthusiasts. Wild Trails of Ceylon by Bali SCENIC is a carefully curated 10-day safari-style itinerary that blends national parks, nature walks, eco-lodges, and scenic landscapes for an immersive wildlife experience.',
                'highlights' => [
                    'Wilpattu National Park safari (leopards & sloth bears)',
                    'Minneriya elephant gathering experience',
                    'Yala National Park leopard safari',
                    'Muthurajawela Wetlands boat safari',
                    'Knuckles Mountain Range eco trek',
                    'Birdwatching across multiple ecosystems',
                    'Eco-lodge and jungle accommodation stays'
                ],
                'inclusions' => [
                    '9 nights accommodation in eco-lodges and nature resorts',
                    'Private air-conditioned vehicle with chauffeur-guide',
                    'Daily breakfast (and selected meals where applicable)',
                    'All safari jeep excursions',
                    'Entry permits to national parks',
                    'Airport transfers'
                ],
                'image_path' => 'images/homepage/yala/shutterstock_1522275089 - Leopard.jpg',
                'rating' => 4.9,
                'reviews_count' => 130,
                'price' => 1980,
                'category' => 'Wildlife',
                'travel_style' => 'Adventure',
                'days' => [
                    [
                        'day_number' => 1,
                        'title' => 'Arrival | Airport to Negombo',
                        'description' => 'Arrive at Bandaranaike International Airport and meet your representative from Bali SCENIC. Transfer to Negombo, a coastal town known for its lagoons and birdlife. Relax after your journey.',
                        'overnight_location' => 'Negombo',
                        'travel_time' => 'Approx. 20 mins'
                    ],
                    [
                        'day_number' => 2,
                        'title' => 'Negombo Birdlife & Muthurajawela Wetlands',
                        'description' => 'Begin your wildlife experience with a boat safari through the Muthurajawela Wetlands, home to crocodiles, monitor lizards, monkeys, and hundreds of bird species. Enjoy an afternoon at leisure by the coast.',
                        'overnight_location' => 'Negombo',
                        'travel_time' => 'Half Day'
                    ],
                    [
                        'day_number' => 3,
                        'title' => 'Negombo to Wilpattu National Park',
                        'description' => 'Travel north towards Wilpattu National Park, Sri Lanka’s largest and one of its oldest protected reserves. Settle into a jungle lodge and enjoy an evening surrounded by nature sounds.',
                        'overnight_location' => 'Wilpattu',
                        'travel_time' => 'Approx. 4 hours'
                    ],
                    [
                        'day_number' => 4,
                        'title' => 'Wilpattu Safari Experience',
                        'description' => 'Enjoy a full-day safari in Wilpattu National Park, famous for its leopard population, sloth bears, elephants, deer, and diverse bird species. Explore villus (natural lakes) and dense forest habitats.',
                        'overnight_location' => 'Wilpattu',
                        'travel_time' => 'Full Day Safari'
                    ],
                    [
                        'day_number' => 5,
                        'title' => 'Wilpattu to Sigiriya',
                        'description' => 'Depart Wilpattu and travel to the Cultural Triangle region. En route, experience rural landscapes and village life. Arrive in Sigiriya and relax at your eco-lodge.',
                        'overnight_location' => 'Sigiriya',
                        'travel_time' => 'Approx. 4.5 hours'
                    ],
                    [
                        'day_number' => 6,
                        'title' => 'Minneriya National Park Safari',
                        'description' => 'Early morning or afternoon safari in Minneriya National Park, famous for “The Gathering” – one of the largest wild elephant congregations in Asia (seasonal). Expect close encounters with elephants and birdlife.',
                        'overnight_location' => 'Sigiriya',
                        'travel_time' => 'Half Day'
                    ],
                    [
                        'day_number' => 7,
                        'title' => 'Sigiriya to Kandy via Eco Experience',
                        'description' => 'Visit the Sigiriya Rock Fortress or Pidurangala Rock for panoramic views before traveling to Kandy. En route, enjoy spice gardens and forested countryside.',
                        'overnight_location' => 'Kandy',
                        'travel_time' => 'Approx. 3 hours'
                    ],
                    [
                        'day_number' => 8,
                        'title' => 'Knuckles Range Nature Exploration',
                        'description' => 'Embark on a guided nature trek in the Knuckles Mountain Range, a UNESCO-listed biodiversity hotspot. Discover endemic plants, waterfalls, and rare bird species in a pristine mountain environment. Return to Kandy in the evening.',
                        'overnight_location' => 'Kandy',
                        'travel_time' => 'Full Day Hike'
                    ],
                    [
                        'day_number' => 9,
                        'title' => 'Kandy to Yala National Park',
                        'description' => 'Travel south through scenic landscapes towards Yala National Park. Arrive at your jungle lodge and enjoy a relaxing evening surrounded by wilderness.',
                        'overnight_location' => 'Yala',
                        'travel_time' => 'Approx. 5–6 hours'
                    ],
                    [
                        'day_number' => 10,
                        'title' => 'Yala Safari & Departure / Beach Extension',
                        'description' => 'Early morning jeep safari in Yala National Park, one of the best places in the world to spot leopards, elephants, crocodiles, and exotic birds. After the safari, continue to Colombo or extend your journey to the southern beaches.',
                        'overnight_location' => 'Departure / Airport',
                        'travel_time' => 'Approx. 5 hours'
                    ],
                ]
            ],
            [
                'slug' => 'whispers-of-paradise',
                'title' => 'Whispers of Paradise',
                'subtitle' => 'Sri Lanka Romantic Escape — Honeymoon Itinerary',
                'duration_days' => 11,
                'duration_nights' => 10,
                'overview' => 'Whispers of Paradise is a meticulously designed romantic journey through Sri Lanka, blending tranquil beaches, cultural treasures, scenic tea country retreats, and colonial charm. Perfect for honeymooners and couples seeking an intimate and relaxing getaway.',
                'highlights' => [
                    'Polonnaruwa Ancient City exploration',
                    'Elephant Safari in wildlife park',
                    'Sigiriya Rock Fortress climb',
                    'Kandy Temple of the Tooth & Cultural Dance',
                    'Scenic Train ride to Hatton tea country',
                    'Leisurely walks in misty tea estates',
                    'Bentota Beach coastal relaxation',
                    'Galle Fort walk & Bawa\'s Lunuganga Estate'
                ],
                'inclusions' => [
                    '10 nights accommodation in handpicked boutique hotels',
                    'Private air-conditioned vehicle with chauffeur-guide',
                    'Daily breakfast',
                    'Scenic Train Tickets (Reserved seating)',
                    'Galle Fort guided walking tour',
                    'Airport transfers'
                ],
                'image_path' => 'images/homepage/sea sunset (1).jpeg',
                'rating' => 4.9,
                'reviews_count' => 110,
                'price' => 2100,
                'category' => 'Honeymoon',
                'travel_style' => 'Romance',
                'days' => [
                    [
                        'day_number' => 1,
                        'title' => 'Arrival in Sri Lanka | Airport to Negombo',
                        'description' => 'Arrive at Bandaranaike International Airport where you will be warmly greeted by your representative from Bali SCENIC. Transfer to the coastal town of Negombo. Spend the rest of the day at leisure, relaxing after your journey.',
                        'overnight_location' => 'Negombo',
                        'travel_time' => 'Approx. 20 mins'
                    ],
                    [
                        'day_number' => 2,
                        'title' => 'Negombo to Sigiriya',
                        'description' => 'After breakfast, travel towards Sri Lanka’s Cultural Triangle. Enjoy scenic countryside views along the way. On arrival in Sigiriya, unwind and enjoy a relaxing Ayurvedic wellness experience.',
                        'overnight_location' => 'Sigiriya',
                        'travel_time' => 'Approx. 4.5 hours'
                    ],
                    [
                        'day_number' => 3,
                        'title' => 'Polonnaruwa Ancient City & Safari Experience',
                        'description' => 'Explore the UNESCO-listed ruins of Polonnaruwa, a remarkable ancient kingdom filled with temples, statues, and archaeological treasures. In the afternoon, enjoy a wildlife safari to spot elephants and other native wildlife.',
                        'overnight_location' => 'Sigiriya',
                        'travel_time' => 'Full Day'
                    ],
                    [
                        'day_number' => 4,
                        'title' => 'Sigiriya to Kandy',
                        'description' => 'Visit the iconic Sigiriya Rock Fortress in the morning before continuing your journey to Kandy, the cultural capital of Sri Lanka. In the evening, enjoy a traditional Kandyan cultural dance performance.',
                        'overnight_location' => 'Kandy',
                        'travel_time' => 'Approx. 3 hours'
                    ],
                    [
                        'day_number' => 5,
                        'title' => 'Kandy City Exploration',
                        'description' => 'Discover the highlights of Kandy including: Temple of the Sacred Tooth Relic, Royal Botanical Gardens, Peradeniya, Udawattekele Forest Reserve walk, and scenic viewpoints over Kandy Lake. Spend the evening at leisure.',
                        'overnight_location' => 'Kandy',
                        'travel_time' => 'Full Day'
                    ],
                    [
                        'day_number' => 6,
                        'title' => 'Scenic Train Journey to Hatton',
                        'description' => 'Experience one of the world’s most beautiful train journeys through lush tea plantations and misty mountains as you travel to Hatton.',
                        'overnight_location' => 'Hatton',
                        'travel_time' => 'Approx. 3.5 hours train ride'
                    ],
                    [
                        'day_number' => 7,
                        'title' => 'Leisure Day in Tea Country',
                        'description' => 'Enjoy a relaxed day in Sri Lanka’s hill country. Explore tea estates, enjoy nature walks, or simply unwind in a peaceful mountain setting.',
                        'overnight_location' => 'Hatton',
                        'travel_time' => 'Full Day'
                    ],
                    [
                        'day_number' => 8,
                        'title' => 'Hatton to Bentota',
                        'description' => 'Depart the hill country and travel to Sri Lanka’s southern coastline. Arrive in Bentota and enjoy the rest of the day at leisure by the beach.',
                        'overnight_location' => 'Bentota',
                        'travel_time' => 'Approx. 4.5 hours'
                    ],
                    [
                        'day_number' => 9,
                        'title' => 'Galle Fort & Lunuganga Excursion',
                        'description' => 'Visit the historic city of Galle and explore the Dutch Fort with its colonial charm and ocean views. Continue to the iconic Lunuganga Estate, the country home of Geoffrey Bawa. Return to Bentota.',
                        'overnight_location' => 'Bentota',
                        'travel_time' => 'Approx. 1.5 hours each way'
                    ],
                    [
                        'day_number' => 10,
                        'title' => 'Beach Leisure Day in Bentota',
                        'description' => 'A full day at leisure to enjoy the beach, optional water sports, spa treatments, or simply relax and enjoy the coastal surroundings.',
                        'overnight_location' => 'Bentota',
                        'travel_time' => 'Full Day'
                    ],
                    [
                        'day_number' => 11,
                        'title' => 'Departure',
                        'description' => 'After breakfast, transfer to Bandaranaike International Airport for your departure flight. Your romantic journey through Sri Lanka concludes with unforgettable memories.',
                        'overnight_location' => 'Departure / Airport',
                        'travel_time' => 'Approx. 1.5 hours'
                    ],
                ]
            ],
            [
                'slug' => 'emerald-trails-of-sri-lanka',
                'title' => 'Emerald Trails of Sri Lanka',
                'subtitle' => 'Heritage, Wildlife & Southern Coast Discovery',
                'duration_days' => 8,
                'duration_nights' => 7,
                'overview' => 'Experience the captivating beauty of Sri Lanka on a journey that combines ancient heritage, breathtaking landscapes, abundant wildlife, and vibrant culture. From bustling cities and sacred temples to mist-covered tea plantations and pristine southern beaches, this carefully curated tour offers the perfect introduction to the island’s many wonders. Your adventure begins in Colombo, Sri Lanka’s dynamic commercial capital, before venturing into the Cultural Triangle to discover ancient kingdoms and UNESCO World Heritage Sites. Continue to the charming hill capital of Kandy and the picturesque tea country of Nuwara Eliya. Explore the untamed wilderness of Yala National Park before concluding your journey amidst the colonial charm of the historic Galle Fort. A memorable seven-night exploration showcasing the very best of Sri Lanka awaits.',
                'highlights' => [
                    'UNESCO World Heritage Sites',
                    'Ancient kingdoms & sacred temples',
                    'Colombo city tour & colonial landmarks',
                    'Sigiriya Rock Fortress visit',
                    'Ancient city of Polonnaruwa exploration',
                    'Elephant safari experience',
                    'Scenic hill country train journey',
                    'Tea plantation & tea factory visit',
                    'Yala National Park jeep safari',
                    'Southern coast & Galle Fort exploration',
                    'Colonial heritage discovery',
                    'Private guided travel experience'
                ],
                'inclusions' => [
                    'Accommodation: 7 nights in carefully selected hotels and resorts',
                    'Transportation: Private air-conditioned vehicle for all airport transfers, sightseeing, and intercity travel',
                    'Meals: Flexible meal plans tailored to your preferences (daily breakfast included)',
                    'Colombo city tour & Sigiriya Rock Fortress visit',
                    'Ancient city of Polonnaruwa exploration & elephant safari',
                    'Temple of the Sacred Tooth Relic & Kandyan cultural dance show',
                    'Scenic hill country train journey & tea plantation visit',
                    'Nuwara Eliya sightseeing tour',
                    'Yala National Park jeep safari',
                    'Guided Galle Fort walking tour',
                    'English-speaking chauffeur-guide throughout'
                ],
                'image_path' => 'images/homepage/Hill Country - Rolling Tea Estates 04.jpg',
                'rating' => 4.9,
                'reviews_count' => 105,
                'price' => 1350,
                'category' => 'Adventure',
                'travel_style' => 'Explorer',
                'days' => [
                    [
                        'day_number' => 1,
                        'title' => 'Arrival in Colombo',
                        'description' => 'Upon arrival, meet your guide and transfer to Colombo. Explore the city’s blend of colonial architecture, modern developments, bustling markets, and seaside attractions during an introductory city tour.',
                        'overnight_location' => 'Colombo',
                        'travel_time' => 'Approx. 1 hour'
                    ],
                    [
                        'day_number' => 2,
                        'title' => 'Colombo to Sigiriya via Dambulla',
                        'description' => 'Travel to the Cultural Triangle and visit the famous Dambulla Cave Temple, home to magnificent Buddhist murals and statues. Continue to Sigiriya, one of Sri Lanka’s most iconic destinations.',
                        'overnight_location' => 'Sigiriya / Dambulla',
                        'travel_time' => 'Approx. 4.5 hours'
                    ],
                    [
                        'day_number' => 3,
                        'title' => 'Ancient Polonnaruwa & Wildlife Experience',
                        'description' => 'Explore the ancient royal city of Polonnaruwa, renowned for its well-preserved ruins, palaces, and temples. Later, enjoy an exciting safari experience in search of wild elephants and other native wildlife.',
                        'overnight_location' => 'Sigiriya / Dambulla',
                        'travel_time' => 'Approx. 3 hours'
                    ],
                    [
                        'day_number' => 4,
                        'title' => 'Sigiriya to Kandy',
                        'description' => 'Journey to the cultural capital of Kandy. En route, discover local crafts and spice gardens before visiting the sacred Temple of the Tooth Relic. In the evening, enjoy a traditional Kandyan cultural performance.',
                        'overnight_location' => 'Kandy',
                        'travel_time' => 'Approx. 3 hours'
                    ],
                    [
                        'day_number' => 5,
                        'title' => 'Kandy to Nuwara Eliya',
                        'description' => 'Travel through the scenic central highlands by train and road, surrounded by rolling tea plantations and mountain landscapes. Visit a tea factory to learn about Sri Lanka’s world-famous tea industry before exploring the charming colonial town of Nuwara Eliya.',
                        'overnight_location' => 'Nuwara Eliya',
                        'travel_time' => 'Approx. 3 hours'
                    ],
                    [
                        'day_number' => 6,
                        'title' => 'Nuwara Eliya to Yala National Park',
                        'description' => 'Descend from the cool hill country to the wilderness of Yala National Park. Enjoy an exhilarating jeep safari in search of leopards, elephants, sloth bears, crocodiles, and a wide variety of birdlife.',
                        'overnight_location' => 'Yala',
                        'travel_time' => 'Approx. 4.5 hours'
                    ],
                    [
                        'day_number' => 7,
                        'title' => 'Yala to Galle',
                        'description' => 'Travel along Sri Lanka’s southern coastline to the historic city of Galle. Explore the UNESCO-listed Dutch Fort, charming cobblestone streets, colonial architecture, and stunning ocean views.',
                        'overnight_location' => 'Galle',
                        'travel_time' => 'Approx. 4 hours'
                    ],
                    [
                        'day_number' => 8,
                        'title' => 'Galle to Airport',
                        'description' => 'After breakfast, transfer to the airport for your departure flight, bringing your unforgettable Sri Lankan adventure to a close.',
                        'overnight_location' => 'Departure / Airport',
                        'travel_time' => 'Approx. 2.5 hours'
                    ],
                ]
            ]
        ];

        foreach ($toursData as $tourInfo) {
            $days = $tourInfo['days'];
            unset($tourInfo['days']);

            $tour = Tour::updateOrCreate(
                ['slug' => $tourInfo['slug']],
                $tourInfo
            );

            $tour->days()->delete();

            foreach ($days as $day) {
                $day['tour_id'] = $tour->id;
                TourDay::create($day);
            }
        }
    }

    public function run(): void
    {
        $this->seedTourPackages();

        // 2. SEED DAY TOURS
        $dayToursData = [
            [
                'slug' => 'sigiriya-day-tour',
                'title' => 'Sigiriya Day Tour',
                'price' => 95.00,
                'duration' => '1 Day',
                'description' => 'Embark on an unforgettable journey to the cultural heart of Sri Lanka. Climb the iconic Sigiriya Rock Fortress, admire ancient frescoes, stroll through the royal gardens, and experience traditional village life.',
                'highlights' => ['Sigiriya Rock Fortress climb', 'Sigiriya ancient gardens', 'Frescoes of the Maidens', 'Traditional village lunch experience'],
                'image_path' => 'images/homepage/sigiriya/Sigiriya Frescoes 02.jpg',
                'category' => 'Culture',
                'destination' => 'Sigiriya',
                'duration_hours' => '8 Hours',
                'availability' => 'Daily',
            ],
            [
                'slug' => 'kandy-city-tour',
                'title' => 'Kandy City Tour',
                'price' => 85.00,
                'duration' => '1 Day',
                'description' => 'Explore Sri Lanka\'s last royal capital. Visit the highly revered Temple of the Tooth Relic, take a walk through the beautiful Peradeniya Botanical Gardens, and enjoy panoramic views over Kandy Lake.',
                'highlights' => ['Temple of the Tooth Relic', 'Royal Botanical Gardens, Peradeniya', 'Kandy Lake viewpoint', 'Gem museum & woodcarving workshops'],
                'image_path' => 'images/homepage/kandy/Temple of the tooth Kandy Sri Lanka.jpg',
                'category' => 'Culture',
                'destination' => 'Kandy',
                'duration_hours' => '10 Hours',
                'availability' => 'Daily',
            ],
            [
                'slug' => 'galle-day-tour',
                'title' => 'Galle Day Tour',
                'price' => 85.00,
                'duration' => '1 Day',
                'description' => 'Walk through history in the coastal city of Galle. Explore the UNESCO World Heritage Galle Dutch Fort, stroll along narrow cobblestone streets lined with colonial buildings, and visit the iconic white lighthouse.',
                'highlights' => ['Galle Dutch Fort walking tour', 'Iconic Galle Lighthouse', 'Historical Dutch Reformed Church', 'Sea turtle conservation project'],
                'image_path' => 'images/homepage/galle/Galle Fort.jpg',
                'category' => 'Beach',
                'destination' => 'Galle',
                'duration_hours' => '9 Hours',
                'availability' => 'Daily',
            ],
            [
                'slug' => 'yala-safari-tour',
                'title' => 'Yala Safari Tour',
                'price' => 130.00,
                'duration' => '1 Day',
                'description' => 'Experience the ultimate wildlife safari in Sri Lanka\'s most famous national park. Join a private 4x4 jeep safari in search of leopards, elephants, sloth bears, spotted deer, and exotic birds.',
                'highlights' => ['Private 4x4 jeep safari', 'High density leopard sighting chances', 'Spotting wild elephants & crocodiles', 'Professional naturalist guide'],
                'image_path' => 'images/homepage/yala/shutterstock_1522275089 - Leopard.jpg',
                'category' => 'Wildlife',
                'destination' => 'Yala',
                'duration_hours' => 'Full Day',
                'availability' => 'Daily',
            ],
            [
                'slug' => 'ella-day-tour',
                'title' => 'Ella Day Tour',
                'price' => 90.00,
                'duration' => '1 Day',
                'description' => 'Discover the breathtaking beauty of Ella in the central highlands. Hike to the top of Little Adam\'s Peak for panoramic views, walk along the architectural marvel of the Nine Arches Bridge, and cool off at Ravana Falls.',
                'highlights' => ['Little Adam\'s Peak easy hike', 'Walk on Nine Arches Bridge', 'Demodara Loop view', 'Ravana Falls photo stop'],
                'image_path' => 'images/homepage/ella/Ella, Sri Lanka.jpg',
                'category' => 'Nature',
                'destination' => 'Ella',
                'duration_hours' => '10 Hours',
                'availability' => 'Daily',
            ],
            [
                'slug' => 'whale-watching-tour',
                'title' => 'Whale Watching',
                'price' => 75.00,
                'duration' => '1 Day',
                'description' => 'Sail into the deep blue waters off the southern coast of Sri Lanka for a once-in-a-lifetime opportunity to witness the largest mammals on Earth—the blue whales.',
                'highlights' => ['Blue whale & sperm whale spotting', 'Playful dolphin pods', 'Experienced crew & safety gear', 'Early morning ocean cruise'],
                'image_path' => 'images/homepage/whale/shutterstock_565369243- whale.jpg',
                'category' => 'Wildlife',
                'destination' => 'Galle',
                'duration_hours' => '6 Hours',
                'availability' => 'Daily',
            ],
            [
                'slug' => 'bentota-river-safari',
                'title' => 'Bentota River Safari',
                'price' => 70.00,
                'duration' => '1 Day',
                'description' => 'Take a scenic boat ride through the lush mangrove forests of the Madu Ganga River. Visit a local cinnamon plantation island, experience a natural fish spa, and enjoy leisure time on Bentota beach.',
                'highlights' => ['Madu Ganga River boat cruise', 'Mangrove cave boat exploration', 'Cinnamon processing demonstration', 'Fish massage therapy'],
                'image_path' => 'images/homepage/bentota river safari/Bentota River Safari, Srilanka.jpg',
                'category' => 'Nature',
                'destination' => 'Bentota',
                'duration_hours' => '7 Hours',
                'availability' => 'Daily',
            ],
            [
                'slug' => 'colombo-city-tour',
                'title' => 'Colombo City Tour',
                'price' => 50.00,
                'duration' => '1 Day',
                'description' => 'Discover the vibrant history and modern development of Sri Lanka\'s commercial capital. Explore key landmarks, colonial buildings, and serene temples.',
                'highlights' => ['Gangaramaya Temple visit', 'Independence Square and Memorial Hall', 'Old Parliament and Galle Face Green walk', 'Dutch Hospital Shopping Precinct'],
                'image_path' => 'images/homepage/colombo city tour/Independence Square, Colombo, Sri Lanka.jpg',
                'category' => 'Culture',
                'destination' => 'Colombo',
                'duration_hours' => '5 Hours',
                'availability' => 'Daily',
            ],
            [
                'slug' => 'tea-factory-tour',
                'title' => 'Tea Factory Tour',
                'price' => 80.00,
                'duration' => '1 Day',
                'description' => 'Immerse yourself in Sri Lanka\'s tea heritage. Walk through manicured green tea fields, see local tea pluckers at work, and tour a historic factory to learn how fresh leaves are processed into Ceylon Tea.',
                'highlights' => ['Tea plantation walking tour', 'Tea plucking experience', 'Factory machinery walk-through', 'Fresh Ceylon tea tasting session'],
                'image_path' => 'images/homepage/Tea Plucking 02.jpg',
                'category' => 'Nature',
                'destination' => 'Nuwara Eliya',
                'duration_hours' => '8 Hours',
                'availability' => 'Daily',
            ],
            [
                'slug' => 'udawalawe-safari',
                'title' => 'Udawalawe Safari',
                'price' => 120.00,
                'duration' => '1 Day',
                'description' => 'A nature-filled day tour to Udawalawe National Park. Go on a private jeep safari to see hundreds of wild elephants and visit the Elephant Transit Home to watch baby elephants being fed.',
                'highlights' => ['Private jeep safari in Udawalawe', 'Elephant Transit Home feeding session', 'Spotting deer, water buffaloes, and eagles', 'Experienced driver/guide'],
                'image_path' => 'images/homepage/udawalawa safari/Udawalawe National Park in Sri Lanka.jpg',
                'category' => 'Wildlife',
                'destination' => 'Yala',
                'duration_hours' => 'Full Day',
                'availability' => 'Daily',
            ],
        ];

        foreach ($dayToursData as $dayTourInfo) {
            DayTour::create($dayTourInfo);
        }

        // Default travel information/articles for the public Informations page
        $informationPosts = [
            [
                'slug' => 'panduan-liburan-ke-bali',
                'title' => 'Panduan Liburan ke Bali untuk Wisatawan Pertama Kali',
                'excerpt' => 'Temukan waktu terbaik berkunjung, destinasi wajib, dan tips perjalanan agar liburan Bali lebih nyaman.',
                'content' => "Bali menawarkan pantai, budaya, alam pegunungan, dan kuliner khas yang dapat disesuaikan dengan setiap jenis perjalanan.\n\nRencanakan perjalanan berdasarkan wilayah, waktu tempuh, dan aktivitas utama. Kunjungi pantai selatan untuk matahari terbenam, Ubud untuk budaya dan alam, serta kawasan utara untuk suasana yang lebih tenang.",
                'category' => 'Panduan Perjalanan',
            ],
            [
                'slug' => 'tips-wisata-destinasi-alam',
                'title' => 'Tips Aman Menjelajahi Destinasi Alam Bali',
                'excerpt' => 'Persiapkan cuaca, perlengkapan, dan waktu kunjung sebelum menjelajah destinasi alam.',
                'content' => "Gunakan sepatu yang nyaman, bawalah air minum, dan ikuti arahan pemandu atau petugas setempat.\n\nPeriksa perkiraan cuaca, hindari kunjungan saat cuaca ekstrem, dan jangan meninggalkan sampah di kawasan konservasi.",
                'category' => 'Tips Wisata',
            ],
            [
                'slug' => 'event-festival-bali',
                'title' => 'Event dan Festival Bali yang Perlu Dicatat',
                'excerpt' => 'Rangkaian tradisi, seni, budaya, dan festival musim liburan yang dapat melengkapi perjalanan Anda.',
                'content' => "Bali memiliki beragam perayaan budaya dan festival seni sepanjang tahun.\n\nJadwal dapat berubah sesuai kalender setempat. Pastikan akomodasi dan transportasi dipesan lebih awal apabila perjalanan bertepatan dengan masa perayaan.",
                'category' => 'Event & Festival',
            ],
        ];

        foreach ($informationPosts as $post) {
            Blog::updateOrCreate(
                ['slug' => $post['slug']],
                $post + [
                    'status' => 'published',
                    'published_at' => now(),
                    'cover_image' => null,
                    'user_id' => null,
                ]
            );
        }

        // Seed admin user & default settings
        $this->call(AdminUserSeeder::class);
        $this->call(DestinationSeeder::class);
    }
}
