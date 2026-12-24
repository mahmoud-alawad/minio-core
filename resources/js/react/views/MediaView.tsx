import { useCallback, useEffect, useRef, useState } from 'react'
import { api, ApiError, buildQuery } from '../lib/api'
import { useApp, useT } from '../lib/app'
import { useSearchParams, useRouter } from '../lib/router'
import { useToast } from '../lib/toast'
import { Icon } from '../components/Icon'
import { Button, ConfirmDialog, Pagination, Spinner } from '../components/ui'
import { Layout } from '../shell/Layout'
import type { MediaFolder, MediaItem } from '../lib/types'

interface MediaResponse {
  title: string
  items: MediaItem[]
  meta: { page: number; last_page: number; total: number }
  folders: MediaFolder[]
  root_count: number
  locales: string[]
  abilities: { create: boolean; update: boolean; delete: boolean }
}

const TYPES = ['', 'image', 'video', 'audio', 'document'] as const

function formatSize(bytes: number): string {
  if (bytes < 1024) {
    return `${bytes} B`
  }

  return bytes < 1048576 ? `${(bytes / 1024).toFixed(0)} KB` : `${(bytes / 1048576).toFixed(1)} MB`
}

export function MediaView() {
  const { app } = useApp()
  const t = useT()
  const toast = useToast()
  const { navigate, path } = useRouter()
  const params = useSearchParams()
  const [data, setData] = useState<MediaResponse | null>(null)
  const [selected, setSelected] = useState<Set<number>>(new Set())
  const [uploading, setUploading] = useState(false)
  const [dragging, setDragging] = useState(false)
  const [confirm, setConfirm] = useState(false)
  const [busy, setBusy] = useState(false)
  const [reload, setReload] = useState(0)
  const [search, setSearch] = useState(params.get('search') ?? '')
  const [detail, setDetail] = useState<MediaItem | null>(null)
  const input = useRef<HTMLInputElement>(null)
  const query = params.toString()
  const type = params.get('type') ?? ''
  const folder = params.get('folder') ?? ''

  useEffect(() => {
    api<MediaResponse>(`${app.prefix}/media${query ? `?${query}` : ''}`)
      .then((response) => {
        setData(response)
        setSelected(new Set())
        setDetail((current) => (current ? (response.items.find((item) => item.id === current.id) ?? null) : null))
      })
      .catch((reason: unknown) => toast.error(reason instanceof ApiError ? reason.message : 'Error'))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [app.prefix, query, reload])

  useEffect(() => {
    const handle = window.setTimeout(() => {
      if ((params.get('search') ?? '') !== search) {
        navigate(`${path}${buildQuery({ search, type, folder })}`, { replace: true })
      }
    }, 300)

    return () => window.clearTimeout(handle)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [search])

  const go = (changes: Record<string, string | number>) => navigate(`${path}${buildQuery({ search, type, folder, ...changes })}`)

  const upload = useCallback(
    async (files: FileList | File[]) => {
      const list = Array.from(files)

      if (list.length === 0) {
        return
      }

      const body = new FormData()

      list.forEach((file) => body.append('files[]', file))
      setUploading(true)

      try {
        await api(`${app.prefix}/media`, { method: 'POST', body })
        toast.success(t('media.uploaded'))
        setReload((value) => value + 1)
      } catch (reason) {
        const first = reason instanceof ApiError ? (Object.values(reason.errors)[0]?.[0] ?? reason.message) : 'Error'

        toast.error(first)
      } finally {
        setUploading(false)
      }
    },
    [app.prefix, toast, t],
  )

  const remove = async () => {
    setBusy(true)

    try {
      const body = new FormData()

      ;[...selected].forEach((id) => body.append('ids[]', String(id)))
      const result = await api<{ success: boolean; blocked: number }>(`${app.prefix}/media`, { method: 'DELETE', body })

      if (result.blocked > 0) {
        toast.error(t('delete_blocked'))
      } else {
        toast.success(t('media.deleted'))
      }

      setDetail(null)
      setReload((value) => value + 1)
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : 'Error')
    } finally {
      setBusy(false)
      setConfirm(false)
    }
  }

  const moveSelected = async (target: string) => {
    try {
      const result = await api<{ message: string }>(`${app.prefix}/media/move`, {
        method: 'POST',
        body: { ids: [...selected], folder_id: target === '' ? null : Number(target) },
      })

      toast.success(result.message)
      setReload((value) => value + 1)
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : 'Error')
    }
  }

  const folderAction = async (action: 'create' | 'rename' | 'delete', target?: MediaFolder) => {
    try {
      if (action === 'create') {
        const name = window.prompt(t('media.folder_name'))

        if (!name) {
          return
        }

        await api(`${app.prefix}/media/folders`, { method: 'POST', body: { name } })
      } else if (action === 'rename' && target) {
        const name = window.prompt(t('media.folder_name'), target.name)

        if (!name) {
          return
        }

        await api(`${app.prefix}/media/folders/${target.id}`, { method: 'PUT', body: { name } })
      } else if (action === 'delete' && target) {
        await api(`${app.prefix}/media/folders/${target.id}`, { method: 'DELETE' })

        if (folder === String(target.id)) {
          go({ folder: '', page: 1 })
        }
      }

      setReload((value) => value + 1)
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : 'Error')
    }
  }

  const toggle = (id: number) =>
    setSelected((current) => {
      const next = new Set(current)

      if (next.has(id)) {
        next.delete(id)
      } else {
        next.add(id)
      }

      return next
    })

  return (
    <Layout crumbs={[{ label: t('dashboard'), to: `${app.prefix}` }, { label: data?.title ?? t('media.title') }]}>
      <div className="page">
        <div className="page__head">
          <h1 className="page__title">{data?.title ?? t('media.title')}</h1>
          {data?.abilities.create ? (
            <>
              <input ref={input} type="file" multiple hidden onChange={(event) => event.target.files && void upload(event.target.files)} />
              <Button size="sm" icon="upload" loading={uploading} onClick={() => input.current?.click()}>
                {uploading ? t('media.uploading') : t('media.upload')}
              </Button>
            </>
          ) : null}
        </div>

        <div className={`medialib${detail ? ' medialib--detail' : ''}`}>
          <nav className="medialib__folders" aria-label={t('media.folders')}>
            <div className="medialib__folders-head">
              <strong>{t('media.folders')}</strong>
              {data?.abilities.update ? (
                <button type="button" className="icon-btn" title={t('media.new_folder')} onClick={() => void folderAction('create')}>
                  <Icon name="plus" size={16} />
                </button>
              ) : null}
            </div>
            <button type="button" className={`folder${folder === '' ? ' is-active' : ''}`} onClick={() => go({ folder: '', page: 1 })}>
              <Icon name="landscape" size={16} /> {t('media.all')}
            </button>
            <button type="button" className={`folder${folder === 'root' ? ' is-active' : ''}`} onClick={() => go({ folder: 'root', page: 1 })}>
              <Icon name="file" size={16} /> {t('media.root')}
              <span className="muted">{data?.root_count ?? 0}</span>
            </button>
            {(data?.folders ?? []).map((entry) => (
              <div key={entry.id} className={`folder${folder === String(entry.id) ? ' is-active' : ''}`}>
                <button type="button" className="folder__main" onClick={() => go({ folder: entry.id, page: 1 })}>
                  <Icon name="folder" size={16} /> {entry.name}
                  <span className="muted">{entry.count}</span>
                </button>
                {data?.abilities.update ? (
                  <span className="folder__actions">
                    <button type="button" className="icon-btn" title={t('media.rename')} onClick={() => void folderAction('rename', entry)}>
                      <Icon name="edit" size={14} />
                    </button>
                    <button type="button" className="icon-btn" title={t('media.delete_folder')} onClick={() => void folderAction('delete', entry)}>
                      <Icon name="trash" size={14} />
                    </button>
                  </span>
                ) : null}
              </div>
            ))}
          </nav>

          <div className="medialib__main">
            <div className="toolbar">
              <label className="search">
                <Icon name="search" size={16} />
                <input
                  type="search"
                  className="search__input"
                  placeholder={t('media.search_placeholder')}
                  value={search}
                  onChange={(event) => setSearch(event.target.value)}
                />
              </label>
              <div className="chips">
                {TYPES.map((entry) => (
                  <button key={entry} type="button" className={`chip${type === entry ? ' is-active' : ''}`} onClick={() => go({ type: entry, page: 1 })}>
                    {t(`media.type_${entry === '' ? 'all' : entry}`)}
                  </button>
                ))}
              </div>
            </div>

            {selected.size > 0 ? (
              <div className="bulk">
                <span>
                  {selected.size} {t('media.selected')}
                </span>
                <div className="toolbar__actions">
                  {data?.abilities.update ? (
                    <select className="input input--sm" value="" onChange={(event) => event.target.value !== '__' && void moveSelected(event.target.value)} aria-label={t('media.move')}>
                      <option value="__">{t('media.move')}</option>
                      <option value="">{t('media.root')}</option>
                      {(data?.folders ?? []).map((entry) => (
                        <option key={entry.id} value={entry.id}>
                          {entry.name}
                        </option>
                      ))}
                    </select>
                  ) : null}
                  <a className="btn btn--secondary btn--sm" href={`${app.prefix}/media/export?${[...selected].map((id) => `ids[]=${id}`).join('&')}`}>
                    {t('media.export')}
                  </a>
                  {data?.abilities.delete ? (
                    <Button variant="danger" size="sm" icon="trash" onClick={() => setConfirm(true)}>
                      {t('actions.delete')}
                    </Button>
                  ) : null}
                </div>
              </div>
            ) : null}

            <div
              className={`dropzone${dragging ? ' is-dragging' : ''}`}
              onDragOver={(event) => {
                event.preventDefault()
                setDragging(true)
              }}
              onDragLeave={() => setDragging(false)}
              onDrop={(event) => {
                event.preventDefault()
                setDragging(false)

                if (data?.abilities.create) {
                  void upload(event.dataTransfer.files)
                }
              }}
            >
              {!data ? (
                <Spinner />
              ) : data.items.length === 0 ? (
                <p className="muted dropzone__empty">{dragging ? t('media.drop_here') : t('media.empty')}</p>
              ) : (
                <div className="media-grid">
                  {data.items.map((item) => (
                    <div key={item.id} className={`media-card${selected.has(item.id) ? ' is-selected' : ''}${detail?.id === item.id ? ' is-open' : ''}`}>
                      <label className="media-card__check">
                        <input type="checkbox" checked={selected.has(item.id)} onChange={() => toggle(item.id)} aria-label={t('table.select_row')} />
                      </label>
                      <button type="button" className="media-card__thumb" onClick={() => setDetail(item)}>
                        {item.is_image ? <img src={item.thumb_url || item.url} alt={Object.values(item.alt ?? {})[0] ?? item.name} loading="lazy" /> : <Icon name="file" size={32} />}
                      </button>
                      <div className="media-card__meta">
                        <span className="media-card__name" title={item.name}>
                          {item.name}
                        </span>
                        <span className="muted">{formatSize(item.size)}</span>
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>

            {data ? (
              <div className="table-foot">
                <Pagination page={data.meta.page} lastPage={data.meta.last_page} onChange={(page) => go({ page })} />
              </div>
            ) : null}
          </div>

          {detail && data ? (
            <MediaDetail
              key={detail.id}
              item={detail}
              folders={data.folders}
              locales={data.locales}
              canUpdate={data.abilities.update}
              onClose={() => setDetail(null)}
              onSaved={(item) => {
                setDetail(item)
                setReload((value) => value + 1)
              }}
            />
          ) : null}
        </div>
      </div>

      <ConfirmDialog
        open={confirm}
        title={t('actions.delete')}
        message={t('media.confirm_delete')}
        confirmLabel={t('actions.delete')}
        cancelLabel={t('actions.cancel')}
        busy={busy}
        onConfirm={() => void remove()}
        onCancel={() => setConfirm(false)}
      />
    </Layout>
  )
}

/** Side panel: alt text per language, caption, folder and the focal point picker. */
function MediaDetail({
  item,
  folders,
  locales,
  canUpdate,
  onClose,
  onSaved,
}: {
  item: MediaItem
  folders: MediaFolder[]
  locales: string[]
  canUpdate: boolean
  onClose: () => void
  onSaved: (item: MediaItem) => void
}) {
  const { app } = useApp()
  const t = useT()
  const toast = useToast()
  const [alt, setAlt] = useState<Record<string, string>>({ ...(item.alt ?? {}) })
  const [caption, setCaption] = useState(item.caption ?? '')
  const [folderId, setFolderId] = useState<string>(item.folder_id ? String(item.folder_id) : '')
  const [focal, setFocal] = useState<{ x: number; y: number } | null>(item.focal_x != null && item.focal_y != null ? { x: item.focal_x, y: item.focal_y } : null)
  const [saving, setSaving] = useState(false)

  const save = async () => {
    setSaving(true)

    try {
      const result = await api<{ message: string; item: MediaItem }>(`${app.prefix}/media/${item.id}`, {
        method: 'PUT',
        body: { alt, caption, folder_id: folderId === '' ? null : Number(folderId), focal_x: focal?.x ?? null, focal_y: focal?.y ?? null },
      })

      toast.success(result.message)
      onSaved(result.item)
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : 'Error')
    } finally {
      setSaving(false)
    }
  }

  return (
    <aside className="media-detail">
      <div className="media-detail__head">
        <strong title={item.name}>{item.name}</strong>
        <button type="button" className="icon-btn" onClick={onClose} aria-label={t('media.close')}>
          <Icon name="x" size={16} />
        </button>
      </div>

      {item.is_image ? (
        <div
          className="focal"
          title={t('media.focal_help')}
          onClick={(event) => {
            if (!canUpdate) {
              return
            }

            const box = event.currentTarget.getBoundingClientRect()

            setFocal({
              x: Math.round(((event.clientX - box.left) / box.width) * 1000) / 10,
              y: Math.round(((event.clientY - box.top) / box.height) * 1000) / 10,
            })
          }}
        >
          <img src={item.url} alt={item.name} />
          {focal ? <span className="focal__dot" style={{ left: `${focal.x}%`, top: `${focal.y}%` }} /> : null}
        </div>
      ) : (
        <div className="focal focal--file">
          <Icon name="file" size={48} />
        </div>
      )}

      {item.is_image ? <p className="muted">{t('media.focal_help')}</p> : null}

      <dl className="meta">
        {item.width && item.height ? (
          <>
            <dt>{t('media.dimensions')}</dt>
            <dd>
              {item.width} × {item.height}
            </dd>
          </>
        ) : null}
        <dt>{t('media.size')}</dt>
        <dd>{formatSize(item.size)}</dd>
        {item.variants && Object.keys(item.variants).length > 0 ? (
          <>
            <dt>{t('media.variants')}</dt>
            <dd>{Object.keys(item.variants).join(', ')}</dd>
          </>
        ) : null}
      </dl>

      <Button
        variant="secondary"
        size="sm"
        icon="copy"
        onClick={() => void navigator.clipboard?.writeText(item.url).then(() => toast.success(t('media.copied')))}
      >
        {t('media.copy_url')}
      </Button>

      {item.is_image ? (
        <div className="field">
          <span className="field__label">{t('media.alt')}</span>
          {locales.map((locale) => (
            <label key={locale} className="media-detail__alt">
              <span className="badge">{locale}</span>
              <input
                className="input"
                value={alt[locale] ?? ''}
                disabled={!canUpdate}
                onChange={(event) => setAlt((current) => ({ ...current, [locale]: event.target.value }))}
              />
            </label>
          ))}
          <p className="field__help">{t('media.alt_help')}</p>
        </div>
      ) : null}

      <div className="field">
        <label className="field__label" htmlFor="media-caption">
          {t('media.caption')}
        </label>
        <input id="media-caption" className="input" value={caption} disabled={!canUpdate} onChange={(event) => setCaption(event.target.value)} />
      </div>

      <div className="field">
        <label className="field__label" htmlFor="media-folder">
          {t('media.folder')}
        </label>
        <select id="media-folder" className="input" value={folderId} disabled={!canUpdate} onChange={(event) => setFolderId(event.target.value)}>
          <option value="">{t('media.root')}</option>
          {folders.map((entry) => (
            <option key={entry.id} value={entry.id}>
              {entry.name}
            </option>
          ))}
        </select>
      </div>

      {canUpdate ? (
        <Button loading={saving} onClick={() => void save()}>
          {t('media.save')}
        </Button>
      ) : null}
    </aside>
  )
}
