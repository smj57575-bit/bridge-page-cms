// 데모 안내 띠 — 공개 랜딩 맨 아래 오른쪽에 작게: 관리자로 가는 길 + 다른 페이지 바로가기
import { Link } from 'react-router'
import { useDb } from '../data/db'

export function DemoBar() {
  const db = useDb()
  const pages = db.variants.filter((v) => v.is_active && db.products.find((p) => p.id === v.product_id)?.is_active)
  return (
    <div style={{ position: 'fixed', left: 16, bottom: 16, zIndex: 50, display: 'flex', gap: 6, alignItems: 'center', flexWrap: 'wrap', maxWidth: 'calc(100vw - 140px)', padding: '8px 10px', borderRadius: 12, background: 'rgba(25,31,40,.92)', color: '#fff', font: '600 12px/1.4 system-ui, sans-serif', boxShadow: '0 6px 20px rgba(0,0,0,.2)' }}>
      <span style={{ padding: '2px 7px', borderRadius: 6, background: '#FA6600' }}>데모</span>
      {pages.map((v) => {
        const p = db.products.find((x) => x.id === v.product_id)!
        return <Link key={v.id} to={`/?product=${p.slug}&stage=${v.slug}`} style={{ color: '#fff', opacity: 0.85 }}>{v.label || v.slug}</Link>
      })}
      <Link to="/admin" style={{ color: '#FFB27A' }}>관리자 →</Link>
    </div>
  )
}
