import { useCallback, useEffect, useMemo, useRef, useState, type ChangeEvent, type MouseEvent as ReactMouseEvent } from 'react'
import { api, ApiError, buildQuery } from '../lib/api'
import { useApp, useT } from '../lib/app'
import { Link, useRouter, useSearchParams } from '../lib/router'
import { useToast } from '../lib/toast'
import { Icon } from '../components/Icon'
import { Badge, Button, ConfirmDialog, LinkButton, Pagination, Popover, Spinner } from '../components/ui'
import { Layout } from '../shell/Layout'
import type { Cell, Column, ListResponse, Row } from '../lib/types'

/** Where a row opens when the generic form is not the right editor. */
export function editTarget(prefix: string, uri: string, id: number | string): { to?: string; href?: string } {
  return { to: `${prefix}/${uri}/${id}/edit` }
}

function CellValue({ cell, column }: { cell: Cell; column: Column }) {
  const t = useT()

  if (cell === null || cell === undefined || cell === '') {
    return <span className="muted">—</span>
  }

  if (column.type === 'boolean') {
    return <Badge tone={cell ? 'success' : 'neutral'}>{cell ? t('values.yes') : t('values.no')}</Badge>
  }

  if (column.type === 'image' && typeof cell === 'string') {
    return <img className="thumb" src={cell} alt="" loading="lazy" />
  }

  return <>{String(cell)}</>
}

function useDebounced<T>(value: T, delay = 300): T {
  const [debounced, setDebounced] = useState(value)

  useEffect(() => {
    const handle = window.setTimeout(() => setDebounced(value), delay)

    return () => window.clearTimeout(handle)
  }, [value, delay])

  return debounced
}

interface SavedView {
  name: string
  query: string
}

/** Named filter/sort/search combinations, kept per resource in this browser. */
function SavedViews({ uri, queryString, onApply }: { uri: string; queryString: string; onApply: (query: string) => void }) {
  const t = useT()
  const storageKey = `minio.views.${uri}`
  const read = (): SavedView[] => {
    try {
      const parsed = JSON.parse(window.localStorage.getItem(storageKey) ?? '[]')

      return Array.isArray(parsed) ? parsed : []
    } catch {
      return []
    }
  }
  const [views, setViews] = useState<SavedView[]>(read)

  const write = (next: SavedView[]) => {
    setViews(next)

    try {
      window.localStorage.setItem(storageKey, JSON.stringify(next))
    } catch {
      /* storage unavailable: views last for this visit only */
    }
  }

  const clean = (query: string) => {
    const params = new URLSearchParams(query)
    params.delete('page')

    return params.toString()
  }

  return (
    <Popover
      align="end"
      trigger={({ toggle }) => (
        <Button variant="secondary" size="sm" icon="list" onClick={toggle}>
          {t('table.saved_views')}
        </Button>
      )}
    >
      {(close) => (
        <ul className="menu" role="menu">
          {views.map((view) => (
            <li key={view.name} className="menu__row">
              <button
                type="button"
                className="menu__item"
                onClick={() => {
                  close()
                  onApply(view.query)
                }}
              >
                {view.name}
              </button>
              <button type="button" className="icon-btn icon-btn--sm" aria-label={t('actions.delete')} onClick={() => write(views.filter((item) => item.name !== view.name))}>
                <Icon name="trash" size={14} />
              </button>
            </li>
          ))}
          <li>
            <button
              type="button"
              className="menu__item"
              onClick={() => {
                const name = window.prompt(t('table.save_view_prompt'))?.trim()

                if (name) {
                  write([...views.filter((item) => item.name !== name), { name, query: clean(queryString) }])
                }
              }}
            >
              + {t('table.save_view')}
            </button>
          </li>
        </ul>
      )}
    </Popover>
  )
}

export function ListView({ uri }: { uri: string }) {
  const { app } = useApp()
  const t = useT()
  const toast = useToast()
  const { navigate, path } = useRouter()
  const params = useSearchParams()
  const [data, setData] = useState<ListResponse | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [selected, setSelected] = useState<Set<number | string>>(new Set())
  const [hidden, setHidden] = useState<Set<string>>(new Set())
  const [filtersOpen, setFiltersOpen] = useState(false)
  const [confirm, setConfirm] = useState<{ ids: (number | string)[] } | null>(null)
  const [busy, setBusy] = useState(false)
  const [search, setSearch] = useState(params.get('search') ?? '')
  const debouncedSearch = useDebounced(search)
  const first = useRef(true)
  const [reloadKey, setReloadKey] = useState(0)

  const queryString = params.toString()

  const setParams = useCallback(
    (changes: Record<string, string | null>, resetPage = true) => {
      const next = new URLSearchParams(window.location.search)

      Object.entries(changes).forEach(([key, value]) => (value === null || value === '' ? next.delete(key) : next.set(key, value)))

      if (resetPage) {
        next.delete('page')
      }

      const query = next.toString()

      navigate(`${path}${query ? `?${query}` : ''}`, { replace: true })
    },
    [navigate, path],
  )

  // Push the debounced search term into the URL (skipping the first render).
  useEffect(() => {
    if (first.current) {
      first.current = false

      return
    }

    if ((params.get('search') ?? '') !== debouncedSearch) {
      setParams({ search: debouncedSearch })
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [debouncedSearch])

  useEffect(() => {
    const controller = new AbortController()

    setLoading(true)
    setError(null)

    api<ListResponse>(`${app.prefix}/${uri}${queryString ? `?${queryString}` : ''}`, { signal: controller.signal })
      .then((response) => {
        setData(response)
        setSelected(new Set())
        setLoading(false)
      })
      .catch((reason: unknown) => {
        if ((reason as Error).name === 'AbortError') {
          return
        }

        setError(reason instanceof ApiError ? reason.message : 'Error')
        setLoading(false)
      })

    return () => controller.abort()
  }, [app.prefix, uri, queryString, reloadKey])

  const columns = useMemo(() => (data?.columns ?? []).filter((column) => !hidden.has(column.name)), [data, hidden])
  const sort = params.get('sort')
  const direction = params.get('direction') === 'desc' ? 'desc' : 'asc'
  const hasSearch = data?.columns.some((column) => column.searchable) ?? false
  const activeFilters = data?.filters.filter((column) => params.get(column.name)) ?? []

  const remove = async () => {
    if (!confirm) {
      return
    }

    setBusy(true)

    try {
      const single = confirm.ids.length === 1
      const url = single ? `${app.prefix}/${uri}/${confirm.ids[0]}` : `${app.prefix}/${uri}/bulk-destroy`
      let body: FormData | undefined

      if (!single) {
        body = new FormData()
        confirm.ids.forEach((id) => body!.append('ids[]', String(id)))
      }

      const result = await api<{ message: string }>(url, { method: 'DELETE', body })

      toast.success(result.message)
      setConfirm(null)
      setReloadKey((key) => key + 1)
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : 'Error')
      setConfirm(null)
    } finally {
      setBusy(false)
    }
  }

  const duplicateRows = async (ids: (number | string)[]) => {
    setBusy(true)

    try {
      let message = ''

      for (const rowId of ids) {
        const result = await api<{ message: string }>(`${app.prefix}/${uri}/${rowId}/duplicate`, { method: 'POST', body: uri === 'pages' ? { with_children: true } : {} })

        message = result.message
      }

      toast.success(message)
      setReloadKey((key) => key + 1)
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : t('actions.error'))
    } finally {
      setBusy(false)
    }
  }

  const title = data?.title ?? ''
  const crumbs = [{ label: t('dashboard'), to: `${app.prefix}` }, { label: title || '…' }]

  const selectable = Boolean(data?.abilities.delete || data?.abilities.duplicate)
  const allIds = data?.rows.map((row) => row.id) ?? []
  const allSelected = allIds.length > 0 && allIds.every((id) => selected.has(id))

  const [selectingAll, setSelectingAll] = useState(false)

  /** Collects every id matching the current search/filters, across all pages. */
  const selectAllResults = async () => {
    setSelectingAll(true)

    try {
      const base = new URLSearchParams(queryString)
      base.delete('page')
      base.set('per_page', '100')

      const ids: (number | string)[] = []
      let page = 1
      let lastPage = 1

      do {
        base.set('page', String(page))
        const result = await api<ListResponse>(`${app.prefix}/${uri}?${base.toString()}`)
        result.rows.forEach((row) => ids.push(row.id))
        lastPage = result.meta.last_page
        page += 1
      } while (page <= lastPage)

      setSelected(new Set(ids))
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : t('actions.error'))
    } finally {
      setSelectingAll(false)
    }
  }

  const toggleAll = () => setSelected(allSelected ? new Set() : new Set(allIds))
  const toggleOne = (id: number | string) =>
    setSelected((current) => {
      const next = new Set(current)

      if (next.has(id)) {
        next.delete(id)
      } else {
        next.add(id)
      }

      return next
    })

  const sortBy = (column: Column) => {
    if (!column.sortable) {
      return
    }

    if (sort === column.name) {
      setParams(direction === 'asc' ? { sort: column.name, direction: 'desc' } : { sort: null, direction: null })
    } else {
      setParams({ sort: column.name, direction: 'asc' })
    }
  }

  const showingFrom = data && data.meta.total > 0 ? (data.meta.page - 1) * data.meta.per_page + 1 : 0
  const showingTo = data ? Math.min(data.meta.page * data.meta.per_page, data.meta.total) : 0
  const filterLabel = (column: Column, value: string): string => {
    if (column.filter.type === 'boolean') {
      return value === '1' ? t('table.filter_yes') : t('table.filter_no')
    }

    return column.filter.options.find((option) => option.value === value)?.label ?? value
  }
  const clearFilters = () => setParams(Object.fromEntries((data?.filters ?? []).map((column) => [column.name, null])))
  const filtered = activeFilters.length > 0 || debouncedSearch !== ''

  const importInput = useRef<HTMLInputElement>(null)

  const importPages = async (event: ChangeEvent<HTMLInputElement>) => {
    const file = event.target.files?.[0]
    event.target.value = ''

    if (!file) {
      return
    }

    const body = new FormData()
    body.append('file', file)

    try {
      const result = await api<{ created: number; skipped: number }>(`${app.prefix}/pages/import`, { method: 'POST', body })
      toast.success(t('pages.import.done').replace('{created}', String(result.created)).replace('{skipped}', String(result.skipped)))
      setReloadKey((key) => key + 1)
    } catch (error) {
      toast.error((error as Error).message)
    }
  }

  return (
    <Layout crumbs={crumbs}>
      <div className="page list">
        <div className="list__head">
          <h1 className="page__title">{title}</h1>
          {data?.abilities.create ? (
            <LinkButton to={`${app.prefix}/${uri}/create`} variant="secondary" size="sm">
              {t('actions.create')}
            </LinkButton>
          ) : null}
          <div className="list__head-actions">
            {uri === 'pages' && data?.abilities.create ? (
              <>
                <Link className="btn btn--tertiary btn--sm" to={`${app.prefix}/pages/trash`}>
                  {t('pages.trash.link')}
                </Link>
                <a className="btn btn--secondary btn--sm" href={`${app.prefix}/pages/export`}>
                  {t('pages.import.export')}
                </a>
                <Button variant="secondary" size="sm" icon="upload" onClick={() => importInput.current?.click()}>
                  {t('pages.import.button')}
                </Button>
                <input ref={importInput} type="file" accept="application/json,.json,text/csv,.csv" hidden onChange={(event) => void importPages(event)} />
              </>
            ) : null}
          </div>
        </div>

        {selected.size > 0 && selectable ? (
          <div className="list__selection" role="status">
            <span className="list__selection-count">
              {selected.size} {t('table.selected')}
            </span>
            {data && data.meta.last_page > 1 && selected.size < data.meta.total ? (
              <Button variant="tertiary" size="sm" loading={selectingAll} onClick={() => void selectAllResults()}>
                {t('table.select_all_results', { total: data.meta.total })}
              </Button>
            ) : null}
            {data && selected.size === data.meta.total && data.meta.last_page > 1 ? <span className="muted">{t('table.all_results_selected', { total: data.meta.total })}</span> : null}
            <div className="list__selection-actions">
              <Button variant="tertiary" size="sm" onClick={() => setSelected(new Set())}>
                {t('actions.cancel')}
              </Button>
              {data?.abilities.duplicate ? (
                <Button variant="secondary" size="sm" icon="copy" loading={busy} onClick={() => void duplicateRows([...selected])}>
                  {t('table.duplicate')}
                </Button>
              ) : null}
              {data?.abilities.delete ? (
                <Button variant="danger" size="sm" icon="trash" onClick={() => setConfirm({ ids: [...selected] })}>
                  {t('actions.delete_selected')}
                </Button>
              ) : null}
            </div>
          </div>
        ) : (
          <div className="list__controls">
            {hasSearch ? (
              <label className="search">
                <Icon name="search" size={16} />
                <input
                  type="search"
                  className="search__input"
                  placeholder={t('table.search_placeholder')}
                  value={search}
                  onChange={(event) => setSearch(event.target.value)}
                />
              </label>
            ) : (
              <span />
            )}

            <div className="list__tools">
              <SavedViews uri={uri} queryString={queryString} onApply={(query) => navigate(`${window.location.pathname}${query ? `?${query}` : ''}`)} />
              {data ? (
                <Popover
                  align="end"
                  trigger={({ toggle }) => (
                    <Button variant="secondary" size="sm" icon="columns" onClick={toggle}>
                      {t('table.columns')}
                    </Button>
                  )}
                >
                  {() => (
                    <div className="menu menu--pad">
                      {data.columns.map((column) => (
                        <label key={column.name} className="choice">
                          <input
                            type="checkbox"
                            checked={!hidden.has(column.name)}
                            onChange={() =>
                              setHidden((current) => {
                                const next = new Set(current)

                                if (next.has(column.name)) {
                                  next.delete(column.name)
                                } else {
                                  next.add(column.name)
                                }

                                return next
                              })
                            }
                          />
                          <span>{column.label}</span>
                        </label>
                      ))}
                    </div>
                  )}
                </Popover>
              ) : null}

              {data && data.filters.length > 0 ? (
                <Button variant="secondary" size="sm" icon="filter" aria-expanded={filtersOpen} onClick={() => setFiltersOpen(!filtersOpen)}>
                  {t('table.filters')}
                  {activeFilters.length ? <span className="tabs__count">{activeFilters.length}</span> : null}
                </Button>
              ) : null}
            </div>
          </div>
        )}

        {filtersOpen && data ? (
          <div className="list__filters">
            {data.filters.map((column) => {
              const options =
                column.filter.type === 'boolean'
                  ? [
                      { value: '1', label: t('table.filter_yes') },
                      { value: '0', label: t('table.filter_no') },
                    ]
                  : column.filter.options

              return (
                <div className="field" key={column.name}>
                  <label className="field__label">{column.label}</label>
                  <select className="input" value={params.get(column.name) ?? ''} onChange={(event) => setParams({ [column.name]: event.target.value })}>
                    <option value="">{t('table.all')}</option>
                    {options.map((option) => (
                      <option key={option.value} value={option.value}>
                        {option.label}
                      </option>
                    ))}
                  </select>
                </div>
              )
            })}
          </div>
        ) : null}

        {activeFilters.length > 0 && data ? (
          <div className="list__chips">
            {activeFilters.map((column) => (
              <span className="chip-filter" key={column.name}>
                <strong>{column.label}</strong>
                <span>{filterLabel(column, params.get(column.name) ?? '')}</span>
                <button type="button" aria-label={t('actions.reset')} onClick={() => setParams({ [column.name]: null })}>
                  <Icon name="x" size={12} />
                </button>
              </span>
            ))}
            <button type="button" className="chip-filter__clear" onClick={clearFilters}>
              {t('table.clear_filters')}
            </button>
          </div>
        ) : null}

        {error ? <div className="notice notice--error">{error}</div> : null}

        {data && data.rows.length === 0 && !loading ? (
          <div className="list__empty">
            <p className="list__empty-title">{t('table.empty_title', { name: title.toLowerCase() })}</p>
            <p className="muted">{filtered ? t('table.empty_filtered') : t('table.empty_hint')}</p>
            {filtered ? (
              <Button
                variant="secondary"
                size="sm"
                onClick={() => {
                  setSearch('')
                  clearFilters()
                }}
              >
                {t('table.clear_filters')}
              </Button>
            ) : data.abilities.create ? (
              <LinkButton to={`${app.prefix}/${uri}/create`} size="sm">
                {t('actions.create')}
              </LinkButton>
            ) : null}
          </div>
        ) : (
          <div className={`table-wrap${loading ? ' is-loading' : ''}`}>
            {data ? (
              <table className="table">
                <thead>
                  <tr>
                    {selectable ? (
                      <th className="table__check">
                        <input type="checkbox" checked={allSelected} onChange={toggleAll} aria-label={t('table.select_all')} />
                      </th>
                    ) : null}
                    {columns.map((column) => {
                      const active = sort === column.name

                      return (
                        <th key={column.name} aria-sort={active ? (direction === 'asc' ? 'ascending' : 'descending') : undefined}>
                          {column.sortable ? (
                            <button type="button" className={`th-sort${active ? ' is-active' : ''}`} onClick={() => sortBy(column)}>
                              {column.label}
                              <span className="th-sort__arrows" aria-hidden="true">
                                <Icon name="arrow-up" size={11} className={active && direction === 'asc' ? 'is-on' : undefined} />
                                <Icon name="arrow-down" size={11} className={active && direction === 'desc' ? 'is-on' : undefined} />
                              </span>
                            </button>
                          ) : (
                            column.label
                          )}
                        </th>
                      )
                    })}
                    {data.abilities.duplicate ? <th className="table__actions" /> : null}
                  </tr>
                </thead>
                <tbody>
                  {data.rows.map((row) => (
                    <RowView
                      key={row.id}
                      row={row}
                      columns={columns}
                      uri={uri}
                      canEdit={data.abilities.update}
                      canDelete={selectable}
                      onDuplicate={data.abilities.duplicate ? () => void duplicateRows([row.id]) : undefined}
                      checked={selected.has(row.id)}
                      onCheck={() => toggleOne(row.id)}
                    />
                  ))}
                </tbody>
              </table>
            ) : loading ? (
              <Spinner />
            ) : null}
          </div>
        )}

        {data && data.meta.total > 0 ? (
          <div className="list__foot">
            <Pagination page={data.meta.page} lastPage={data.meta.last_page} onChange={(page) => setParams({ page: String(page) }, false)} />
            <span>{t('table.showing_range', { from: showingFrom, to: showingTo, total: data.meta.total })}</span>
            <label className="list__per-page">
              <span className="list__per-page-label">{t('table.per_page')}</span>
              <select className="input input--sm" value={data.meta.per_page} onChange={(event) => setParams({ per_page: event.target.value })}>
                {data.meta.per_page_options.map((option) => (
                  <option key={option} value={option}>
                    {option}
                  </option>
                ))}
              </select>
            </label>
          </div>
        ) : null}
      </div>

      <ConfirmDialog
        open={confirm !== null}
        title={t('actions.delete')}
        message={confirm && confirm.ids.length > 1 ? t('messages.bulk_delete_confirm') : t('messages.delete_confirm')}
        confirmLabel={t('actions.delete')}
        cancelLabel={t('actions.cancel')}
        busy={busy}
        onConfirm={() => void remove()}
        onCancel={() => setConfirm(null)}
      />
    </Layout>
  )
}

function RowView({
  row,
  columns,
  uri,
  canEdit,
  canDelete,
  checked,
  onCheck,
  onDuplicate,
}: {
  row: Row
  columns: Column[]
  uri: string
  canEdit: boolean
  canDelete: boolean
  checked: boolean
  onCheck: () => void
  onDuplicate?: () => void
}) {
  const { app } = useApp()
  const t = useT()
  const { navigate } = useRouter()
  const target = editTarget(app.prefix, uri, row.id)

  const openRow = (event: ReactMouseEvent<HTMLTableRowElement>) => {
    if (!canEdit || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
      return
    }

    if ((event.target as HTMLElement).closest('a, button, input, select, textarea, label')) {
      return
    }

    if (window.getSelection()?.toString()) {
      return
    }

    if (target.to) {
      navigate(target.to)
    }
  }

  return (
    <tr className={`${checked ? 'is-selected ' : ''}${canEdit ? 'is-clickable' : ''}`.trim() || undefined} onClick={openRow}>
      {canDelete ? (
        <td className="table__check">
          <input type="checkbox" checked={checked} onChange={onCheck} aria-label={t('table.select_row')} />
        </td>
      ) : null}
      {columns.map((column, index) => {
        const content = <CellValue cell={row.cells[column.name]} column={column} />

        return (
          <td key={column.name} style={column.indent ? { paddingInlineStart: `${row.depth * 20 + 16}px` } : undefined}>
            {index === 0 && canEdit ? (
              target.to ? (
                <Link to={target.to} className="cell-link">
                  {content}
                </Link>
              ) : (
                <a href={target.href} className="cell-link">
                  {content}
                </a>
              )
            ) : (
              content
            )}
          </td>
        )
      })}
      {onDuplicate ? (
        <td className="table__actions">
          <button type="button" className="icon-btn icon-btn--sm row-action" aria-label={t('table.duplicate')} title={t('table.duplicate')} onClick={onDuplicate}>
            <Icon name="copy" size={15} />
          </button>
        </td>
      ) : null}
    </tr>
  )
}
