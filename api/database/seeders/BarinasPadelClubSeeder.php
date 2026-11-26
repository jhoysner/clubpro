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

class BarinasPadelClubSeeder extends Seeder
{
    public function run(): void
    {
        $club = Tenant::updateOrCreate(
            ['slug' => 'barinaspadelclub'],
            [
                'name' => 'Barinas Padel Club',
                'subdomain' => 'barinaspadelclub',
                'custom_domain' => null,
                'theme' => 'club_boutique',
                'logo_path' => 'barinaspadelclub/brand/logo.png',
                'cover_path' => 'barinaspadelclub/brand/cover.jpg',
                'primary_color' => '#d9ea1a',
                'secondary_color' => '#152cf6',
                'whatsapp' => '584245007788',
                'phone' => '+58 424-5007788',
                'email' => 'hola@barinaspadelclub.com',
                'city' => 'Barinas',
                'address' => 'Av. Universidad, Sector Los Pozones, Barinas',
                'maps_url' => 'https://maps.google.com/?q=Barinas+Venezuela',
                'schedule_text' => 'Lunes a Domingo · 7:00 am – 11:00 pm',
                'social_links' => [
                    'instagram' => 'https://instagram.com/barinaspadelclub',
                    'tiktok' => null,
                    'facebook' => null,
                ],
                'exchange_rate' => 78.5000,
                'exchange_rate_updated_at' => now(),
                'booking_mode' => Tenant::BOOKING_MODE_WHATSAPP_ONLY,
                'hold_minutes' => 20,
                'max_courts' => 8,
                'features' => [
                    'bookings' => true,
                    'services' => true,
                    'menu_bar' => true,
                    'pro_shop' => true,
                    'pos' => true,
                    'finance' => true,
                ],
                'landing_config' => [
                    'tagline' => 'Pistas techadas de cristal, Academia mensual para adultos y niños, y Drink Padel en Barinas.',
                    'description' => 'El punto de encuentro del pádel en Barinas. Entrena en nuestra academia con grupos de 4 personas (12 clases al mes), compite en nuestras ligas y disfruta de Drink Padel después de cada partido.',
                    'highlights' => [
                        'Pistas panorámicas techadas con iluminación LED profesional',
                        'Academia de Pádel: grupos de 4 personas · 12 clases al mes (adultos y niños)',
                        'Drink Padel: cocteles, bebidas frías, snacks y terraza social',
                        'Tienda Pro Shop oficial y alquiler de palas Bullpadel / Nox',
                    ],
                ],
                'status' => Tenant::STATUS_ACTIVE,
                'billing_notes' => 'Club demo #3 — Barinas Padel Club (Plan Club Completo).',
            ]
        );

        $owner = User::updateOrCreate(
            ['email' => 'dueno@barinaspadelclub.com'],
            [
                'tenant_id' => $club->id,
                'name' => 'Ricardo Morales',
                'password' => 'password',
                'role' => User::ROLE_OWNER,
                'is_active' => true,
            ]
        );

        // Deportes (Pádel principal)
        $padel = Sport::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'padel'],
            [
                'name' => 'Pádel',
                'icon' => 'award',
                'color' => '#1438ff',
                'image_path' => 'barinaspadelclub/sports/padel.jpg',
                'default_slot_minutes' => 60,
                'is_active' => true,
                'sort' => 1,
            ]
        );

        // 4 Pistas BPC Techadas
        $courtsData = [
            ['pista-bpc-1', 'Pista BPC 1 (Central Techada)', 'Pista panorámica principal con césped azul y gradería.', 1],
            ['pista-bpc-2', 'Pista BPC 2 (Techada)', 'Pista panorámica techada con iluminación LED.', 2],
            ['pista-bpc-3', 'Pista BPC 3 (Techada)', 'Pista ideal para clases de academia y partidos.', 3],
            ['pista-bpc-4', 'Pista BPC 4 (Drink Padel)', 'Pista panorámica junto a la terraza Drink Padel.', 4],
        ];

        $firstCourt = null;
        foreach ($courtsData as [$slug, $name, $desc, $sort]) {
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
                    'price_usd' => 18.00,
                    'night_start_time' => '18:00:00',
                    'night_price_usd' => 22.00,
                    'weekend_price_usd' => 20.00,
                    'is_active' => true,
                ]
            );
        }

        // Reserva demo
        $today = CarbonImmutable::today();
        if ($firstCourt) {
            Booking::updateOrCreate(
                ['tenant_id' => $club->id, 'code' => 'RES-000001'],
                [
                    'court_id' => $firstCourt->id,
                    'sport_id' => $padel->id,
                    'user_id' => $owner->id,
                    'date' => $today->format('Y-m-d'),
                    'starts_at' => $today->setTime(19, 0),
                    'ends_at' => $today->setTime(20, 0),
                    'duration_minutes' => 60,
                    'player_name' => 'Valentina Rojas',
                    'player_phone' => '584245558811',
                    'players_count' => 4,
                    'status' => Booking::STATUS_CONFIRMED,
                    'source' => 'panel',
                    'court_price_usd' => 22.00,
                    'extras_usd' => 0.00,
                    'total_usd' => 22.00,
                    'paid_usd' => 22.00,
                    'payment_status' => 'paid',
                    'exchange_rate' => 78.5000,
                ]
            );
        }

        // Servicios BPC
        $servicesData = [
            [
                'category' => 'academy',
                'title' => 'Academia de Pádel BPC (Adultos y Niños)',
                'subtitle' => 'Grupos de 4 personas · Bloques de 1 hora · 12 clases al mes',
                'description' => 'Clases de pádel de pago mensual (3 veces a la semana) con cupos limitados para perfeccionar tu juego.',
                'schedule_text' => '3 días por semana · Mañana o tarde',
                'price_label' => 'Pago mensual · Cupos limitados',
                'image_path' => 'barinaspadelclub/sports/padel.jpg',
                'whatsapp_message' => 'Hola Barinas Padel Club, quiero inscribirme en la Academia de Pádel (12 clases al mes).',
                'sort' => 1,
            ],
            [
                'category' => 'tournament',
                'title' => 'Ligas y Torneos Americanos BPC',
                'subtitle' => 'Categorías iniciación, intermedia y avanzada',
                'description' => 'Americanos nocturnos y torneos de fin de semana con premiación, hidratación y música en Drink Padel.',
                'schedule_text' => 'Viernes y Sábados · 6:00 pm – 11:00 pm',
                'price_label' => 'Inscripción desde $15',
                'image_path' => 'barinaspadelclub/menu/equipo-deportivo.jpg',
                'whatsapp_message' => 'Hola Barinas Padel Club, quiero consultar las próximas ligas y torneos americanos.',
                'sort' => 2,
            ],
            [
                'category' => 'events',
                'title' => 'Drink Padel & Eventos Corporativos',
                'subtitle' => 'Terraza social, coctelería y torneos privados',
                'description' => 'Organiza tu cumpleaños o evento de empresa con pistas reservadas y menú especial de Drink Padel.',
                'schedule_text' => 'Previa reserva',
                'price_label' => 'Cotización a medida',
                'image_path' => 'barinaspadelclub/menu/mojito.jpg',
                'whatsapp_message' => 'Hola Barinas Padel Club, quiero cotizar un evento privado en Drink Padel.',
                'sort' => 3,
            ],
        ];

        foreach ($servicesData as $svc) {
            ClubService::updateOrCreate(
                ['tenant_id' => $club->id, 'title' => $svc['title']],
                array_merge($svc, ['tenant_id' => $club->id, 'is_published' => true])
            );
        }

        // Carta Drink Padel y Pro Shop
        $catBar = MenuCategory::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'drink-padel'],
            ['name' => 'Drink Padel & Cocteles', 'section' => 'bar', 'show_on_public' => true, 'sort' => 1]
        );
        $catKitchen = MenuCategory::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'snacks-cocina'],
            ['name' => 'Snacks y Cocina', 'section' => 'kitchen', 'show_on_public' => true, 'sort' => 2]
        );
        $catProShop = MenuCategory::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'pro-shop-bpc'],
            ['name' => 'Pro Shop BPC', 'section' => 'pro_shop', 'show_on_public' => true, 'sort' => 3]
        );
        $catRental = MenuCategory::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'alquiler-bpc'],
            ['name' => 'Alquiler de Equipos', 'section' => 'rental', 'show_on_public' => true, 'sort' => 4]
        );

        $menuItemsData = [
            [$catBar->id, 'mojito-bpc', 'Mojito Drink Padel', 'Ron blanco, hierbabuena fresca, limón y soda.', 6.00, 2.00, false, false, 0, 'barinaspadelclub/menu/mojito.jpg', 1],
            [$catBar->id, 'cerveza-fria', 'Cerveza Bien Fría', 'Tercio helado para el tercer tiempo.', 2.50, 1.10, false, true, 100, 'barinaspadelclub/menu/cerveza.jpg', 2],
            [$catKitchen->id, 'tequenos-bpc', 'Tequeños Artesanales (x6)', 'Con salsa tártara de la casa.', 6.00, 2.20, false, false, 0, 'barinaspadelclub/menu/tequenos.jpg', 1],
            [$catKitchen->id, 'hamburguesa-bpc', 'Hamburguesa Smash BPC', 'Doble carne smash, queso cheddar y papas.', 9.50, 4.00, false, false, 0, 'barinaspadelclub/menu/hamburguesa.jpg', 2],
            [$catProShop->id, 'tubo-pelotas-bpc', 'Tubo de Pelotas Pádel (x3)', 'Pelotas presurizadas de torneo.', 7.50, 4.50, false, true, 25, 'barinaspadelclub/menu/equipo-deportivo.jpg', 1],
            [$catRental->id, 'alquiler-pala-bpc', 'Alquiler de Pala (por partido)', 'Pala de pádel para tu turno.', 3.00, 0.00, true, false, 0, 'barinaspadelclub/menu/equipo-deportivo.jpg', 1],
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

        ExpenseCategory::updateOrCreate(
            ['tenant_id' => $club->id, 'slug' => 'luz-reflectores'],
            ['name' => 'Luz y Reflectores LED', 'color' => '#1438ff', 'is_active' => true, 'sort' => 1]
        );
        Employee::updateOrCreate(
            ['tenant_id' => $club->id, 'name' => 'Andrés Zambrano'],
            [
                'document' => 'V-22.441.890',
                'phone' => '584245556677',
                'role_title' => 'Coach Academia BPC',
                'pay_frequency' => 'biweekly',
                'base_salary_usd' => 160.00,
                'is_active' => true,
            ]
        );
    }
}
