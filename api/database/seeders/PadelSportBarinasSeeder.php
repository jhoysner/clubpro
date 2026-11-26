<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\ClubService;
use App\Models\Court;
use App\Models\CourtSport;
use App\Models\Employee;
use App\Models\ExpenseCategory;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Sport;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class PadelSportBarinasSeeder extends Seeder
{
    public function run(): void
    {
        $club = Tenant::updateOrCreate(
            ['slug' => 'padelsportbarinas'],
            [
                'name' => 'Padel Sport Barinas',
                'subdomain' => 'padelsportbarinas',
                'custom_domain' => null,
                'theme' => 'club_arena_pro',
                'logo_path' => 'padelsportbarinas/brand/logo.png',
                'cover_path' => 'padelsportbarinas/brand/cover.jpg',
                'primary_color' => '#c8f500',
                'secondary_color' => '#0a1d4d',
                'whatsapp' => '584145009988',
                'phone' => '+58 414-5009988',
                'email' => 'hola@padelsportbarinas.com',
                'city' => 'Barinas',
                'address' => 'Av. Los Llanos, Sector Alto Barinas, Barinas',
                'maps_url' => 'https://maps.google.com/?q=Alto+Barinas+Venezuela',
                'schedule_text' => 'Lunes a Domingo · 7:00 am – 11:30 pm',
                'social_links' => [
                    'instagram' => 'https://instagram.com/padelsportbarinas',
                    'tiktok' => null,
                    'facebook' => null,
                ],
                'exchange_rate' => 78.5000,
                'exchange_rate_updated_at' => now(),
                'booking_mode' => Tenant::BOOKING_MODE_WHATSAPP_ONLY,
                'hold_minutes' => 20,
                'max_courts' => 10,
                'features' => [
                    'bookings' => true,
                    'services' => true,
                    'menu_bar' => true,
                    'pro_shop' => true,
                    'pos' => true,
                    'finance' => true,
                ],
                'landing_config' => [
                    'tagline' => 'Pádel Indoor de alto nivel, torneos FVP, academia y Resto Bar en Barinas.',
                    'description' => 'Pistas panorámicas techadas con césped azul WPT, iluminación profesional, Beach Tennis, Pro Shop oficial y transmisión de tus partidos favoritos. Consulta horarios libres en vivo y reserva por WhatsApp sin descargar apps.',
                    'highlights' => [
                        '4 pistas panorámicas de Pádel Indoor techadas',
                        'Torneos eliminatorios y copas avaladas FVP (5ta, 6ta, 7ma y Femenino)',
                        'Academia profesional de Pádel para todas las categorías',
                        'Pro Shop oficial, alquiler de palas y Resto Bar',
                    ],
                ],
                'status' => Tenant::STATUS_ACTIVE,
                'billing_notes' => 'Club demo #2 — Padel Sport Barinas (Plan Club Completo).',
            ]
        );

        $owner = User::updateOrCreate(
            ['email' => 'dueno@padelsportbarinas.com'],
            [
                'tenant_id' => $club->id,
                'name' => 'Manuel Roche',
                'password' => 'password',
                'role' => User::ROLE_OWNER,
                'is_active' => true,
            ]
        );

        // Deportes
        $padel = Sport::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'padel'],
            [
                'name' => 'Pádel Indoor',
                'icon' => 'award',
                'color' => '#c8f500',
                'image_path' => 'padelsportbarinas/sports/padel.jpg',
                'default_slot_minutes' => 60,
                'is_active' => true,
                'sort' => 1,
            ]
        );

        $beachTennis = Sport::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'beach-tennis'],
            [
                'name' => 'Beach Tennis',
                'icon' => 'sun',
                'color' => '#38bdf8',
                'image_path' => 'padelsportbarinas/sports/beach-tennis.jpg',
                'default_slot_minutes' => 60,
                'is_active' => true,
                'sort' => 2,
            ]
        );

        // 4 Pistas de Pádel Indoor + 1 Cancha Arena Beach Tennis
        $padelCourts = [
            ['pista-central-1', 'Pista Central 1 (Techada)', 'Pista panorámica principal con gradería y grabación de partidos.', 1],
            ['pista-2-techada', 'Pista 2 Panorámica (Techada)', 'Césped azul WPT con iluminación LED profesional.', 2],
            ['pista-3-techada', 'Pista 3 Panorámica (Techada)', 'Pista techada ideal para partidos y clases de academia.', 3],
            ['pista-4-techada', 'Pista 4 Panorámica (Techada)', 'Pista techada junto a la terraza Resto Bar.', 4],
        ];

        $firstCourt = null;
        foreach ($padelCourts as [$slug, $name, $desc, $sort]) {
            $court = Court::updateOrCreate(
                ['tenant_id' => $club->id, 'slug' => $slug],
                [
                    'name' => $name,
                    'surface_type' => 'cristal_cesped',
                    'description' => $desc,
                    'is_indoor' => true,
                    'has_lighting' => true,
                    'open_time' => '07:00:00',
                    'close_time' => '23:00:00',
                    'slot_minutes' => 60,
                    'is_active' => true,
                    'sort' => $sort,
                ]
            );
            $firstCourt ??= $court;

            CourtSport::updateOrCreate(
                ['court_id' => $court->id, 'sport_id' => $padel->id],
                [
                    'tenant_id' => $club->id,
                    'price_usd' => 20.00,
                    'night_start_time' => '18:00:00',
                    'night_price_usd' => 24.00,
                    'weekend_price_usd' => 22.00,
                    'is_active' => true,
                ]
            );
        }

        $beachCourt = Court::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'cancha-arena-beach'],
            [
                'name' => 'Cancha Arena Beach Tennis',
                'surface_type' => 'arena',
                'description' => 'Cancha de arena profesional con reflectores LED.',
                'is_indoor' => false,
                'has_lighting' => true,
                'open_time' => '07:00:00',
                'close_time' => '23:00:00',
                'slot_minutes' => 60,
                'is_active' => true,
                'sort' => 5,
            ]
        );

        CourtSport::updateOrCreate(
            ['court_id' => $beachCourt->id, 'sport_id' => $beachTennis->id],
            [
                'tenant_id' => $club->id,
                'price_usd' => 12.00,
                'night_start_time' => '18:00:00',
                'night_price_usd' => 15.00,
                'weekend_price_usd' => 14.00,
                'is_active' => true,
            ]
        );

        // Reserva demo de hoy
        $today = CarbonImmutable::today();
        if ($firstCourt) {
            Booking::updateOrCreate(
                ['tenant_id' => $club->id, 'code' => 'RES-000001'],
                [
                    'court_id' => $firstCourt->id,
                    'sport_id' => $padel->id,
                    'user_id' => $owner->id,
                    'date' => $today->format('Y-m-d'),
                    'starts_at' => $today->setTime(21, 0),
                    'ends_at' => $today->setTime(22, 0),
                    'duration_minutes' => 60,
                    'player_name' => 'César Mejías / Jesús Ruiz',
                    'player_phone' => '584145550011',
                    'players_count' => 4,
                    'status' => Booking::STATUS_CONFIRMED,
                    'source' => 'panel',
                    'court_price_usd' => 24.00,
                    'extras_usd' => 0.00,
                    'total_usd' => 24.00,
                    'paid_usd' => 24.00,
                    'payment_status' => 'paid',
                    'exchange_rate' => 78.5000,
                ]
            );
        }

        // Servicios del club
        $servicesData = [
            [
                'category' => 'tournament',
                'title' => 'Torneos Eliminatorios y Copas FVP',
                'subtitle' => 'Categorías 5ta, 6ta, 7ma y Femenino Intermedio',
                'description' => 'Torneos mensuales clasificatorios, copas con patrocinantes y ranking local oficial en Barinas.',
                'schedule_text' => 'Fines de semana · 6:00 pm – 11:00 pm',
                'price_label' => 'Inscripción desde $20',
                'image_path' => 'padelsportbarinas/sports/padel.jpg',
                'whatsapp_message' => 'Hola Padel Sport Barinas, quiero información sobre el próximo Torneo Eliminatorio.',
                'sort' => 1,
            ],
            [
                'category' => 'academy',
                'title' => 'Academia Oficial de Pádel',
                'subtitle' => 'Clases personalizadas, grupales y clínica infantil',
                'description' => 'Mejora tu técnica de bandeja, víbora y juego en pared con entrenadores certificados.',
                'schedule_text' => 'Lunes a Viernes · 4:00 pm – 7:00 pm',
                'price_label' => 'Desde $40 / mes',
                'image_path' => 'padelsportbarinas/sports/beach-tennis.jpg',
                'whatsapp_message' => 'Hola Padel Sport Barinas, quiero inscribirme en la Academia de Pádel.',
                'sort' => 2,
            ],
            [
                'category' => 'events',
                'title' => 'Resto Bar & Partidos en Vivo',
                'subtitle' => 'Gastronomía, bebidas frías y pantallas deportivas',
                'description' => 'Disfruta el tercer tiempo con hamburguesas, tequeños, cervezas y transmisión de torneos.',
                'schedule_text' => 'Todos los días · 4:00 pm – 11:30 pm',
                'price_label' => 'Entrada libre',
                'image_path' => 'padelsportbarinas/menu/mojito.jpg',
                'whatsapp_message' => 'Hola Padel Sport Barinas, quiero reservar mesa o consultar por eventos privados.',
                'sort' => 3,
            ],
        ];

        foreach ($servicesData as $svc) {
            ClubService::updateOrCreate(
                ['tenant_id' => $club->id, 'title' => $svc['title']],
                array_merge($svc, ['tenant_id' => $club->id, 'is_published' => true])
            );
        }

        // Carta y Pro Shop
        $catKitchen = MenuCategory::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'comidas-snacks'],
            ['name' => 'Comidas y Snacks', 'section' => 'kitchen', 'show_on_public' => true, 'sort' => 1]
        );
        $catBar = MenuCategory::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'bebidas-bar'],
            ['name' => 'Bebidas y Cocteles', 'section' => 'bar', 'show_on_public' => true, 'sort' => 2]
        );
        $catProShop = MenuCategory::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'pro-shop-padel'],
            ['name' => 'Pro Shop Pádel', 'section' => 'pro_shop', 'show_on_public' => true, 'sort' => 3]
        );
        $catRental = MenuCategory::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'alquiler-palas'],
            ['name' => 'Alquiler de Equipos', 'section' => 'rental', 'show_on_public' => true, 'sort' => 4]
        );

        $menuItemsData = [
            [$catKitchen->id, 'hamburguesa-smash', 'Hamburguesa Smash Sport', 'Doble carne smash, cheddar, tocineta y papas fritas.', 10.00, 4.20, false, false, 0, 'padelsportbarinas/menu/hamburguesa.jpg', 1],
            [$catKitchen->id, 'tequenos-queso', 'Tequeños de Queso (x6)', 'Crujientes tequeños con salsa tártara.', 6.50, 2.30, false, false, 0, 'padelsportbarinas/menu/tequenos.jpg', 2],
            [$catKitchen->id, 'alitas-bbq', 'Alitas BBQ (x8)', 'Bañadas en salsa BBQ ahumada.', 10.50, 4.50, false, false, 0, 'padelsportbarinas/menu/alitas.jpg', 3],
            [$catBar->id, 'cerveza-fria', 'Cerveza Tercio Bien Fría', 'Polar / Zulia bien fría.', 2.50, 1.10, false, true, 120, 'padelsportbarinas/menu/cerveza.jpg', 1],
            [$catBar->id, 'mojito-clasico', 'Mojito Clásico', 'Ron blanco, hierbabuena y limón.', 6.50, 2.10, false, false, 0, 'padelsportbarinas/menu/mojito.jpg', 2],
            [$catBar->id, 'gatorade-500', 'Bebida Isotónica 500ml', 'Hidratación deportiva bien fría.', 3.00, 1.40, false, true, 60, null, 3],
            [$catProShop->id, 'tubo-pelotas-padel', 'Tubo de Pelotas Pádel Pro (x3)', 'Pelotas presurizadas oficiales.', 8.00, 4.80, false, true, 30, 'padelsportbarinas/menu/equipo-deportivo.jpg', 1],
            [$catRental->id, 'alquiler-pala-padel', 'Alquiler de Pala de Pádel', 'Pala profesional de fibra/carbono por partido.', 3.00, 0.00, true, false, 0, 'padelsportbarinas/menu/equipo-deportivo.jpg', 1],
        ];

        foreach ($menuItemsData as [$catId, $slug, $name, $desc, $price, $cost, $isRental, $trackStock, $stock, $img, $sort]) {
            MenuItem::updateOrCreate(
                ['tenant_id' => $club->id, 'slug' => $slug],
                [
                    'menu_category_id' => $catId,
                    'name' => $name,
                    'description' => $desc,
                    'price_usd' => $price,
                    'cost_usd' => $cost,
                    'is_rental' => $isRental,
                    'track_stock' => $trackStock,
                    'stock' => $stock,
                    'min_stock' => $trackStock ? 5 : 0,
                    'image_path' => $img,
                    'show_on_public_menu' => true,
                    'is_available' => true,
                    'sort' => $sort,
                ]
            );
        }

        // Categorías base de gastos y personal
        ExpenseCategory::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'luz-iluminacion'],
            ['name' => 'Luz e Iluminación Pistas', 'color' => '#c8f500', 'is_active' => true, 'sort' => 1]
        );
        ExpenseCategory::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'mantenimiento-pistas'],
            ['name' => 'Mantenimiento Césped y Cristales', 'color' => '#0a1d4d', 'is_active' => true, 'sort' => 2]
        );
        Employee::updateOrCreate(
            ['tenant_id' => $club->id, 'name' => 'José Alayón'],
            [
                'document' => 'V-23.556.778',
                'phone' => '584145552233',
                'role_title' => 'Profesor de Pádel',
                'pay_frequency' => 'biweekly',
                'base_salary_usd' => 180.00,
                'is_active' => true,
            ]
        );
    }
}
