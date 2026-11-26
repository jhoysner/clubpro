<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\ClubService;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\CourtSport;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\PayrollPayment;
use App\Models\Sport;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Super Administrador de Plataforma (CrownSystems / ClubPro)
        User::updateOrCreate(
            ['email' => 'admin@clubpro.app'],
            [
                'tenant_id' => null,
                'name' => 'Admin ClubPro',
                'password' => 'password',
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => true,
            ]
        );

        // 2. Club Demo Multi-Deporte: Arenas Palas Club (Barinas, Venezuela)
        $arenasPalas = Tenant::updateOrCreate(
            ['slug' => 'arenaspalas'],
            [
                'name' => 'Arenas Palas Club',
                'subdomain' => 'arenaspalas',
                'custom_domain' => null,
                'theme' => 'club_base',
                'logo_path' => 'arenaspalas/brand/logo.png',
                'cover_path' => 'arenaspalas/brand/cover.jpg',
                'primary_color' => '#84cc16',
                'secondary_color' => '#0f172a',
                'whatsapp' => '584245001234',
                'phone' => '+58 424-5001234',
                'email' => 'hola@arenaspalas.com',
                'city' => 'Barinas',
                'address' => 'Av. 23 de Enero, Urb. La Floresta, Barinas',
                'maps_url' => 'https://maps.google.com/?q=La+Floresta+Barinas+Venezuela',
                'schedule_text' => 'Todos los días · 2:00 pm – 12:00 am',
                'social_links' => [
                    'instagram' => 'https://instagram.com/arenas_palas_club',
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
                    'tagline' => 'Juega · Conecta · Disfruta · Repite — Pickleball, Beach Tennis, Volley Beach y Resto Bar en Barinas.',
                    'description' => 'Más que un deporte, una experiencia. Canchas iluminadas, buena música, drinks, comida y un gran ambiente. Consulta horarios libres en vivo y reserva directo por WhatsApp.',
                    'highlights' => [
                        'Iluminación LED nocturna en todas las canchas',
                        'Buena música, drinks, comida y ambiente familiar',
                        'Parque infantil y zona social Resto Bar',
                        'Alquiler de palas, pelotas y Pro Shop',
                    ],
                    'sport_images' => [
                        'pickleball' => 'arenaspalas/sports/pickleball.jpg',
                        'beach-tennis' => 'arenaspalas/sports/beach-tennis.jpg',
                        'volley-beach' => 'arenaspalas/sports/volley-beach.jpg',
                        'padel' => 'arenaspalas/sports/padel.jpg',
                    ],
                ],
                'status' => Tenant::STATUS_ACTIVE,
                'billing_notes' => 'Club piloto demo de ClubPro (Plan Club Completo).',
            ]
        );

        $owner = User::updateOrCreate(
            ['email' => 'dueno@arenaspalas.com'],
            [
                'tenant_id' => $arenasPalas->id,
                'name' => 'Carlos Mendoza',
                'password' => 'password',
                'role' => User::ROLE_OWNER,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'recepcion@arenaspalas.com'],
            [
                'tenant_id' => $arenasPalas->id,
                'name' => 'María Gómez',
                'password' => 'password',
                'role' => User::ROLE_RECEPTIONIST,
                'is_active' => true,
            ]
        );

        // 3. Deportes de Arenas Palas Club
        $pickleball = Sport::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'pickleball'],
            ['name' => 'Pickleball', 'icon' => 'trophy', 'color' => '#84cc16', 'image_path' => 'arenaspalas/sports/pickleball.jpg', 'default_slot_minutes' => 60, 'is_active' => true, 'sort' => 1]
        );
        $beachTennis = Sport::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'beach-tennis'],
            ['name' => 'Beach Tennis', 'icon' => 'sun', 'color' => '#f59e0b', 'image_path' => 'arenaspalas/sports/beach-tennis.jpg', 'default_slot_minutes' => 60, 'is_active' => true, 'sort' => 2]
        );
        $volleyBeach = Sport::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'volley-beach'],
            ['name' => 'Volley Beach', 'icon' => 'circle-dot', 'color' => '#ea580c', 'image_path' => 'arenaspalas/sports/volley-beach.jpg', 'default_slot_minutes' => 60, 'is_active' => true, 'sort' => 3]
        );
        $padel = Sport::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'padel'],
            ['name' => 'Pádel', 'icon' => 'award', 'color' => '#2563eb', 'image_path' => 'arenaspalas/sports/padel.jpg', 'default_slot_minutes' => 60, 'is_active' => true, 'sort' => 4]
        );

        // 4. Canchas físicas (Arena 1 y 2 compartidas entre Beach Tennis y Volley Beach)
        $arena1 = Court::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'cancha-arena-1'],
            [
                'name' => 'Cancha Arena 1',
                'surface_type' => 'arena',
                'description' => 'Arena profesional con iluminación LED, habilitada para Beach Tennis y Volley Beach.',
                'is_indoor' => false,
                'has_lighting' => true,
                'open_time' => '07:00:00',
                'close_time' => '23:00:00',
                'slot_minutes' => 60,
                'is_active' => true,
                'sort' => 1,
            ]
        );

        $arena2 = Court::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'cancha-arena-2'],
            [
                'name' => 'Cancha Arena 2',
                'surface_type' => 'arena',
                'description' => 'Arena profesional junto al resto bar.',
                'is_indoor' => false,
                'has_lighting' => true,
                'open_time' => '07:00:00',
                'close_time' => '23:00:00',
                'slot_minutes' => 60,
                'is_active' => true,
                'sort' => 2,
            ]
        );

        $pickleCourt = Court::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'cancha-pickleball-1'],
            [
                'name' => 'Cancha Pickleball 1',
                'surface_type' => 'cemento',
                'description' => 'Superficie acrílica deportiva con reflectores LED.',
                'is_indoor' => false,
                'has_lighting' => true,
                'open_time' => '07:00:00',
                'close_time' => '23:00:00',
                'slot_minutes' => 60,
                'is_active' => true,
                'sort' => 3,
            ]
        );

        $padelCourt = Court::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'pista-padel-1-techada'],
            [
                'name' => 'Pista Pádel 1 Techada',
                'surface_type' => 'cristal_cesped',
                'description' => 'Pista panorámica techada con césped azul WPT.',
                'is_indoor' => true,
                'has_lighting' => true,
                'open_time' => '07:00:00',
                'close_time' => '23:00:00',
                'slot_minutes' => 60,
                'is_active' => true,
                'sort' => 4,
            ]
        );

        // 5. Tarifas N:M court_sport
        foreach ([$arena1, $arena2] as $arenaCourt) {
            foreach ([$beachTennis, $volleyBeach] as $sandSport) {
                CourtSport::updateOrCreate(
                    ['court_id' => $arenaCourt->id, 'sport_id' => $sandSport->id],
                    [
                        'tenant_id' => $arenasPalas->id,
                        'price_usd' => 10.00,
                        'night_start_time' => '18:00:00',
                        'night_price_usd' => 12.00,
                        'weekend_price_usd' => 12.00,
                        'is_active' => true,
                    ]
                );
            }
        }

        CourtSport::updateOrCreate(
            ['court_id' => $pickleCourt->id, 'sport_id' => $pickleball->id],
            [
                'tenant_id' => $arenasPalas->id,
                'price_usd' => 10.00,
                'night_start_time' => '18:00:00',
                'night_price_usd' => 12.00,
                'weekend_price_usd' => 12.00,
                'is_active' => true,
            ]
        );

        CourtSport::updateOrCreate(
            ['court_id' => $padelCourt->id, 'sport_id' => $padel->id],
            [
                'tenant_id' => $arenasPalas->id,
                'price_usd' => 20.00,
                'night_start_time' => '18:00:00',
                'night_price_usd' => 24.00,
                'weekend_price_usd' => 22.00,
                'is_active' => true,
            ]
        );

        // 6. Bloqueo recurrente de academia (todos los días de hoy como demo)
        $today = CarbonImmutable::today();
        CourtBlock::updateOrCreate(
            [
                'tenant_id' => $arenasPalas->id,
                'court_id' => $arena2->id,
                'title' => 'Academia Infantil de Beach Tennis',
            ],
            [
                'user_id' => $owner->id,
                'block_type' => 'academy',
                'day_of_week' => $today->dayOfWeek,
                'specific_date' => null,
                'starts_time' => '16:00:00',
                'ends_time' => '18:00:00',
                'is_active' => true,
                'notes' => 'Clase fija semanal de academia.',
            ]
        );

        // 7. Reservas demo de hoy
        Booking::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'code' => 'RES-000001'],
            [
                'court_id' => $arena1->id,
                'sport_id' => $volleyBeach->id,
                'user_id' => $owner->id,
                'date' => $today->format('Y-m-d'),
                'starts_at' => $today->setTime(19, 0),
                'ends_at' => $today->setTime(20, 0),
                'duration_minutes' => 60,
                'player_name' => 'José Ramírez',
                'player_phone' => '584145551122',
                'players_count' => 4,
                'status' => Booking::STATUS_CONFIRMED,
                'source' => 'panel',
                'court_price_usd' => 12.00,
                'extras_usd' => 0.00,
                'total_usd' => 12.00,
                'paid_usd' => 12.00,
                'payment_status' => 'paid',
                'exchange_rate' => 78.5000,
            ]
        );

        Booking::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'code' => 'RES-000002'],
            [
                'court_id' => $padelCourt->id,
                'sport_id' => $padel->id,
                'user_id' => $owner->id,
                'date' => $today->format('Y-m-d'),
                'starts_at' => $today->setTime(20, 0),
                'ends_at' => $today->setTime(21, 0),
                'duration_minutes' => 60,
                'player_name' => 'Andrea Torres',
                'player_phone' => '584245553344',
                'players_count' => 4,
                'status' => Booking::STATUS_PENDING_PAYMENT,
                'source' => 'web',
                'court_price_usd' => 24.00,
                'extras_usd' => 0.00,
                'total_usd' => 24.00,
                'paid_usd' => 0.00,
                'payment_status' => 'unpaid',
                'exchange_rate' => 78.5000,
                'hold_expires_at' => now()->addMinutes(20),
            ]
        );

        // 8. Servicios del Club (Fase 2)
        $servicesData = [
            [
                'category' => 'academy',
                'title' => 'Academia de Beach Tennis y Pickleball',
                'subtitle' => 'Clases para niños, jóvenes y adultos',
                'description' => 'Entrenamientos técnicos y tácticos con profesores certificados en grupos reducidos o clases personalizadas.',
                'schedule_text' => 'Martes y Jueves · 4:00 pm – 6:00 pm',
                'price_label' => 'Desde $35 / mes',
                'image_path' => 'arenaspalas/sports/beach-tennis.jpg',
                'whatsapp_message' => 'Hola Arenas Palas Club, quiero información para inscribirme en la Academia.',
                'sort' => 1,
            ],
            [
                'category' => 'tournament',
                'title' => 'Torneos y Ligas Nocturnas',
                'subtitle' => 'Categorías iniciación, intermedia y libre',
                'description' => 'Ligas mensuales y torneos relámpago de fin de semana con premiación, hidratación y música en vivo.',
                'schedule_text' => 'Viernes y Sábados · 6:00 pm – 11:00 pm',
                'price_label' => 'Inscripción desde $15',
                'image_path' => 'arenaspalas/brand/cover.jpg',
                'whatsapp_message' => 'Hola Arenas Palas Club, quiero consultar los próximos torneos y ligas.',
                'sort' => 2,
            ],
            [
                'category' => 'kids_zone',
                'title' => 'Parque Infantil Familiar',
                'subtitle' => 'Espacio seguro mientras disfrutas tu partido',
                'description' => 'Área recreativa iluminada y visible desde el resto bar para que toda la familia pase una tarde increíble.',
                'schedule_text' => 'Todos los días · 3:00 pm – 10:00 pm',
                'price_label' => 'Acceso libre para clientes',
                'image_path' => 'arenaspalas/services/parque-infantil.jpg',
                'whatsapp_message' => 'Hola Arenas Palas Club, quiero consultar sobre el parque infantil.',
                'sort' => 3,
            ],
            [
                'category' => 'events',
                'title' => 'Eventos Privados y Cumpleaños',
                'subtitle' => 'Reserva canchas + zona de barra para tu grupo',
                'description' => 'Paquetes corporativos, cumpleaños deportivos y torneos privados con catering del Resto Bar.',
                'schedule_text' => 'Previa reserva',
                'price_label' => 'Cotización a medida',
                'image_path' => 'arenaspalas/menu/mojito.jpg',
                'whatsapp_message' => 'Hola Arenas Palas Club, quiero cotizar un evento privado / cumpleaños.',
                'sort' => 4,
            ],
        ];

        foreach ($servicesData as $svc) {
            ClubService::updateOrCreate(
                ['tenant_id' => $arenasPalas->id, 'title' => $svc['title']],
                array_merge($svc, ['tenant_id' => $arenasPalas->id, 'is_published' => true])
            );
        }

        // 9. Carta Digital QR, Pro Shop y Alquiler de Equipos (Fase 2)
        $catKitchen = MenuCategory::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'comidas-snacks'],
            ['name' => 'Comidas y Snacks', 'section' => 'kitchen', 'show_on_public' => true, 'sort' => 1]
        );
        $catBar = MenuCategory::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'bebidas-cocteles'],
            ['name' => 'Bebidas y Cocteles', 'section' => 'bar', 'show_on_public' => true, 'sort' => 2]
        );
        $catProShop = MenuCategory::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'pro-shop'],
            ['name' => 'Pro Shop Deportivo', 'section' => 'pro_shop', 'show_on_public' => true, 'sort' => 3]
        );
        $catRental = MenuCategory::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'alquiler-equipos'],
            ['name' => 'Alquiler de Equipos', 'section' => 'rental', 'show_on_public' => true, 'sort' => 4]
        );

        $menuItemsData = [
            [$catKitchen->id, 'tequenos-queso', 'Tequeños de Queso (x6)', 'Crujientes tequeños artesanales con salsa tártara de la casa.', 6.00, 2.20, false, false, 0, 1],
            [$catKitchen->id, 'hamburguesa-smash', 'Hamburguesa Arenas Smash', 'Doble carne smash, queso cheddar, tocineta y papas fritas.', 9.50, 4.00, false, false, 0, 2],
            [$catKitchen->id, 'alitas-bbq', 'Alitas BBQ (x8)', 'Bañadas en salsa BBQ ahumada con aderezo ranch.', 10.00, 4.50, false, false, 0, 3],

            [$catBar->id, 'agua-mineral', 'Agua Mineral 500ml', 'Bien fría.', 1.50, 0.50, false, true, 60, 1],
            [$catBar->id, 'gatorade-500', 'Bebida Isotónica (Gatorade)', 'Sabores surtidos para recuperar energía.', 3.00, 1.40, false, true, 40, 2],
            [$catBar->id, 'cerveza-polar', 'Cerveza Polar / Zulia', 'Tercio bien frío.', 2.50, 1.10, false, true, 96, 3],
            [$catBar->id, 'mojito-clasico', 'Mojito Clásico', 'Ron blanco, hierbabuena fresca, limón y soda.', 6.00, 2.00, false, false, 0, 4],
            [$catBar->id, 'pina-colada', 'Piña Colada Tropical', 'Crema de coco, jugo de piña natural y ron.', 7.00, 2.40, false, false, 0, 5],

            [$catProShop->id, 'tubo-pelotas-padel', 'Tubo de Pelotas (x3)', 'Pelotas presurizadas para pádel / beach tennis.', 7.00, 4.20, false, true, 24, 1],
            [$catProShop->id, 'overgrip-pro', 'Overgrip Antideslizante', 'Absorción superior, colores variados.', 3.50, 1.50, false, true, 35, 2],

            [$catRental->id, 'alquiler-pala', 'Alquiler de Pala (por partido)', 'Pala de Pickleball, Beach Tennis o Pádel.', 2.00, 0.00, true, false, 0, 1],
            [$catRental->id, 'alquiler-balon-volley', 'Alquiler de Balón Volley Beach', 'Balón oficial de arena para tu reserva.', 2.00, 0.00, true, false, 0, 2],
        ];

        $menuImageMap = [
            'tequenos-queso' => 'arenaspalas/menu/tequenos.jpg',
            'hamburguesa-smash' => 'arenaspalas/menu/hamburguesa.jpg',
            'alitas-bbq' => 'arenaspalas/menu/alitas.jpg',
            'mojito-clasico' => 'arenaspalas/menu/mojito.jpg',
            'pina-colada' => 'arenaspalas/menu/mojito.jpg',
            'cerveza-polar' => 'arenaspalas/menu/cerveza.jpg',
            'tubo-pelotas-padel' => 'arenaspalas/menu/equipo-deportivo.jpg',
            'alquiler-pala' => 'arenaspalas/menu/equipo-deportivo.jpg',
        ];

        foreach ($menuItemsData as [$catId, $slug, $name, $desc, $price, $cost, $isRental, $trackStock, $stock, $sort]) {
            MenuItem::updateOrCreate(
                ['tenant_id' => $arenasPalas->id, 'slug' => $slug],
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
                    'image_path' => $menuImageMap[$slug] ?? null,
                    'show_on_public_menu' => true,
                    'is_available' => true,
                    'sort' => $sort,
                ]
            );
        }

        // 10. Categorías de Gastos, Gastos Demo y Personal / Nómina (Fase 4)
        $catLuz = ExpenseCategory::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'luz-reflectores'],
            ['name' => 'Luz y Reflectores LED', 'color' => '#f59e0b', 'is_active' => true, 'sort' => 1]
        );
        $catMant = ExpenseCategory::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'mantenimiento-canchas'],
            ['name' => 'Mantenimiento Arena y Canchas', 'color' => '#0d9488', 'is_active' => true, 'sort' => 2]
        );
        $catBarra = ExpenseCategory::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'compras-barra'],
            ['name' => 'Compras Resto Bar / Hielo', 'color' => '#2563eb', 'is_active' => true, 'sort' => 3]
        );
        ExpenseCategory::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'slug' => 'alquiler-internet'],
            ['name' => 'Alquiler, Agua e Internet', 'color' => '#7c3aed', 'is_active' => true, 'sort' => 4]
        );

        Expense::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'description' => 'Reposición de hielo y bebidas para Resto Bar'],
            [
                'expense_category_id' => $catBarra->id,
                'user_id' => $owner->id,
                'date' => $today->format('Y-m-d'),
                'supplier' => 'Distribuidora Los Llanos',
                'payment_method' => 'pago_movil',
                'currency' => 'VES',
                'amount' => 3925.00,
                'exchange_rate' => 78.5000,
                'amount_usd' => 50.00,
                'reference' => 'PM-102938',
                'notes' => 'Compra semanal de insumos de barra.',
            ]
        );

        Expense::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'description' => 'Nivelación de arena y revisión de reflectores LED'],
            [
                'expense_category_id' => $catMant->id,
                'user_id' => $owner->id,
                'date' => $today->format('Y-m-d'),
                'supplier' => 'Servicios Eléctricos Barinas',
                'payment_method' => 'cash_usd',
                'currency' => 'USD',
                'amount' => 35.00,
                'exchange_rate' => 78.5000,
                'amount_usd' => 35.00,
                'notes' => 'Mantenimiento preventivo Canchas Arena 1 y 2.',
            ]
        );

        $profesor = Employee::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'name' => 'Luis Herrera'],
            [
                'document' => 'V-24.112.334',
                'phone' => '584145558899',
                'role_title' => 'Profesor de Academia',
                'pay_frequency' => 'biweekly',
                'base_salary_usd' => 140.00,
                'is_active' => true,
                'hired_at' => $today->subMonths(4)->format('Y-m-d'),
            ]
        );

        Employee::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'name' => 'María Gómez'],
            [
                'document' => 'V-26.889.110',
                'phone' => '584245557766',
                'role_title' => 'Recepción y Caja',
                'pay_frequency' => 'biweekly',
                'base_salary_usd' => 110.00,
                'is_active' => true,
                'hired_at' => $today->subMonths(6)->format('Y-m-d'),
            ]
        );

        PayrollPayment::updateOrCreate(
            ['tenant_id' => $arenasPalas->id, 'receipt_number' => 'NOM-000001'],
            [
                'employee_id' => $profesor->id,
                'user_id' => $owner->id,
                'paid_date' => $today->format('Y-m-d'),
                'period_start' => $today->startOfMonth()->format('Y-m-d'),
                'period_end' => $today->startOfMonth()->addDays(14)->format('Y-m-d'),
                'base_usd' => 140.00,
                'bonuses_usd' => 20.00,
                'deductions_usd' => 0.00,
                'total_usd' => 160.00,
                'payment_method' => 'cash_usd',
                'currency' => 'USD',
                'amount_paid' => 160.00,
                'exchange_rate' => 78.5000,
                'notes' => 'Quincena + bono por 2 clases privadas.',
            ]
        );
    }
}
