import { useEffect, useState } from 'react'
import { api, buildQuery } from '../lib/api'
import { useApp, useT } from '../lib/app'
import { Button, Drawer, Spinner } from './ui'
import type { MediaItem } from '../lib/types'

/** Drawer to pick an existing image from the media library. */
export function MediaPicker({
  open,
  onClose,
  onPick,
}: {
  open: boolean
  onClose: () => void
  onPick: (item: MediaItem) => void
}) {
  const { app } = useApp()
  const t = useT()
  const [items, setItems] = useState<MediaItem[]>([])
  const [page, setPage] = useState(1)
  const [more, setMore] = useState(false)
  const [search, setSearch] = useState('')
  const [loading, setLoading] = useState(false)

  useEffect(() => {
    if (!open) {
      return
    }

    let cancelled = false

    setLoading(true)
    api<{ data: MediaItem[]; has_more: boolean }>(`${app.prefix}/media/picker${buildQuery({ search, page })}`)
      .then((result) => {
        if (!cancelled) {
          setItems((current) => (page === 1 ? result.data : [...current, ...result.data]))
          setMore(result.has_more)
        }
      })
      .finally(() => !cancelled && setLoading(false))

    return () => {
      cancelled = true
    }
  }, [open, page, search, app.prefix])

  return (
    <Drawer open={open} title={t('media.title')} onClose={onClose}>
      <input
        className="input"
        type="search"
        placeholder={t('table.search_placeholder')}
        value={search}
        onChange={(event) => {
          setPage(1)
          setSearch(event.target.value)
        }}
      />
      <div className="media-grid media-grid--picker">
        {items.map((item) => (
          <button key={item.id} type="button" className="media-tile" onClick={() => onPick(item)} title={item.name}>
            <img src={item.url} alt={item.name} loading="lazy" />
          </button>
        ))}
      </div>
      {loading ? <Spinner /> : null}
      {more && !loading ? (
        <Button variant="secondary" onClick={() => setPage((value) => value + 1)}>
          {t('media.load_more')}
        </Button>
      ) : null}
    </Drawer>
  )
}
