import { useState, type ReactNode } from 'react'
import { Icon } from '../components/Icon'
import { Link, useRouter } from '../lib/router'
import { useApp, useT } from '../lib/app'
import { submitLogout } from '../lib/logout'
import type { NavItem } from '../lib/types'

function isActive(item: NavItem, path: string, base: string): boolean {
  if (item.children.some((child) => isActive(child, path, base))) {
    return true
  }

  if (!item.to) {
    return false
  }

  // The dashboard (the shell root) only matches itself.
  return item.to === base ? path === base || path === `${base}/` : path === item.to || path.startsWith(`${item.to}/`)
}

function NavLink({ item, active }: { item: NavItem; active: boolean }) {
  const inner = (
    <>
      <Icon name={item.icon} size={16} />
      <span className="nav__label">{item.label}</span>
      {item.href ? <Icon name="external" size={12} className="nav__ext" /> : null}
    </>
  )

  return item.to ? (
    <Link to={item.to} className={`nav__link${active ? ' is-active' : ''}`} aria-current={active ? 'page' : undefined}>
      {inner}
    </Link>
  ) : (
    <a href={item.href ?? '#'} className="nav__link">
      {inner}
    </a>
  )
}

function NavNode({ item, path, base, depth = 0 }: { item: NavItem; path: string; base: string; depth?: number }) {
  const active = isActive(item, path, base)
  const [open, setOpen] = useState(active)

  if (item.children.length === 0) {
    return (
      <li className="nav__item" style={{ '--depth': depth } as React.CSSProperties}>
        <NavLink item={item} active={active} />
      </li>
    )
  }

  return (
    <li className="nav__item">
      <button
        type="button"
        className={`nav__link nav__link--group${active ? ' is-active' : ''}`}
        aria-expanded={open}
        onClick={() => setOpen(!open)}
      >
        <Icon name={item.icon} size={16} />
        <span className="nav__label">{item.label}</span>
        <Icon name="chevron-down" size={14} className={`nav__chev${open ? ' is-open' : ''}`} />
      </button>
      {open ? (
        <ul className="nav__sub">
          {item.children.map((child, index) => (
            <NavNode key={`${child.label}-${index}`} item={child} path={path} base={base} depth={depth + 1} />
          ))}
        </ul>
      ) : null}
    </li>
  )
}

function NavSection({ label, children }: { label: string; children: ReactNode }) {
  const [collapsed, setCollapsed] = useState(false)

  return (
    <div className={`nav__section${collapsed ? ' is-collapsed' : ''}`}>
      <button type="button" className="nav__heading" aria-expanded={!collapsed} onClick={() => setCollapsed(!collapsed)}>
        <span>{label}</span>
        <Icon name="chevron-up" size={14} />
      </button>
      {children}
    </div>
  )
}

export function Sidebar({ open, onToggle }: { open: boolean; onToggle: () => void }) {
  const { app, navigation } = useApp()
  const t = useT()
  const { path } = useRouter()
  const base = app.prefix
  const closeOnMobile = () => {
    if (window.matchMedia('(max-width: 1024px)').matches && open) {
      onToggle()
    }
  }

  return (
    <>
      {open ? <div className="sidebar-scrim" onClick={onToggle} /> : null}
      <aside className="sidebar" id="admin-sidebar" aria-label="Main" aria-hidden={!open}>
        <div className="sidebar__top">
          <button type="button" className="nav-toggler" aria-label={t('toggle_menu')} onClick={onToggle}>
            <Icon name="chevron-left" size={14} />
          </button>
        </div>
        <nav className="sidebar__nav" onClick={(event) => (event.target as HTMLElement).closest('a') && closeOnMobile()}>
          {navigation.map((section) => (
            <NavSection key={section.label} label={section.label}>
              <ul className="nav">
                {section.items.map((item, index) => (
                  <NavNode key={`${item.label}-${index}`} item={item} path={path} base={base} />
                ))}
              </ul>
            </NavSection>
          ))}
        </nav>
        <div className="sidebar__foot">
          <button type="button" className="icon-btn" aria-label={t('logout')} title={t('logout')} onClick={() => submitLogout(base)}>
            <Icon name="logout" size={18} />
          </button>
        </div>
      </aside>
    </>
  )
}
