// 공개 랜딩 — 주소 /?product=e-cancer&stage=cancer-1 (PHP 버전과 같은 주소 규칙)
import { useMemo } from 'react'
import { Link, useSearchParams } from 'react-router'
import { useDb } from '../data/db'
import { findPage, pageMeta } from '../lib/core'
import { useHead, useStylesheet } from '../lib/head'
import { Landing } from './Landing'
import { DemoBar } from './DemoBar'

export function SitePage() {
  useStylesheet('bridge.css')
  const db = useDb()
  const [sp] = useSearchParams()
  const page = findPage(db, sp.get('product'), sp.get('stage'))
  const meta = useMemo(() => (page ? pageMeta(page) : null), [page])
  useHead(meta)
  if (!page) return <main style={{ padding: 40, textAlign: 'center' }}><p>공개된 페이지가 없어요.</p><p><Link to="/admin">관리자에서 공개하기</Link></p></main>
  return <><DemoBar /><Landing page={page} /></>
}
