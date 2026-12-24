import { useEffect, useState } from 'react'
import { CommandPalette } from './CommandPalette'
import { Icon } from '../components/Icon'
import { Popover } from '../components/ui'
import { Link } from '../lib/router'
import { useApp, useT } from '../lib/app'
import { api } from '../lib/api'
import { submitLogout } from '../lib/logout'

export interface Crumb {
  label: string
  to?: string
}

function useTheme() {
  const [theme, setTheme] = useState<'light' | 'dark'>(
    document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light',
  )

  useEffect(() => {
    document.documentElement.setAttribute('data-theme', theme)

    try {
      localStorage.setItem('minio.admin.theme', theme)
    } catch {
      /* storage can be unavailable */
    }
  }, [theme])

  return [theme, () => setTheme((value) => (value === 'dark' ? 'light' : 'dark'))] as const
}

export function Header({ crumbs, onMenu }: { crumbs: Crumb[]; onMenu: () => void }) {
  const { app, user, locale, locales } = useApp()
  const t = useT()
  const [theme, toggleTheme] = useTheme()

  const changeLocale = async (code: string) => {
    const body = new FormData()
    body.append('locale', code)

    await api(`${app.prefix}/locale`, { method: 'POST', body }).catch(() => null)
    window.location.reload()
  }

  const logout = () => submitLogout(app.prefix)

  return (
    <header className="header">
      <button type="button" className="nav-toggler" aria-label={t('toggle_menu')} onClick={onMenu}>
        <Icon name="menu" size={16} />
      </button>

      <nav className="crumbs" aria-label="Breadcrumb">
        <ol>
          <li>
            <Link to={app.prefix} className="crumbs__home" aria-label={app.name}>
              {app.name.slice(0, 1).toUpperCase()}
            </Link>
          </li>
          {(crumbs.length > 1 && crumbs[0].to === app.prefix ? crumbs.slice(1) : crumbs).map((crumb, index, shown) => (
            <li key={`${crumb.label}-${index}`}>
              <span className="crumbs__sep">/</span>
              {crumb.to && index < shown.length - 1 ? (
                <Link to={crumb.to}>{crumb.label}</Link>
              ) : (
                <span aria-current={index === shown.length - 1 ? 'page' : undefined}>{crumb.label}</span>
              )}
            </li>
          ))}
        </ol>
      </nav>

      <div className="header__actions">
        <CommandPalette />
        <Popover
          trigger={({ toggle }) => (
            <button type="button" className="btn btn--tertiary btn--sm" onClick={toggle}>
              <Icon name="globe" size={16} />
              <span className="header__locale">{locale.toUpperCase()}</span>
            </button>
          )}
        >
          {(close) => (
            <ul className="menu" role="menu">
              {locales.map((item) => (
                <li key={item.code}>
                  <button
                    type="button"
                    role="menuitemradio"
                    aria-checked={item.code === locale}
                    className={`menu__item${item.code === locale ? ' is-active' : ''}`}
                    onClick={() => {
                      close()
                      if (item.code !== locale) {
                        void changeLocale(item.code)
                      }
                    }}
                  >
                    {item.label}
                  </button>
                </li>
              ))}
            </ul>
          )}
        </Popover>

        <button
          type="button"
          className="icon-btn"
          aria-label="Theme"
          onClick={toggleTheme}
          title={theme === 'dark' ? 'Light' : 'Dark'}
        >
          <Icon name={theme === 'dark' ? 'sun' : 'moon'} />
        </button>

        <Popover
          trigger={({ toggle }) => (
            <button type="button" className="avatar" onClick={toggle} aria-label={user.name}>
              {user.name.slice(0, 1).toUpperCase()}
            </button>
          )}
        >
          {(close) => (
            <div className="menu">
              <div className="menu__who">
                <strong>{user.name}</strong>
                <span>{user.email}</span>
              </div>
              <Link className="menu__item" to={`${app.prefix}/profile`} onClick={close}>
                {t('profile_link')}
              </Link>
              <Link className="menu__item" to={`${app.prefix}/security`} onClick={close}>
                {t('security.title')}
              </Link>
              <button type="button" className="menu__item" onClick={logout}>
                {t('logout')}
              </button>
            </div>
          )}
        </Popover>
      </div>
    </header>
  )
}
