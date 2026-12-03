// 데모 데이터 모양 — PHP 버전의 DB 표(settings · products · variants · variant_cards · variant_faqs · product_reviews)와 같은 칸 이름

export interface Settings {
  brand_name: string; brand_logo_path: string; brand_logo_alt: string; header_layout: 'split' | 'inline'
  cta_top: string; cta_card: string; cta_floating: string; cta_floating_aria: string
  deposit_logo_path: string; deposit_logo_alt: string; deposit_text: string; common_notice: string
  site_url: string; og_site_name: string; og_image_path: string
  org_schema: string; org_url: string; org_legal_name: string; org_same_as: string; org_phone: string
  website_schema: string; breadcrumb_schema: string; schema_speakable: string
}

export interface Product {
  id: number; slug: string; name: string; theme_color: string; calculation_url: string
  reviews_enabled: number; reviews_title: string; reviews_note: string; reviews_as_of: string; reviews_autoplay: number; reviews_speed: number
  notice_lines: string; notice_conditional: string; notice_expandable: string; approval_number: string; compliance_number: string
  schema_product: number; schema_category: string; schema_description: string
  default_variant_id: number | null; is_active: number; sort_order: number
}

export interface AdCopy { title: string; desc: string; channel: string }

export interface Variant {
  id: number; product_id: number; slug: string; label: string; life_stage_id: string
  hero_title: string; hero_subtitle: string; image_path: string; image_alt: string; key_summary: string
  seo_title: string; seo_description: string; og_title: string; og_description: string; canonical_url: string
  robots_index: number; faq_schema: number; schema_keywords: string; ad_copies: AdCopy[]
  show_reviews: number; notice_override: number; notice_lines: string; notice_conditional: string; notice_expandable: string
  is_active: number; sort_order: number; updated_at: string
}

export interface Card { question: string; answer: string; conditions: string }
export interface Faq { question: string; answer: string }
export interface Review { body: string; meta: string }

export interface Db {
  version: number
  settings: Settings
  products: Product[]
  variants: Variant[]
  cards: Record<number, Card[]>     // variant_id → 카드
  faqs: Record<number, Faq[]>       // variant_id → FAQ
  reviews: Record<number, Review[]> // product_id → 후기
  nextId: number
}
