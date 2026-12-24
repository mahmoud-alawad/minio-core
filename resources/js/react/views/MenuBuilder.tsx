import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import type { DragEvent, KeyboardEvent, ReactNode } from 'react'
import { api, ApiError } from '../lib/api'
import { useApp, useT } from '../lib/app'
import { useToast } from '../lib/toast'
import { Icon } from '../components/Icon'
import { Badge, Button, ConfirmDialog, Spinner } from '../components/ui'
import { Layout } from '../shell/Layout'
import {
  allIds,
  canIndent,
  countItems,
  findNode,
  flatten,
  idsWithChildren,
  canOutdent,
  indent,
  previousSiblingId,
  isWithin,
  moveNode,
  outdent,
  removeItem,
  replaceItem,
  shift,
} from './menuTree'
import type { DropPosition, MenuItemData } from './menuTree'

interface ItemType {
  key: string
  label: string
  items: { id: number; title: string; url: string | null; published?: boolean }[]
}

interface ManageData {
  menu: { id: number; name: string; slug: string; location: string | null }
  itemTypes: ItemType[]
  locales: string[]
  locale: string
  items: MenuItemData[]
}

type SaveState = 'idle' | 'saving' | 'saved' | 'error'

const TYPE_ICONS: Record<string, string> = { page: 'file-text', url: 'link' }

function typeIcon(type: string): string {
  return TYPE_ICONS[type] ?? 'document'
}

export function MenuBuilder({ id }: { id: string }) {
  const { app } = useApp()
  const t = useT()
  const toast = useToast()
  const [data, setData] = useState<ManageData | null>(null)
  const [items, setItems] = useState<MenuItemData[]>([])
  const [editing, setEditing] = useState<number | null>(null)
  const [collapsed, setCollapsed] = useState<Set<number>>(new Set())
  const [removing, setRemoving] = useState<MenuItemData | null>(null)
  const [saveState, setSaveState] = useState<SaveState>('idle')
  const [settingsOpen, setSettingsOpen] = useState(false)
  const [dragId, setDragId] = useState<number | null>(null)
  const [drop, setDrop] = useState<{ id: number; position: DropPosition } | null>(null)
  const savedTimer = useRef<number | undefined>(undefined)

  const load = useCallback(() => {
    return api<ManageData>(`${app.prefix}/menus/${id}/manage`).then((response) => {
      setData(response)
      setItems(response.items)
    })
  }, [app.prefix, id])

  useEffect(() => {
    void load()
  }, [load])

  useEffect(() => () => window.clearTimeout(savedTimer.current), [])

  const fail = (reason: unknown) => {
    setSaveState('error')
    toast.error(reason instanceof ApiError ? (Object.values(reason.errors)[0]?.[0] ?? reason.message) : t('actions.error'))
  }

  const markSaved = () => {
    setSaveState('saved')
    window.clearTimeout(savedTimer.current)
    savedTimer.current = window.setTimeout(() => setSaveState('idle'), 2500)
  }

  const persistOrder = async (next: MenuItemData[]) => {
    setItems(next)
    setSaveState('saving')

    try {
      await api(`${app.prefix}/menus/reorder`, { method: 'POST', body: { items: flatten(next) } })
      markSaved()
    } catch (reason) {
      fail(reason)
      void load()
    }
  }

  const addOne = async (body: Record<string, unknown>): Promise<MenuItemData | null> => {
    try {
      const result = await api<{ item: MenuItemData }>(`${app.prefix}/menus/items`, { method: 'POST', body: { menu_id: Number(id), ...body } })

      setItems((current) => [...current, result.item])

      return result.item
    } catch (reason) {
      fail(reason)

      return null
    }
  }

  const addMany = async (bodies: Record<string, unknown>[]) => {
    setSaveState('saving')
    let added = 0

    for (const body of bodies) {
      if (await addOne(body)) {
        added++
      }
    }

    if (added > 0) {
      markSaved()
      toast.success(t('menus.builder.added', { count: added }))
    }
  }

  const confirmRemove = async () => {
    if (!removing) {
      return
    }

    try {
      await api(`${app.prefix}/menus/items/${removing.id}`, { method: 'DELETE' })
      setItems((current) => removeItem(current, removing.id))
      setEditing((current) => (current === removing.id ? null : current))
    } catch (reason) {
      fail(reason)
    } finally {
      setRemoving(null)
    }
  }

  // ---- drag and drop ------------------------------------------------------

  const dropPositionFor = (event: DragEvent<HTMLElement>, target: MenuItemData): DropPosition => {
    const box = event.currentTarget.getBoundingClientRect()
    const ratio = (event.clientY - box.top) / Math.max(box.height, 1)

    if (ratio < 0.28) {
      return 'before'
    }

    if (ratio > 0.72) {
      return target.children.length > 0 && !collapsed.has(target.id) ? 'first-child' : 'after'
    }

    return 'inside'
  }

  const handleDragOver = (event: DragEvent<HTMLElement>, target: MenuItemData) => {
    if (dragId === null) {
      return
    }

    const dragged = findNode(items, dragId)

    if (!dragged || isWithin(dragged, target.id)) {
      setDrop(null)

      return
    }

    event.preventDefault()
    event.dataTransfer.dropEffect = 'move'

    const position = dropPositionFor(event, target)

    setDrop((current) => (current?.id === target.id && current.position === position ? current : { id: target.id, position }))
  }

  const finishDrop = () => {
    if (dragId !== null && drop) {
      const next = moveNode(items, dragId, drop.id, drop.position)

      if (next) {
        if (drop.position === 'inside' || drop.position === 'first-child') {
          setCollapsed((current) => {
            const copy = new Set(current)

            copy.delete(drop.id)

            return copy
          })
        }

        void persistOrder(next)
      }
    }

    setDragId(null)
    setDrop(null)
  }

  const handleDrop = (event: DragEvent<HTMLElement>) => {
    event.preventDefault()
    finishDrop()
  }

  const indentItem = (itemId: number) => {
    const parent = previousSiblingId(items, itemId)

    if (parent === null) {
      return
    }

    setCollapsed((current) => {
      const copy = new Set(current)

      copy.delete(parent)

      return copy
    })
    void persistOrder(indent(items, itemId))
  }

  const outdentItem = (itemId: number) => {
    if (canOutdent(items, itemId)) {
      void persistOrder(outdent(items, itemId))
    }
  }

  const handleKeyDown = (event: KeyboardEvent<HTMLElement>, item: MenuItemData) => {
    const target = event.target as HTMLElement

    if (!event.altKey || target.closest('input, textarea, select')) {
      return
    }

    const rtl = getComputedStyle(event.currentTarget).direction === 'rtl'
    const deeper = rtl ? 'ArrowLeft' : 'ArrowRight'
    const shallower = rtl ? 'ArrowRight' : 'ArrowLeft'

    if (event.key === deeper) {
      indentItem(item.id)
    } else if (event.key === shallower) {
      outdentItem(item.id)
    } else if (event.key === 'ArrowUp') {
      void persistOrder(shift(items, item.id, -1))
    } else if (event.key === 'ArrowDown') {
      void persistOrder(shift(items, item.id, 1))
    } else {
      return
    }

    event.preventDefault()
  }

  const endDrag = () => {
    setDragId(null)
    setDrop(null)
  }

  // ---- view state ---------------------------------------------------------

  const toggleCollapsed = (itemId: number) =>
    setCollapsed((current) => {
      const copy = new Set(current)

      if (copy.has(itemId)) {
        copy.delete(itemId)
      } else {
        copy.add(itemId)
      }

      return copy
    })

  const parents = useMemo(() => idsWithChildren(items), [items])
  const total = useMemo(() => countItems(items), [items])
  const linked = useMemo(() => {
    const keys = new Set<string>()

    allIds(items).forEach((itemId) => {
      const node = findNode(items, itemId)

      if (node?.item_id) {
        keys.add(`${node.type}:${node.item_id}`)
      }
    })

    return keys
  }, [items])

  const crumbs = [
    { label: t('dashboard'), to: app.prefix },
    { label: t('menus.title'), to: `${app.prefix}/menus` },
    { label: data?.menu.name ?? '…' },
  ]

  const renderItem = (item: MenuItemData, depth: number): ReactNode => {
    const open = editing === item.id
    const isCollapsed = collapsed.has(item.id)
    const hasChildren = item.children.length > 0
    const targeted = drop?.id === item.id ? ` drop--${drop.position}` : ''
    const subtitle = item.type === 'url' ? item.url : (data?.itemTypes.find((candidate) => candidate.key === item.type)?.items.find((entry) => entry.id === item.item_id)?.title ?? null)

    return (
      <li key={item.id} className="menu-node">
        <div
          className={`menu-item${open ? ' is-open' : ''}${dragId === item.id ? ' is-dragging' : ''}${item.is_active ? '' : ' is-inactive'}${targeted}`}
          onDragOver={(event) => handleDragOver(event, item)}
          onDrop={handleDrop}
          onKeyDown={(event) => handleKeyDown(event, item)}
        >
          <div className="menu-item__row">
            <span
              className="menu-item__grip"
              role="presentation"
              draggable
              title={t('menus.builder.drag_handle')}
              onDragStart={(event) => {
                event.dataTransfer.effectAllowed = 'move'
                event.dataTransfer.setData('text/plain', String(item.id))

                const row = event.currentTarget.closest('.menu-item')

                if (row) {
                  event.dataTransfer.setDragImage(row, 16, 16)
                }

                setDragId(item.id)
              }}
              onDragEnd={endDrag}
            >
              <Icon name="grip" size={16} />
            </span>

            {hasChildren ? (
              <button
                type="button"
                className="icon-btn icon-btn--sm"
                aria-expanded={!isCollapsed}
                aria-label={isCollapsed ? t('menus.builder.expand') : t('menus.builder.collapse')}
                onClick={() => toggleCollapsed(item.id)}
              >
                <Icon name={isCollapsed ? 'chevron' : 'chevron-down'} size={16} className={isCollapsed ? 'flip' : undefined} />
              </button>
            ) : (
              <span className="menu-item__spacer" aria-hidden="true" />
            )}

            <span className="menu-item__icon" aria-hidden="true">
              <Icon name={typeIcon(item.type)} size={16} />
            </span>

            <button type="button" className="menu-item__main" aria-expanded={open} onClick={() => setEditing(open ? null : item.id)}>
              <span className="menu-item__title">{item.label || '#'}</span>
              {subtitle ? <span className="menu-item__sub">{subtitle}</span> : null}
            </button>

            {hasChildren ? <span className="menu-item__count">{item.children.length}</span> : null}
            {item.is_active ? null : <Badge tone="warning">{t('menus.builder.inactive')}</Badge>}
            {item.target === '_blank' ? <Icon name="external" size={14} className="menu-item__flag" /> : null}

            <div className="menu-item__actions">
              <button type="button" className="icon-btn icon-btn--sm" aria-label={t('menus.builder.move_up')} onClick={() => void persistOrder(shift(items, item.id, -1))}>
                <Icon name="arrow-up" size={15} />
              </button>
              <button type="button" className="icon-btn icon-btn--sm" aria-label={t('menus.builder.move_down')} onClick={() => void persistOrder(shift(items, item.id, 1))}>
                <Icon name="arrow-down" size={15} />
              </button>
              <button
                type="button"
                className="icon-btn icon-btn--sm"
                aria-label={t('menus.builder.indent')}
                title={t('menus.builder.indent')}
                disabled={!canIndent(items, item.id)}
                onClick={() => indentItem(item.id)}
              >
                <Icon name="indent" size={15} className="flip-rtl" />
              </button>
              <button
                type="button"
                className="icon-btn icon-btn--sm"
                aria-label={t('menus.builder.outdent')}
                title={t('menus.builder.outdent')}
                disabled={depth === 0}
                onClick={() => outdentItem(item.id)}
              >
                <Icon name="outdent" size={15} className="flip-rtl" />
              </button>
              <button type="button" className="icon-btn icon-btn--sm icon-btn--danger" aria-label={t('menus.builder.delete_item')} onClick={() => setRemoving(item)}>
                <Icon name="trash" size={15} />
              </button>
            </div>
          </div>

          {open && data ? (
            <ItemEditor
              item={item}
              data={data}
              onClose={() => setEditing(null)}
              onSaved={(saved) => {
                setItems((current) => replaceItem(current, saved))
                setEditing(null)
                markSaved()
                toast.success(t('menus.builder.saved'))
              }}
              onError={fail}
            />
          ) : null}
        </div>

        {hasChildren && !isCollapsed ? <ul className="menu-tree menu-tree--nested">{item.children.map((child) => renderItem(child, depth + 1))}</ul> : null}
      </li>
    )
  }

  return (
    <Layout crumbs={crumbs}>
      <div className="page">
        <div className="page__head">
          <div>
            <h1 className="page__title">{data?.menu.name ?? ''}</h1>
            <p className="page__lead">
              <code className="chip">{data?.menu.slug}</code>
              {data?.menu.location ? <Badge>{data.menu.location}</Badge> : null}
            </p>
          </div>
          <div className="page__actions">
            <SaveStatus state={saveState} />
            <Button variant="secondary" icon="cog" aria-expanded={settingsOpen} onClick={() => setSettingsOpen(!settingsOpen)}>
              {t('menus.builder.settings')}
            </Button>
          </div>
        </div>

        {!data ? (
          <Spinner />
        ) : (
          <>
            {settingsOpen ? (
              <MenuSettings
                id={id}
                onClose={() => setSettingsOpen(false)}
                onSaved={() => {
                  setSettingsOpen(false)
                  markSaved()
                  toast.success(t('menus.builder.saved'))
                  void load()
                }}
              />
            ) : null}

            <div className="doc__layout">
              <div className="card menu-board">
                <div className="menu-board__head">
                  <div>
                    <h2 className="menu-board__title">{t('menus.builder.structure')}</h2>
                    <p className="muted">{total === 0 ? t('menus.builder.no_items') : t('menus.builder.drag_hint')}</p>
                  </div>
                  {parents.length > 0 ? (
                    <div className="menu-board__tools">
                      <Button variant="tertiary" size="sm" icon="chevrons-down" onClick={() => setCollapsed(new Set())}>
                        {t('menus.builder.expand_all')}
                      </Button>
                      <Button variant="tertiary" size="sm" icon="chevrons-up" onClick={() => setCollapsed(new Set(parents))}>
                        {t('menus.builder.collapse_all')}
                      </Button>
                    </div>
                  ) : null}
                </div>

                {total === 0 ? (
                  <div className="menu-empty">
                    <Icon name="list" size={28} />
                    <p>{t('menus.builder.empty_hint')}</p>
                  </div>
                ) : (
                  <ul className="menu-tree">{items.map((item) => renderItem(item, 0))}</ul>
                )}
              </div>

              <aside className="doc__side">
                <AddPanel data={data} linked={linked} onAdd={(bodies) => void addMany(bodies)} />
              </aside>
            </div>
          </>
        )}
      </div>

      <ConfirmDialog
        open={removing !== null}
        title={t('menus.builder.delete_item')}
        message={removing && removing.children.length > 0 ? t('menus.builder.confirm_delete_children') : t('menus.confirm_delete')}
        confirmLabel={t('actions.delete')}
        cancelLabel={t('actions.cancel')}
        onConfirm={() => void confirmRemove()}
        onCancel={() => setRemoving(null)}
      />
    </Layout>
  )
}

function SaveStatus({ state }: { state: SaveState }) {
  const t = useT()

  if (state === 'idle') {
    return null
  }

  return (
    <span className={`save-status save-status--${state}`} role="status" aria-live="polite">
      {state === 'saving' ? <span className="spinner" aria-hidden="true" /> : <Icon name={state === 'saved' ? 'check' : 'alert'} size={14} />}
      {state === 'saving' ? t('menus.builder.saving') : state === 'saved' ? t('menus.builder.saved') : t('actions.error')}
    </span>
  )
}

/** Adds registered content (pages…) in bulk, or a custom link. */
function AddPanel({ data, linked, onAdd }: { data: ManageData; linked: Set<string>; onAdd: (bodies: Record<string, unknown>[]) => void }) {
  const t = useT()
  const [tab, setTab] = useState<string>(data.itemTypes[0]?.key ?? 'url')
  const [filter, setFilter] = useState('')
  const [picked, setPicked] = useState<Set<number>>(new Set())
  const [label, setLabel] = useState('')
  const [url, setUrl] = useState('')

  const tabs = [...data.itemTypes.map((type) => ({ key: type.key, label: type.label })), { key: 'url', label: t('menus.builder.url_type') }]
  const type = data.itemTypes.find((candidate) => candidate.key === tab)
  const visible = (type?.items ?? []).filter((entry) => entry.title.toLowerCase().includes(filter.toLowerCase()))
  const selectable = visible
  const allPicked = selectable.length > 0 && selectable.every((entry) => picked.has(entry.id))

  const switchTab = (key: string) => {
    setTab(key)
    setFilter('')
    setPicked(new Set())
  }

  const toggle = (entryId: number) =>
    setPicked((current) => {
      const copy = new Set(current)

      if (copy.has(entryId)) {
        copy.delete(entryId)
      } else {
        copy.add(entryId)
      }

      return copy
    })

  const submitPicked = () => {
    const bodies = (type?.items ?? []).filter((entry) => picked.has(entry.id)).map((entry) => ({ label: entry.title, type: tab, item_id: entry.id }))

    setPicked(new Set())
    onAdd(bodies)
  }

  return (
    <section className="card add-panel">
      <h2 className="menu-board__title">{t('menus.builder.add_items')}</h2>

      <div className="segmented" role="tablist">
        {tabs.map((entry) => (
          <button key={entry.key} type="button" role="tab" aria-selected={entry.key === tab} className={`segmented__item${entry.key === tab ? ' is-active' : ''}`} onClick={() => switchTab(entry.key)}>
            <Icon name={typeIcon(entry.key)} size={14} />
            {entry.label}
          </button>
        ))}
      </div>

      {tab === 'url' ? (
        <form
          className="add-panel__body"
          onSubmit={(event) => {
            event.preventDefault()
            onAdd([{ label, type: 'url', url }])
            setLabel('')
            setUrl('')
          }}
        >
          <div className="field">
            <label className="field__label">{t('menus.builder.label')}</label>
            <input className="input" value={label} onChange={(event) => setLabel(event.target.value)} />
          </div>
          <div className="field">
            <label className="field__label">{t('menus.builder.url')}</label>
            <input className="input" placeholder="https://" inputMode="url" value={url} onChange={(event) => setUrl(event.target.value)} />
          </div>
          <Button type="submit" variant="secondary" icon="plus" disabled={!label || !url}>
            {t('menus.builder.add_to_menu')}
          </Button>
        </form>
      ) : (
        <div className="add-panel__body">
          <input className="input" type="search" placeholder={t('menus.builder.search_placeholder', { type: type?.label ?? '' })} value={filter} onChange={(event) => setFilter(event.target.value)} />

          {selectable.length > 0 ? (
            <label className="choice add-panel__all">
              <input type="checkbox" checked={allPicked} onChange={() => setPicked(allPicked ? new Set() : new Set(selectable.map((entry) => entry.id)))} />
              <span>{t('menus.builder.select_all')}</span>
            </label>
          ) : null}

          <ul className="picklist">
            {visible.length === 0 ? <li className="muted picklist__empty">{t('menus.builder.no_results')}</li> : null}
            {visible.map((entry) => {
              const added = linked.has(`${tab}:${entry.id}`)

              return (
                <li key={entry.id}>
                  <label className={`picklist__row${added ? ' is-added' : ''}`}>
                    <input type="checkbox" checked={picked.has(entry.id)} onChange={() => toggle(entry.id)} />
                    <span className="picklist__label">{entry.title}</span>
                    {entry.published === false ? <Badge tone="warning">{t('menus.builder.draft')}</Badge> : null}
                    {added ? <span title={t('menus.builder.already_in_menu')}><Icon name="check" size={14} /></span> : null}
                  </label>
                </li>
              )
            })}
          </ul>

          <Button icon="plus" disabled={picked.size === 0} onClick={submitPicked}>
            {picked.size > 0 ? t('menus.builder.add_selected', { count: picked.size }) : t('menus.builder.add_to_menu')}
          </Button>
        </div>
      )}
    </section>
  )
}

interface SettingsForm {
  fields: { name: string; options?: { value: string; label: string }[] }[]
  values: { name: Record<string, string>; slug: string; location: string | null }
  locales: string[]
}

/** Name, slug and location of the menu, edited in place. */
function MenuSettings({ id, onClose, onSaved }: { id: string; onClose: () => void; onSaved: () => void }) {
  const { app } = useApp()
  const t = useT()
  const [form, setForm] = useState<SettingsForm | null>(null)
  const [names, setNames] = useState<Record<string, string>>({})
  const [slug, setSlug] = useState('')
  const [location, setLocation] = useState('')
  const [errors, setErrors] = useState<Record<string, string[]>>({})
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    api<SettingsForm>(`${app.prefix}/menus/${id}/settings`).then((response) => {
      setForm(response)
      setNames(response.values.name ?? {})
      setSlug(response.values.slug ?? '')
      setLocation(response.values.location ?? '')
    })
  }, [app.prefix, id])

  const locations = form?.fields.find((field) => field.name === 'location')?.options ?? []

  const save = async () => {
    setSaving(true)
    setErrors({})

    try {
      await api(`${app.prefix}/menus/${id}`, { method: 'PUT', body: { name: names, slug, location: location || null } })
      onSaved()
    } catch (reason) {
      if (reason instanceof ApiError) {
        setErrors(reason.errors)
      }
    } finally {
      setSaving(false)
    }
  }

  const firstError = (key: string) => Object.entries(errors).find(([name]) => name === key || name.startsWith(`${key}.`))?.[1][0]

  return (
    <section className="card menu-settings">
      <div className="menu-board__head">
        <h2 className="menu-board__title">{t('menus.builder.settings')}</h2>
        <button type="button" className="icon-btn" aria-label={t('actions.cancel')} onClick={onClose}>
          <Icon name="x" size={16} />
        </button>
      </div>

      {!form ? (
        <Spinner />
      ) : (
        <div className="menu-settings__grid">
          {form.locales.map((locale) => (
            <div className="field" key={locale}>
              <label className="field__label">
                {t('menus.fields.name')} ({locale.toUpperCase()})
              </label>
              <input className="input" value={names[locale] ?? ''} onChange={(event) => setNames({ ...names, [locale]: event.target.value })} />
              {firstError(`name.${locale}`) ? <p className="field__error">{firstError(`name.${locale}`)}</p> : null}
            </div>
          ))}
          <div className="field">
            <label className="field__label">{t('menus.fields.slug')}</label>
            <input className="input" value={slug} onChange={(event) => setSlug(event.target.value)} />
            {firstError('slug') ? <p className="field__error">{firstError('slug')}</p> : null}
          </div>
          <div className="field">
            <label className="field__label">{t('menus.fields.location')}</label>
            <select className="input" value={location} onChange={(event) => setLocation(event.target.value)}>
              <option value="" />
              {locations.map((option) => (
                <option key={option.value} value={option.value}>
                  {option.label}
                </option>
              ))}
            </select>
            {firstError('location') ? <p className="field__error">{firstError('location')}</p> : null}
          </div>
        </div>
      )}

      <div className="menu-settings__foot">
        <Button variant="tertiary" onClick={onClose}>
          {t('actions.cancel')}
        </Button>
        <Button loading={saving} disabled={!form} onClick={() => void save()}>
          {t('menus.builder.save')}
        </Button>
      </div>
    </section>
  )
}

function ItemEditor({
  item,
  data,
  onClose,
  onSaved,
  onError,
}: {
  item: MenuItemData
  data: ManageData
  onClose: () => void
  onSaved: (item: MenuItemData) => void
  onError: (reason: unknown) => void
}) {
  const { app } = useApp()
  const t = useT()
  const [labels, setLabels] = useState<Record<string, string>>(item.label_translations ?? {})
  const [type, setType] = useState(item.type)
  const [itemId, setItemId] = useState(item.item_id ? String(item.item_id) : '')
  const [url, setUrl] = useState(item.url ?? '')
  const [target, setTarget] = useState(item.target ?? '_self')
  const [active, setActive] = useState(item.is_active)
  const [saving, setSaving] = useState(false)
  const linked = data.itemTypes.find((candidate) => candidate.key === type)

  const save = async () => {
    setSaving(true)

    try {
      const result = await api<{ item: MenuItemData }>(`${app.prefix}/menus/items/${item.id}`, {
        method: 'PUT',
        body: {
          label: labels,
          type,
          item_id: type === 'url' ? null : itemId ? Number(itemId) : null,
          url: type === 'url' ? url : null,
          target,
          is_active: active,
        },
      })

      onSaved(result.item)
    } catch (reason) {
      onError(reason)
    } finally {
      setSaving(false)
    }
  }

  return (
    <form
      className="menu-item__edit"
      onSubmit={(event) => {
        event.preventDefault()
        void save()
      }}
    >
      <div className="menu-item__grid">
        {data.locales.map((locale) => (
          <div className="field" key={locale}>
            <label className="field__label">
              {t('menus.builder.label')} ({locale.toUpperCase()})
            </label>
            <input className="input" value={labels[locale] ?? ''} onChange={(event) => setLabels({ ...labels, [locale]: event.target.value })} />
          </div>
        ))}
        <div className="field">
          <label className="field__label">{t('menus.builder.type')}</label>
          <select className="input" value={type} onChange={(event) => setType(event.target.value)}>
            {data.itemTypes.map((candidate) => (
              <option key={candidate.key} value={candidate.key}>
                {candidate.label}
              </option>
            ))}
            <option value="url">{t('menus.builder.url_type')}</option>
          </select>
        </div>
        {type === 'url' ? (
          <div className="field">
            <label className="field__label">{t('menus.builder.url')}</label>
            <input className="input" value={url} onChange={(event) => setUrl(event.target.value)} />
          </div>
        ) : (
          <div className="field">
            <label className="field__label">{t('menus.builder.linked_item')}</label>
            <select className="input" value={itemId} onChange={(event) => setItemId(event.target.value)}>
              <option value="" />
              {(linked?.items ?? []).map((entry) => (
                <option key={entry.id} value={entry.id}>
                  {entry.title}
                </option>
              ))}
            </select>
          </div>
        )}
        <div className="field">
          <label className="field__label">{t('menus.builder.target')}</label>
          <select className="input" value={target} onChange={(event) => setTarget(event.target.value)}>
            <option value="_self">{t('menus.builder.same_tab')}</option>
            <option value="_blank">{t('menus.builder.new_tab')}</option>
          </select>
        </div>
      </div>
      <label className="choice">
        <input type="checkbox" checked={active} onChange={(event) => setActive(event.target.checked)} />
        <span>{t('menus.builder.active')}</span>
      </label>
      <div className="menu-item__foot">
        <Button variant="tertiary" size="sm" onClick={onClose}>
          {t('actions.cancel')}
        </Button>
        <Button type="submit" size="sm" loading={saving}>
          {t('menus.builder.save')}
        </Button>
      </div>
    </form>
  )
}
