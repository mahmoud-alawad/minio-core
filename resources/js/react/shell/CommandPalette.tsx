import { useEffect, useRef, useState } from 'react'
import { api } from '../lib/api'
import { useApp, useT } from '../lib/app'
import { useRouter } from '../lib/router'
import { Icon } from '../components/Icon'

interface Group {
  key: string
  items: { label: string; hint: string; url: string }[]
}

/** Cmd/Ctrl+K global search across pages, media, menus and forms. */
export function CommandPalette() {
  const { app } = useApp()
  const t = useT()
  const { navigate } = useRouter()
  const [open, setOpen] = useState(false)
  const [query, setQuery] = useState('')
  const [groups, setGroups] = useState<Group[]>([])
  const [active, setActive] = useState(0)
  const input = useRef<HTMLInputElement>(null)

  const flat = groups.flatMap((group) => group.items)

  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault()
        setOpen((value) => !value)
      } else if (event.key === 'Escape') {
        setOpen(false)
      }
    }

    window.addEventListener('keydown', onKey)

    return () => window.removeEventListener('keydown', onKey)
  }, [])

  useEffect(() => {
    if (open) {
      input.current?.focus()
    } else {
      setQuery('')
      setGroups([])
    }
  }, [open])

  useEffect(() => {
    if (query.trim().length < 2) {
      setGroups([])

      return
    }

    const controller = new AbortController()
    const timer = window.setTimeout(() => {
      api<{ groups: Group[] }>(`${app.prefix}/search?q=${encodeURIComponent(query.trim())}`, { signal: controller.signal })
        .then((result) => {
          setGroups(result.groups)
          setActive(0)
        })
        .catch(() => undefined)
    }, 200)

    return () => {
      window.clearTimeout(timer)
      controller.abort()
    }
  }, [query, app.prefix])

  const go = (url: string) => {
    setOpen(false)
    navigate(url)
  }

  const onInputKey = (event: React.KeyboardEvent) => {
    if (event.key === 'ArrowDown') {
      event.preventDefault()
      setActive((value) => Math.min(value + 1, flat.length - 1))
    } else if (event.key === 'ArrowUp') {
      event.preventDefault()
      setActive((value) => Math.max(value - 1, 0))
    } else if (event.key === 'Enter' && flat[active]) {
      go(flat[active].url)
    }
  }

  let index = -1

  return (
    <>
      <button type="button" className="btn btn--tertiary btn--sm" title={t('search.hint')} aria-label={t('search.hint')} onClick={() => setOpen(true)}>
        <Icon name="search" size={16} />
      </button>

      {open ? (
        <div className="palette" role="dialog" aria-modal="true" aria-label={t('search.hint')} onMouseDown={(event) => event.target === event.currentTarget && setOpen(false)}>
          <div className="palette__box">
            <input ref={input} className="palette__input" value={query} placeholder={t('search.placeholder')} onChange={(event) => setQuery(event.target.value)} onKeyDown={onInputKey} />
            <div className="palette__results">
              {query.trim().length >= 2 && flat.length === 0 ? <p className="palette__empty">{t('search.empty')}</p> : null}
              {groups.map((group) => (
                <div key={group.key}>
                  <div className="palette__group">{t(`search.groups.${group.key}`)}</div>
                  {group.items.map((item) => {
                    index += 1
                    const position = index

                    return (
                      <button key={item.url} type="button" className={`palette__item${position === active ? ' is-active' : ''}`} onMouseEnter={() => setActive(position)} onClick={() => go(item.url)}>
                        <span>{item.label}</span>
                        <span className="palette__hint">{item.hint}</span>
                      </button>
                    )
                  })}
                </div>
              ))}
            </div>
          </div>
        </div>
      ) : null}
    </>
  )
}
