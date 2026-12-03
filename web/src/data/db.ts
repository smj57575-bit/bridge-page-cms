// 데모 저장소 — PHP 버전의 MySQL 자리. 전체 데이터를 JSON 하나로 localStorage 에 둔다
// 데이터는 브라우저마다 따로라서, 내가 바꾼 내용은 다른 사람에게 보이지 않는다
import { useSyncExternalStore } from 'react'
import { SEED } from './seed'
import type { Card, Db, Faq, Product, Review, Settings, Variant } from './types'

const KEY = 'bridge-page-cms-demo-v1'
const DRAFT_KEY = 'bridge-page-cms-draft'   // 편집 중(저장 전) 내용 — 미리보기 iframe 이 읽는다

const clone = <T,>(v: T): T => JSON.parse(JSON.stringify(v))

function load(): Db {
  try {
    const raw = localStorage.getItem(KEY)
    if (raw) {
      const db = JSON.parse(raw) as Db
      if (db.version === SEED.version) return db
    }
  } catch { /* 사생활 보호 모드 등: 처음 데이터로 */ }
  return clone(SEED)
}

let db: Db = load()
const listeners = new Set<() => void>()

function persist() {
  try { localStorage.setItem(KEY, JSON.stringify(db)) } catch { /* 저장 공간 부족 등은 무시(화면은 계속 동작) */ }
  listeners.forEach((l) => l())
}

export function subscribe(l: () => void) {
  listeners.add(l)
  const onStorage = (e: StorageEvent) => { if (e.key === KEY) { db = load(); l() } }
  window.addEventListener('storage', onStorage)
  return () => { listeners.delete(l); window.removeEventListener('storage', onStorage) }
}

/** 화면에서 데이터 읽기 — 저장하면 자동으로 다시 그려진다 */
export function useDb(): Db {
  return useSyncExternalStore(subscribe, () => db)
}

export function getDb(): Db { return db }

/** 바꾸기: 복사본을 고친 뒤 통째로 교체(불변) */
export function update(fn: (d: Db) => void) {
  const next = clone(db)
  fn(next)
  db = next
  persist()
}

export function resetDemo() {
  db = clone(SEED)
  try { localStorage.removeItem(DRAFT_KEY) } catch { /* noop */ }
  persist()
}

export const newId = (d: Db) => d.nextId++

// ---------- 조회 도우미 ----------
export const productOf = (d: Db, id: number) => d.products.find((p) => p.id === id)
export const variantsOf = (d: Db, productId: number) =>
  d.variants.filter((v) => v.product_id === productId).sort((a, b) => a.sort_order - b.sort_order || a.id - b.id)

// ---------- 편집 중 초안(미리보기용) ----------
export interface Draft { variantId: number; settings: Settings; product: Product; variant: Variant; cards: Card[]; faqs: Faq[]; reviews: Review[] }

export function writeDraft(d: Draft) {
  try { localStorage.setItem(DRAFT_KEY, JSON.stringify(d)) } catch { /* noop */ }
}
export function readDraft(variantId: number): Draft | null {
  try {
    const raw = localStorage.getItem(DRAFT_KEY)
    const d = raw ? (JSON.parse(raw) as Draft) : null
    return d && d.variantId === variantId ? d : null
  } catch { return null }
}
export const DRAFT_STORAGE_KEY = DRAFT_KEY
