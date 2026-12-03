// 데모 처음 데이터 — 실제 프로젝트 내용을 바탕으로, 브랜드는 'OO생명' 예시로 바꿨어요
import type { Db } from './types'

export const SEED: Db = {
  "version": 1,
  "settings": {
    "brand_name": "OO생명",
    "brand_logo_path": "seed/brand-logo.svg",
    "brand_logo_alt": "OO생명 다이렉트",
    "header_layout": "split",
    "cta_top": "보험료 1분 계산하기",
    "cta_card": "보험료\n확인하기",
    "cta_floating": "1분",
    "cta_floating_aria": "보험료 1분 계산하기",
    "deposit_logo_path": "seed/deposit-protection.svg",
    "deposit_logo_alt": "예금자보호 안내 마크(예시)",
    "deposit_text": "※ 이 보험계약은 예금자보호법에 따라 해약환급금(또는 만기 시 보험금)에 기타지급금을 합한 금액이 1인당 \"1억원까지\"(본 보험회사의 여타 보호상품과 합산) 보호됩니다. 이와 별도로 본 보험회사 보호상품의 사고보험금을 합산한 금액이 1인당 \"1억원까지\" 보호됩니다. 다만, 보험계약자 및 보험료납부자가 법인인 보험계약의 경우에는 보호되지 않습니다.",
    "common_notice": "※ 계약자는 OO생명으로부터 충분한 설명을 들을 권리가 있습니다.\n※ 보험계약 체결 전 상품설명서 및 약관을 반드시 확인하시기 바랍니다.\n※ 기존 계약 해지 후 신계약 체결 시 보험인수 거절, 보험료 인상 등 보장내용이 달라질 수 있습니다.",
    "site_url": "",
    "og_site_name": "OO생명 다이렉트",
    "og_image_path": "seed/brand-logo.svg",
    "org_schema": "1",
    "org_url": "https://www.example.com",
    "org_legal_name": "OO생명보험주식회사",
    "org_same_as": "",
    "org_phone": "",
    "website_schema": "1",
    "breadcrumb_schema": "1",
    "schema_speakable": "1"
  },
  "products": [
    {
      "id": 1,
      "slug": "e-term",
      "name": "e정기보험 무배당",
      "theme_color": "#AD5F8E",
      "calculation_url": "https://direct.example.com/products/term-life",
      "reviews_enabled": 1,
      "reviews_title": "가입 후기",
      "reviews_note": "",
      "reviews_as_of": "2026.11.18",
      "reviews_autoplay": 1,
      "reviews_speed": 4,
      "notice_lines": "※ 고의적 사고 및 2년 이내 자살 시 사망보험금 지급 제한됩니다.",
      "notice_conditional": "",
      "notice_expandable": "",
      "approval_number": "",
      "compliance_number": "[준법감시인 확인필 CS 번호·유효기간 확인 필요]",
      "schema_product": 1,
      "schema_category": "정기보험",
      "schema_description": "",
      "default_variant_id": 1,
      "is_active": 1,
      "sort_order": 1
    },
    {
      "id": 2,
      "slug": "e-cancer",
      "name": "e암보험(비갱신형) 무배당",
      "theme_color": "#F15B47",
      "calculation_url": "https://direct.example.com/products/cancer",
      "reviews_enabled": 1,
      "reviews_title": "가입 후기",
      "reviews_note": "",
      "reviews_as_of": "2026.11.18",
      "reviews_autoplay": 1,
      "reviews_speed": 4,
      "notice_lines": "※ 가입 후 91일째부터 보장됩니다.\n※ 가입 후 2년 이내 보험금 지급사유 발생 시, 2년 이후 지급되는 보험금의 50%만 지급됩니다.",
      "notice_conditional": "",
      "notice_expandable": "[추후 제공: 펼치기 영역에 넣을 추가 유의문구]",
      "approval_number": "",
      "compliance_number": "[준법감시인 확인필 CS 번호·유효기간 확인 필요]",
      "schema_product": 1,
      "schema_category": "암보험",
      "schema_description": "",
      "default_variant_id": 2,
      "is_active": 1,
      "sort_order": 2
    }
  ],
  "variants": [
    {
      "id": 1,
      "product_id": 1,
      "slug": "default",
      "label": "정기보험 · 기본",
      "life_stage_id": "term-default",
      "hero_title": "정기보험, 꼭 필요한 기간만 준비해 볼까요?",
      "hero_subtitle": "가족을 위한 사망보장을 어려운 말 없이 풀어드려요",
      "image_path": "seed/object-term.svg",
      "image_alt": "우산 모양의 정기보험 보장 아이콘",
      "key_summary": "OO생명 e정기보험 무배당은 정해진 보험기간 동안 사망을 보장하는 다이렉트 보험이에요",
      "seo_title": "",
      "seo_description": "OO생명 e정기보험 무배당은 정해진 기간 동안 사망을 보장하는 다이렉트 보험이에요. 종신보험과의 차이와 보험기간 정하는 법을 쉽게 풀었어요. 가입 전 약관을 꼭 확인하세요.",
      "og_title": "",
      "og_description": "",
      "canonical_url": "",
      "robots_index": 1,
      "faq_schema": 1,
      "schema_keywords": "정기보험, e정기보험, 종신보험, 보험기간, 사망보험금",
      "show_reviews": 1,
      "notice_override": 0,
      "notice_lines": "※ 고의적 사고 및 2년 이내 자살 시 사망보험금 지급 제한됩니다.",
      "notice_conditional": "",
      "notice_expandable": "[추후 제공: 펼치기 영역에 넣을 추가 유의문구]",
      "is_active": 1,
      "sort_order": 0,
      "updated_at": "2026-11-30 17:16:28",
      "ad_copies": []
    },
    {
      "id": 2,
      "product_id": 2,
      "slug": "cancer-1",
      "label": "암보험 1 · 커뮤니티 매체 · 입문자",
      "life_stage_id": "cancer-1",
      "hero_title": "첫 암보험, 뭐부터 알아봐야 할까요?",
      "hero_subtitle": "암 진단자금부터 어려운 말 없이 차근차근 풀어드려요",
      "image_path": "seed/object-cancer.svg",
      "image_alt": "방패 안에 체크 표시가 있는 암보험 보장 아이콘",
      "key_summary": "OO생명 e암보험(비갱신형) 무배당은 암 진단자금을 보장하는 상품이에요",
      "seo_title": "",
      "seo_description": "OO생명 e암보험(비갱신형) 무배당은 암 진단자금을 보장하는 다이렉트 암보험이에요. 비갱신형 뜻과 비흡연체 할인을 쉽게 풀었어요. 가입 전 약관을 꼭 확인하세요.",
      "og_title": "",
      "og_description": "",
      "canonical_url": "",
      "robots_index": 1,
      "faq_schema": 1,
      "schema_keywords": "암보험, 비갱신형, 암 진단자금, 비흡연체 할인, 해약환급금 미지급형",
      "show_reviews": 1,
      "notice_override": 0,
      "notice_lines": "※ 가입 후 91일째부터 보장됩니다.\n※ 가입 후 2년 이내 보험금 지급사유 발생 시, 2년 이후 지급되는 보험금의 50%만 지급됩니다.",
      "notice_conditional": "",
      "notice_expandable": "[추후 제공: 펼치기 영역에 넣을 추가 유의문구]",
      "is_active": 1,
      "sort_order": 0,
      "updated_at": "2026-11-25 14:00:44",
      "ad_copies": []
    },
    {
      "id": 3,
      "product_id": 2,
      "slug": "default",
      "label": "기본(카피 미정)",
      "life_stage_id": "[추후 제공: 라이프스테이지 식별자]",
      "hero_title": "[추후 제공: 맞춤형 핵심 카피]",
      "hero_subtitle": "[추후 제공: 광고 메시지 연계 서브카피]",
      "image_path": "seed/object-cancer.svg",
      "image_alt": "",
      "key_summary": "[추후 제공: 상품 핵심정보 1~2문장]",
      "seo_title": "",
      "seo_description": "",
      "og_title": "",
      "og_description": "",
      "canonical_url": "",
      "robots_index": 0,
      "faq_schema": 1,
      "schema_keywords": "",
      "show_reviews": 1,
      "notice_override": 0,
      "notice_lines": "",
      "notice_conditional": "",
      "notice_expandable": "",
      "is_active": 0,
      "sort_order": 1,
      "updated_at": "2026-11-25 14:07:12",
      "ad_copies": []
    }
  ],
  "cards": {
    "1": [
      {
        "question": "정기보험은 종신보험과 뭐가 달라요?",
        "answer": "정기보험은 정해 둔 기간 동안만 사망을 보장하고, 종신보험은 평생 보장해요. 보장 기간이 정해져 있어 같은 보장금액이라면 보험료 부담이 상대적으로 적은 편이에요",
        "conditions": "보험료는 나이·성별·가입금액·보험기간에 따라 달라요"
      },
      {
        "question": "보험기간은 어떻게 정하면 좋을까요?",
        "answer": "자녀가 독립할 때까지, 대출을 다 갚을 때까지처럼 가족에 대한 경제적 책임이 큰 기간에 맞춰 정하는 경우가 많아요",
        "conditions": "선택할 수 있는 보험기간·납입기간은 상품설명서를 확인해 주세요"
      },
      {
        "question": "보장을 못 받는 경우도 있나요?",
        "answer": "고의적 사고나 가입 후 2년 이내 자살처럼 약관에서 정한 경우에는 사망보험금이 지급되지 않아요",
        "conditions": "자세한 지급 제한 사유는 약관을 확인해 주세요"
      }
    ],
    "2": [
      {
        "question": "암 진단자금 보장이 무슨 의미예요?",
        "answer": "암 진단이 확정되면 약속한 금액을 한 번 받는 보장이에요. 암 보험에는 수술·치료·통원 보장도 있지만, 이 상품은 진단자금 위주로 보장해요",
        "conditions": "가입 91일째부터 보장·최초 1회·2년 미만 진단 시 50%·암 종류별 금액 상이"
      },
      {
        "question": "보험은 처음인데 복잡하진 않을까요?",
        "answer": "가입할 때 주로 고르는 건 세 가지예요. 가입금액은 진단받았을 때 받는 금액의 기준이고, 보험기간은 보장받는 기간, 납입기간은 보험료를 내는 기간이에요",
        "conditions": "가입금액 1,000만~5,000만 원·보험기간·납입기간별로 가입나이가 달라요"
      },
      {
        "question": "비갱신형은 무슨 뜻이에요?",
        "answer": "갱신은 일정 기간마다 계약을 이어가며 보험료를 다시 정하는 걸 말해요. 비갱신형은 갱신 없이 정해진 납입기간 동안 쭉 같은 보험료를 내는 방식이에요. 자세한 조건은 약관과 상품설명서를 확인해 주세요",
        "conditions": ""
      }
    ],
    "3": [
      {
        "question": "[추후 제공: 라이프스테이지 맞춤 관심 질문 1?]",
        "answer": "[추후 제공: 질문에 대한 보장내용 1]",
        "conditions": "[해당 시: 보장조건·특약·제외사항 등]"
      },
      {
        "question": "[추후 제공: 라이프스테이지 맞춤 관심 질문 2?]",
        "answer": "[추후 제공: 질문에 대한 보장내용 2]",
        "conditions": "[해당 시: 보장조건·특약·제외사항 등]"
      }
    ]
  },
  "faqs": {
    "1": [
      {
        "question": "보험료는 어떻게 정해지나요?",
        "answer": "가입 나이, 성별, 가입금액, 보험기간과 납입기간에 따라 달라져요. 정확한 보험료는 보험료 계산하기에서 바로 확인할 수 있어요."
      },
      {
        "question": "정기보험은 어떤 분께 맞나요?",
        "answer": "가족의 생활비나 대출 상환처럼 일정 기간 동안 경제적 책임이 큰 분이, 그 기간의 사망 위험에 대비할 때 많이 찾아요."
      },
      {
        "question": "가입은 어떻게 하나요?",
        "answer": "OO생명 다이렉트에서 보험료를 계산한 뒤 온라인으로 가입할 수 있어요. 가입 전 상품설명서와 약관을 꼭 확인해 주세요."
      }
    ],
    "2": [
      {
        "question": "비흡연체 할인은 어떤 거예요?",
        "answer": "만 19세 이상이고 최근 1년간 담배를 사용하지 않았다면 표준체(일반 가입 기준)보다 낮은 보험료가 적용돼요. 청약할 때 '비흡연체 할인요건 충족여부 확인서'로 확인하고, 사실과 다르게 알리면 가입금액이 줄 수 있어요. 요약서 예시(가입금액 1,000만 원·100세 만기·20년납·월납)에서는 남자 50세가 약 10%, 여자는 1% 미만 낮아져요."
      },
      {
        "question": "e건강보험(암종합)과는 뭐가 달라요?",
        "answer": "e건강보험(암종합)은 진단, 수술, 치료, 통원 보장 중 원하는 보장만 골라 가입할 수 있어요. e암보험은 암 진단자금을 보장하는 상품이에요."
      },
      {
        "question": "해약환급금 미지급형이 뭐예요?",
        "answer": "보험료를 내는 동안 해지하면 해약환급금이 없어요. 납입이 끝난 뒤 해지하면 표준형 해약환급금의 50%를 받아요. 단, 전기납은 해지 시 지급하지 않아요."
      }
    ],
    "3": [
      {
        "question": "[추후 제공: FAQ 질문 1]",
        "answer": "[추후 제공: 검증된 FAQ 답변 1]"
      },
      {
        "question": "[추후 제공: FAQ 질문 2]",
        "answer": "[추후 제공: 검증된 FAQ 답변 2]"
      }
    ]
  },
  "reviews": {
    "1": [
      {
        "body": "원하는대로 설계가 쉬워서 좋아요.",
        "meta": "50대 여성 · 2026.08"
      },
      {
        "body": "가입절차가 간편하고 이해하기 쉽습니다.",
        "meta": "40대 남성 · 2026.08"
      },
      {
        "body": "가입하기 편하고 안내도 쉬워요",
        "meta": "50대 여성 · 2026.05"
      },
      {
        "body": "쉽게 가입할수 있어서 좋아요",
        "meta": "40대 여성 · 2026.05"
      },
      {
        "body": "쉽고 편리해서 좋습니다.",
        "meta": "50대 남성 · 2026.07"
      },
      {
        "body": "OO생명 다이렉트가 참 잘 되어있어요. 앱 잘 만들어주셔서 감사합니다.",
        "meta": "30대 남성 · 2026.01"
      }
    ],
    "2": [
      {
        "body": "통화하는건 원치않는데 다이렉트로 해서 좋아요",
        "meta": "40대 여성 · 2026.08"
      },
      {
        "body": "간편하게 가입할수있어서 좋아요",
        "meta": "50대 여성 · 2026.07"
      },
      {
        "body": "개인이 설계하기 쉽게 UI 구조가 심플해서 좋습니다",
        "meta": "40대 여성 · 2026.05"
      },
      {
        "body": "가입 과정이 편하고 빨라서 너무 좋아요",
        "meta": "40대 남성 · 2026.05"
      },
      {
        "body": "지인이 추천해줘서 가입했어요",
        "meta": "40대 남성 · 2026.07"
      },
      {
        "body": "첫가입 무병장수 기원",
        "meta": "50대 남성 · 2026.05"
      }
    ]
  },
  "nextId": 4
}
