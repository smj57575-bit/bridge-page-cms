// 관리자 미리보기 (iframe 안) — 저장 전 초안을 읽어서 바로 그린다. 편집 화면이 초안을 바꾸면 storage 이벤트로 다시 그림
import { useEffect, useState } from 'react'
import { useParams } from 'react-router'
import { DRAFT_STORAGE_KEY, readDraft, useDb } from '../data/db'
import { buildPage, findPage } from '../lib/core'
import { useStylesheet } from '../lib/head'
import { Landing } from './Landing'

export function PreviewPage() {
  useStylesheet('bridge.css')
  const id = Number(useParams().id)
  const db = useDb()
  const [draft, setDraft] = useState(() => readDraft(id))
  useEffect(() => {
    const on = (e: StorageEvent) => { if (e.key === DRAFT_STORAGE_KEY) setDraft(readDraft(id)) }
    window.addEventListener('storage', on); return () => window.removeEventListener('storage', on)
  }, [id])
  const v = db.variants.find((x) => x.id === id)
  const p = v && db.products.find((x) => x.id === v.product_id)
  const page = draft ? buildPage(draft.settings, draft.product, draft.variant, draft.cards, draft.faqs, draft.reviews)
    : v && p ? findPage(db, p.slug, v.slug, true) : null
  if (!page) return <p style={{ padding: 20 }}>미리볼 페이지가 없어요.</p>
  return <Landing page={page} preview />
}
