// 관리자 틀 — 사이드바 메뉴, 로그인 확인, 데모 데이터 초기화 (PHP 버전 admin_header 와 같은 마크업)
import { NavLink, Navigate, Outlet, useNavigate } from 'react-router'
import { resetDemo, useDb } from '../data/db'
import { asset } from '../lib/core'
import { useStylesheet } from '../lib/head'
import { Icon, ToastProvider } from './ui'

const AUTH = 'bridge-page-cms-auth'
export const isAuthed = () => { try { return sessionStorage.getItem(AUTH) === '1' } catch { return false } }
export const setAuthed = (on: boolean) => { try { on ? sessionStorage.setItem(AUTH, '1') : sessionStorage.removeItem(AUTH) } catch { /* noop */ } }

export function AdminLayout() {
  useStylesheet('admin.css')
  const db = useDb()
  const nav = useNavigate()
  if (!isAuthed()) return <Navigate to="/admin/login" replace />
  const s = db.settings
  return (
    <ToastProvider>
      <aside className="sb" aria-label="관리자 메뉴">
        <NavLink className="sb-logo" to="/admin" end>
          <img className="sb-ci" src={asset(s.brand_logo_path)} alt={s.brand_logo_alt || s.brand_name} />
          <small>브릿지페이지 · 광고 랜딩 관리 <span className="tag" style={{ marginLeft: 4 }}>데모</span></small>
        </NavLink>
        <nav className="sb-nav">
          <NavLink to="/admin" end><Icon name="home" /><span>홈</span></NavLink>
          <NavLink to="/admin/pages"><Icon name="pages" /><span>페이지 관리</span></NavLink>
          <NavLink to="/admin/settings"><Icon name="settings" /><span>공통 설정</span></NavLink>
          <a href={import.meta.env.BASE_URL} target="_blank" rel="noopener"><Icon name="external" /><span>공개 페이지 보기</span></a>
        </nav>
        <div className="sb-foot" style={{ flexDirection: 'column', alignItems: 'stretch', gap: 10 }}>
          <button type="button" className="btn is-sm is-white" onClick={() => { if (window.confirm('데모 데이터를 처음 상태로 되돌릴까요? 이 브라우저에서 바꾼 내용이 모두 사라져요.')) { resetDemo(); nav('/admin') } }}>데모 데이터 초기화</button>
          <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
            <div className="sb-user"><span className="sb-avatar">관</span><span>관리자<small>admin</small></span></div>
            <button type="button" className="sb-logout" title="로그아웃" aria-label="로그아웃" onClick={() => { setAuthed(false); nav('/admin/login') }}><Icon name="logout" /></button>
          </div>
        </div>
      </aside>
      <main className="main" id="main"><Outlet /></main>
    </ToastProvider>
  )
}

export function PageHead({ title, desc, actions, back }: { title: string; desc?: React.ReactNode; actions?: React.ReactNode; back?: { to: string; label: string } }) {
  return (
    <header className="ph-head">
      {back && <NavLink className="ph-back" to={back.to}><Icon name="back" />{back.label}</NavLink>}
      <div className="ph-row"><div><h1>{title}</h1>{desc && <p className="ph-desc">{desc}</p>}</div>{actions && <div className="ph-actions">{actions}</div>}</div>
    </header>
  )
}
