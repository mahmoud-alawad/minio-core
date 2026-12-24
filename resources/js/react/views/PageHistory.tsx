import { useCallback, useEffect, useState } from 'react'
import { api, ApiError } from '../lib/api'
import { useT } from '../lib/app'
import { useToast } from '../lib/toast'
import { Button, ConfirmDialog, Spinner } from '../components/ui'

interface RevisionRow {
  id: number
  created_at: string | null
  user: string | null
  status: string | null
  title: string
  summary: string | null
}

/** Version history of a record, with one-click restore. */
export function VersionsPanel({ base, refreshKey, onRestored }: { base: string; refreshKey: number; onRestored: () => void }) {
  const t = useT()
  const toast = useToast()
  const [rows, setRows] = useState<RevisionRow[] | null>(null)
  const [target, setTarget] = useState<RevisionRow | null>(null)
  const [busy, setBusy] = useState(false)

  const load = useCallback(() => {
    api<{ data: RevisionRow[] }>(`${base}/revisions`)
      .then((response) => setRows(response.data))
      .catch(() => setRows([]))
  }, [base])

  useEffect(load, [load, refreshKey])

  const restore = async () => {
    if (!target) {
      return
    }

    setBusy(true)

    try {
      const result = await api<{ message: string }>(`${base}/revisions/${target.id}/restore`, { method: 'POST' })

      toast.success(result.message)
      setTarget(null)
      onRestored()
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : 'Error')
    } finally {
      setBusy(false)
    }
  }

  if (rows === null) {
    return <Spinner />
  }

  if (rows.length === 0) {
    return <p className="muted">{t('pages.versions.empty')}</p>
  }

  return (
    <>
      <ul className="versions">
        {rows.map((row, index) => (
          <li key={row.id} className="versions__row">
            <div>
              <strong>{row.created_at ? new Date(row.created_at).toLocaleString() : '—'}</strong>
              {index === 0 ? <span className="badge">{t('pages.versions.current')}</span> : null}
              <div className="muted">
                {row.user ?? '—'}
                {row.status ? ` · ${row.status}` : ''}
              </div>
              {row.summary ? <div className="muted">{row.summary}</div> : null}
            </div>
            {index === 0 ? null : (
              <Button variant="secondary" size="sm" icon="rotate-ccw" onClick={() => setTarget(row)}>
                {t('pages.versions.restore')}
              </Button>
            )}
          </li>
        ))}
      </ul>

      <ConfirmDialog
        open={target !== null}
        title={t('pages.versions.restore')}
        message={t('pages.versions.confirm')}
        confirmLabel={t('pages.versions.restore')}
        cancelLabel={t('actions.cancel')}
        busy={busy}
        onConfirm={() => void restore()}
        onCancel={() => setTarget(null)}
      />
    </>
  )
}

/** Side-by-side frontend preview of the draft; reloads after every draft save. */
export function LivePreview({ url, version }: { url: string; version: number }) {
  return (
    <div className="livepreview">
      <iframe key={version} className="livepreview__frame" src={url} title="preview" />
    </div>
  )
}
