// 관리자 공통 부품 — PHP 버전 app/admin_layout.php 의 field()·toggle()·repeater()·checks_panel() 과 같은 마크업 (admin.css 그대로)
import { createContext, useContext, useEffect, useState, type ReactNode } from 'react'
import icons from './icons.json'
import { checksSummary, type Check } from '../lib/core'

export function Icon({ name, size = 20 }: { name: keyof typeof icons; size?: number }) {
  return <svg className="ic" viewBox="0 0 24 24" width={size} height={size} fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" dangerouslySetInnerHTML={{ __html: icons[name] }} />
}

/** "태그::설명" → 설명 + 옅은 태그 이름 */
function Label({ text }: { text: string }) {
  if (!text.includes('::')) return <>{text}</>
  const [code, rest] = text.split('::')
  return <>{rest} <code className="tag-hint">{code}</code></>
}

export type Need = 'req' | 'ad' | 'opt' | 'none'
export function Chip({ need }: { need: Need }) {
  if (need === 'req') return <> <em>필수</em></>
  if (need === 'ad') return <> <em className="is-ad">광고 전 필수</em></>
  if (need === 'opt') return <> <i>선택</i></>
  return null
}
export const SharedChip = () => <> <span className="shared" title="같은 상품의 모든 페이지에 함께 적용돼요">상품 설정</span></>

interface FieldProps {
  id: string; label: string; value: string; onChange: (v: string) => void
  need?: Need; shared?: boolean; help?: ReactNode; placeholder?: string; max?: number; rec?: [number, number]
  textarea?: boolean; rows?: number; type?: string; readOnly?: boolean; after?: ReactNode; autofilled?: boolean
}
export function Field({ id, label, value, onChange, need = 'opt', shared, help, placeholder, max, rec, textarea, rows = 2, type = 'text', readOnly, after, autofilled }: FieldProps) {
  const len = value.length
  const [lo, hi] = rec ?? [0, max ?? 0]
  const countCls = hi && len > hi ? ' is-over' : rec && len >= lo && len <= hi && len > 0 ? ' is-good' : ''
  const common = { id, value, maxLength: max, placeholder, readOnly, 'aria-describedby': help ? id + '-help' : undefined, onChange: (e: { target: { value: string } }) => onChange(e.target.value) }
  return (
    <div className={'field ' + (need === 'req' ? 'is-req' : 'is-opt') + (autofilled ? ' is-autofilled' : '')}>
      <label className="lbl" htmlFor={id}><Label text={label} /><Chip need={need} />{shared && <SharedChip />}</label>
      {max ? <span className={'count' + countCls}>{len} / {hi || max}</span> : null}
      {textarea ? <textarea {...common} rows={rows} /> : <input {...common} type={type} />}
      {help ? <p className="help" id={id + '-help'}>{help}</p> : null}
      {after}
    </div>
  )
}

export function Toggle({ id, label, on, onChange, help, shared }: { id: string; label: string; on: boolean; onChange: (v: boolean) => void; help?: ReactNode; shared?: boolean }) {
  return (
    <div className="switch-row">
      <div><label className="lbl" htmlFor={id}><Label text={label} />{shared && <SharedChip />}</label>{help && <p className="help">{help}</p>}</div>
      <label className="switch"><input type="checkbox" role="switch" id={id} checked={on} onChange={(e) => onChange(e.target.checked)} /><span className="track"><span className="thumb" /></span></label>
    </div>
  )
}

export function Switch({ on, onChange, label }: { on: boolean; onChange: (v: boolean) => void; label: string }) {
  return <label className="switch is-sm"><input type="checkbox" role="switch" aria-label={label} checked={on} onChange={(e) => onChange(e.target.checked)} /><span className="track"><span className="thumb" /></span></label>
}

/** 반복 입력(카드·FAQ·후기·광고 문구): 추가·삭제·순서 이동 */
export interface RpField<T> { key: keyof T & string; label: string; textarea?: boolean; max: number; help?: string; need?: Need }
export function Repeater<T extends Record<string, string>>({ rows, onChange, fields, max, addLabel, itemLabel, blank }: { rows: T[]; onChange: (r: T[]) => void; fields: RpField<T>[]; max: number; addLabel: string; itemLabel: string; blank: T }) {
  const set = (i: number, k: keyof T, v: string) => onChange(rows.map((r, j) => (j === i ? { ...r, [k]: v } : r)))
  const move = (i: number, d: number) => { const n = [...rows]; const j = i + d; if (j < 0 || j >= n.length) return; [n[i], n[j]] = [n[j], n[i]]; onChange(n) }
  return (
    <div className="rp">
      <div className="rp-rows">
        {rows.map((r, i) => (
          <div className="rp-row" key={i}>
            <div className="rp-head"><span className="rp-num">{itemLabel} <b>{i + 1}</b></span><span className="rp-tools">
              <button type="button" className="icon-btn" aria-label="위로 이동" onClick={() => move(i, -1)}>↑</button>
              <button type="button" className="icon-btn" aria-label="아래로 이동" onClick={() => move(i, 1)}>↓</button>
              <button type="button" className="icon-btn is-danger" onClick={() => onChange(rows.filter((_, j) => j !== i))}>삭제</button>
            </span></div>
            {fields.map((f) => (
              <label key={f.key} className={'field' + (f.need === 'req' ? ' is-req' : '')}>
                <span className="lbl">{f.label}<Chip need={f.need ?? 'none'} /></span>
                <span className="count">{(r[f.key] ?? '').length} / {f.max}</span>
                {f.textarea ? <textarea rows={3} maxLength={f.max} value={r[f.key] ?? ''} onChange={(e) => set(i, f.key, e.target.value)} />
                  : <input maxLength={f.max} value={r[f.key] ?? ''} onChange={(e) => set(i, f.key, e.target.value)} />}
                {f.help && <span className="help">{f.help}</span>}
              </label>
            ))}
          </div>
        ))}
      </div>
      <button type="button" className="add-row" disabled={rows.length >= max} onClick={() => onChange([...rows, { ...blank }])}><Icon name="plus" />{addLabel} <span className="add-row-count">({rows.length} / {max})</span></button>
    </div>
  )
}

export const Pill = ({ live, on = '게시 중', off = '비공개' }: { live: boolean; on?: string; off?: string }) => <span className={'pill ' + (live ? 'is-live' : 'is-off')}><i />{live ? on : off}</span>

export function ChecksPanel({ checks, compact = false, onJump }: { checks: Check[]; compact?: boolean; onJump?: (id: string) => void }) {
  const sum = checksSummary(checks)
  const icon = { ok: 'check', warn: 'info', error: 'alert' } as const
  const groups = [...new Set(checks.map((c) => c.group))]
  const order = { error: 0, warn: 1, ok: 2 }
  return (
    <div className="ck">
      <div className={'ck-head is-' + sum.tone}><div className="ck-score" style={{ ['--p' as string]: sum.score }}><span>{sum.score}</span></div>
        <div><b>{sum.label}</b><small>통과 {sum.ok} · 권장 {sum.warn} · 필수 {sum.error}</small></div></div>
      {!compact && groups.map((g) => (
        <div className="ck-group" key={g}><span className="ck-gname">{g}</span><ul>
          {checks.filter((c) => c.group === g).sort((a, b) => order[a.level] - order[b.level]).map((c, i) => (
            <li key={i} className={'is-' + c.level}><Icon name={icon[c.level]} /><div>
              <span>{c.field && c.level !== 'ok' && onJump ? <a href={'#' + c.field} onClick={(e) => { e.preventDefault(); onJump(c.field) }}>{c.title}</a> : c.title}</span>
              {c.detail && <small>{c.detail}</small>}
            </div></li>
          ))}
        </ul></div>
      ))}
    </div>
  )
}

// ---------- 알림(토스트) ----------
const ToastCtx = createContext<(msg: string, type?: 'success' | 'error') => void>(() => {})
export const useToast = () => useContext(ToastCtx)
export function ToastProvider({ children }: { children: ReactNode }) {
  const [t, setT] = useState<{ msg: string; type: 'success' | 'error'; k: number } | null>(null)
  useEffect(() => { if (!t) return; const h = setTimeout(() => setT(null), t.type === 'error' ? 8000 : 3000); return () => clearTimeout(h) }, [t])
  return (
    <ToastCtx.Provider value={(msg, type = 'success') => setT({ msg, type, k: Date.now() })}>
      {children}
      {t && <div key={t.k} className={'toast is-' + t.type} role="status" onClick={() => setT(null)}><Icon name={t.type === 'error' ? 'alert' : 'check'} /><span>{t.msg}</span></div>}
    </ToastCtx.Provider>
  )
}
