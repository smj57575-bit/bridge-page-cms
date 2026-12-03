// 빈 칸 자동 채우기 — 이미 쓴 내용(제목·요약·카드·FAQ·상품명)으로 검색·AI 칸 초안을 만든다
// 규칙 기반(AI 없음) · 화면에 실제로 있는 말만 조합 · 비어 있는 칸만 채움 · 저장은 사람이 직접 (PHP 버전 admin.js 와 같은 규칙)
import type { Card, Faq } from '../data/types'

export interface AutofillInput {
  brand: string; productName: string; heroTitle: string; heroSubtitle: string; keySummary: string
  cards: Card[]; faqs: Faq[]
  current: { seo_title: string; seo_description: string; og_title: string; og_description: string; schema_category: string; schema_keywords: string; schema_description: string }
}
export type AutofillKey = keyof AutofillInput['current']
export const AUTOFILL_LABEL: Record<AutofillKey, string> = {
  seo_title: 'title', seo_description: 'meta description', og_title: 'og:title', og_description: 'og:description',
  schema_keywords: '핵심 키워드', schema_category: '보험 종류', schema_description: '상품 설명',
}

const cl = (s: string) => String(s || '').replace(/\[[^\]]*\]/g, '').replace(/\s+/g, ' ').trim()
const hasBatchim = (w: string) => { const c = w.charCodeAt(w.length - 1); return c >= 0xac00 && c <= 0xd7a3 && (c - 0xac00) % 28 !== 0 }
const STOP = '무슨 어떤 어떻게 왜 뭐 뭐가 뭐예요 무엇 의미 의미예요 뜻 뜻이에요 거예요 건가요 있나요 하나요 되나요 될까요 않을까요 할까요 좋을까요 정하면 받는 못 경우 경우도 보험은 보험 처음인데 처음 복잡하진 차이 뭐부터 알아봐야 이 그 저 것 수 더 잘 꼭 다른 같은 가입 가입은 가입할 때'.split(' ')

function fit(text: string, n: number) {
  text = cl(text); if (text.length <= n) return text
  const parts = text.match(/[^.!?]+[.!?]?/g) ?? [text]
  let out = ''
  for (const p of parts) { const next = (out + ' ' + p.trim()).trim(); if (next.length > n) break; out = next }
  if (out) return out
  out = text.slice(0, n - 1)
  return out.slice(0, out.lastIndexOf(' ') > n / 2 ? out.lastIndexOf(' ') : out.length) + '…'
}
const firstSentence = (a: string) => ((a.match(/[^.!?]+[.!?]?/) ?? [''])[0]).trim().replace(/[.。]+$/, '')

/** 비어 있는 칸만 초안으로 채운 값과, 채운 칸 이름 목록 */
export function autofill(i: AutofillInput): { values: Partial<AutofillInput['current']>; filled: AutofillKey[] } {
  const name = cl(i.productName)
  const base = name.replace(/\(.*?\)/g, '').replace(/무배당|유배당/g, '').trim()
  const cat = (name.match(/([가-힣A-Za-z]*보험)/)?.[1] ?? '').replace(/^[eE](?=[가-힣])/, '')
  const qs = [...i.cards.map((c) => c.question), ...i.faqs.map((f) => f.question)].map(cl).filter(Boolean)
  const answers = [...i.cards.map((c) => c.answer), ...i.faqs.map((f) => f.answer)].map(cl).filter(Boolean)
  const vis = [name, i.heroTitle, i.heroSubtitle, i.keySummary, ...qs, ...answers].map(cl).join(' ').replace(/\s+/g, '')
  const hero = cl(i.heroTitle), summary = cl(i.keySummary)

  // 카드·FAQ 질문에서 주제어: 조사·어미를 떼고, 흔한 말 빼고, 자주 나온 순
  const count = new Map<string, number>()
  for (const q of qs) for (let w of q.replace(/[?？!.,·()]/g, ' ').split(/\s+/)) {
    if (/(요|까|면|데|죠|니|다|지)$/.test(w)) continue
    w = w.replace(/(이에요|예요|인가요|이란|란|이나|에서|으로|로|이랑|랑|한테|께|과|와|은|는|이|가|을|를|도|의|에|만)$/, '')
    if (w.length < 2 || !/[가-힣]/.test(w) || STOP.includes(w)) continue
    count.set(w, (count.get(w) ?? 0) + 1)
  }
  const topics = [...count.keys()].sort((a, b) => count.get(b)! - count.get(a)! || b.length - a.length).slice(0, 5)

  const description = () => {
    const fa = firstSentence(answers[0] ?? '')
    let sum = summary || (fa ? `${i.brand} ${name} 안내: ${fa}` : `${i.brand} ${name} 상품을 쉽게 알려 드려요`)
    sum = sum.replace(/[.。]+$/, '') + '.'
    const t = topics.filter((w) => !sum.includes(w))
    const tail = '가입 전 약관을 꼭 확인하세요.'
    const build = (n: number) => {
      let mid = ''
      if (n > 0 && t.length) { const list = t.slice(0, n), last = list[list.length - 1]; mid = ' ' + list.join(', ') + (hasBatchim(last) ? '을' : '를') + ' 쉽게 풀었어요.' }
      return sum + mid + ' ' + tail
    }
    let out = build(3)
    for (let n = 3; n >= 0 && out.length > 110; n--) out = build(n)
    if (out.length < 80) out = out.replace(tail, '보험료는 계산하기에서 바로 확인할 수 있어요. ' + tail)
    return out
  }
  const seoTitle = () => {
    if (!hero) return base && i.brand ? `${base} | ${i.brand}` : ''
    return [`${hero} | ${base} | ${i.brand}`, `${hero} | ${i.brand}`, hero].find((c) => c.length <= 60) ?? fit(hero, 60)
  }
  const ogTitle = () => (hero && hero.length <= 40 ? hero : base ? fit(`${base} | ${i.brand}`, 40) : fit(hero, 40))
  const ogDesc = (desc: string) => { const t = summary || cl(i.heroSubtitle); return t ? fit(t.replace(/[.。]+$/, '') + '.', 80) : fit(desc, 80) }
  const productDesc = (desc: string) => {
    if (!summary) return fit(desc, 150)
    const sum = summary.replace(/[.。]+$/, '') + '.'
    const first = firstSentence(i.cards.map((c) => cl(c.answer)).filter(Boolean)[0] ?? '')
    return first && (sum + ' ' + first + '.').length <= 150 ? sum + ' ' + first + '.' : sum
  }
  const keywords = () => {
    let list = [base, cat, ...topics]
    if (list.filter(Boolean).length < 4) list = list.concat([i.brand && cat ? `${i.brand} ${cat}` : '', i.brand && base ? `${i.brand} ${base}` : ''])
    const seen = new Set<string>()
    return list.filter((w) => { if (!w || seen.has(w)) return false; seen.add(w); return w.split(/\s+/).every((p) => vis.includes(p)) }).slice(0, 6).join(', ')
  }

  const values: Partial<AutofillInput['current']> = {}
  const filled: AutofillKey[] = []
  const put = (k: AutofillKey, v: string) => { if (!i.current[k].trim() && v) { values[k] = v; filled.push(k) } }
  put('seo_title', seoTitle())
  const desc = i.current.seo_description.trim() || description()
  put('seo_description', desc)
  put('og_title', ogTitle())
  put('og_description', ogDesc(desc))
  put('schema_category', cat)
  put('schema_keywords', keywords())
  put('schema_description', productDesc(desc))
  return { values, filled }
}
