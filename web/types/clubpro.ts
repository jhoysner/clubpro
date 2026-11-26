export interface ClubFeatures {
  bookings: boolean
  services: boolean
  menu_bar: boolean
  pro_shop: boolean
  pos: boolean
  finance: boolean
}

export interface FeaturedSport {
  name: string
  price_label: string
  surface: string
  color?: string
}

export interface PublicSport {
  id: number
  name: string
  slug: string
  icon: string | null
  color: string | null
  default_slot_minutes: number
  courts_count: number
  min_price_usd: string | null
}

export interface ClubLandingConfig {
  tagline?: string
  description?: string
  featured_sports?: FeaturedSport[]
  highlights?: string[]
}

export interface Tenant {
  id: number
  name: string
  slug: string
  subdomain: string
  custom_domain: string | null
  theme: string
  logo_path: string | null
  cover_path: string | null
  primary_color: string
  secondary_color: string
  whatsapp: string | null
  phone: string | null
  email: string | null
  city: string | null
  address: string | null
  maps_url: string | null
  schedule_text: string | null
  social_links: Record<string, string | null> | null
  exchange_rate: string
  exchange_rate_updated_at: string | null
  booking_mode: 'whatsapp_only' | 'pre_booking_whatsapp' | 'instant'
  hold_minutes: number
  max_courts: number
  features: ClubFeatures
  landing_config: ClubLandingConfig | null
  sports?: PublicSport[]
  rentals?: { id: number; name: string; price_usd: string }[]
  status: 'active' | 'suspended'
  billing_notes?: string | null
  users_count?: number
  created_at?: string
}

export interface AvailabilitySlot {
  starts_time: string
  ends_time: string
  label: string
  status: 'available' | 'booked' | 'blocked'
  price_usd: string
  price_bs: string
  is_night: boolean
  block?: {
    id: number
    title: string
    block_type: string
  }
  booking?: {
    id: number
    code: string
    player_name: string
    player_phone: string | null
    players_count: number
    sport_id: number
    sport_name: string | null
    sport_color: string | null
    status: string
    payment_status: string
    total_usd: string
    paid_usd: string
    starts_time: string
    ends_time: string
    hold_expires_at: string | null
  }
}

export interface PublicCourtGrid {
  id: number
  name: string
  slug: string
  surface_type: string
  is_indoor: boolean
  has_lighting: boolean
  slot_minutes: number
  price_usd: string
  night_start_time: string | null
  night_price_usd: string | null
  weekend_price_usd: string | null
  slots: AvailabilitySlot[]
}

export interface SportModel {
  id: number
  name: string
  slug: string
  icon: string | null
  color: string | null
  default_slot_minutes: number
  is_active: boolean
  sort: number
  courts_count?: number
}

export interface CourtSportPivot {
  id: number
  court_id: number
  sport_id: number
  price_usd: string
  night_start_time: string | null
  night_price_usd: string | null
  weekend_price_usd: string | null
  is_active: boolean
  sport?: {
    id: number
    name: string
    color: string | null
    slug: string
  }
}

export interface CourtModel {
  id: number
  name: string
  slug: string
  surface_type: string
  description: string | null
  is_indoor: boolean
  has_lighting: boolean
  open_time: string
  close_time: string
  slot_minutes: number
  is_active: boolean
  sort: number
  court_sports?: CourtSportPivot[]
}

export interface CourtBlockModel {
  id: number
  court_id: number
  title: string
  block_type: 'maintenance' | 'academy' | 'tournament' | 'fixed_booking' | 'other'
  day_of_week: number | null
  specific_date: string | null
  starts_time: string
  ends_time: string
  is_active: boolean
  notes: string | null
  court?: { id: number; name: string }
}

export interface AuthUser {
  id: number
  tenant_id: number | null
  name: string
  email: string
  role: 'super_admin' | 'owner' | 'manager' | 'receptionist' | 'bar_cashier'
  is_active: boolean
}

export interface AdminStats {
  total_tenants: number
  active_tenants: number
  suspended_tenants: number
  total_users: number
}
