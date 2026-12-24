import { useCallback, useEffect, useState } from 'react'
import { api } from '../lib/api'
import { useApp, useT } from '../lib/app'
import { useToast } from '../lib/toast'
import { Button, ConfirmDialog, Spinner } from '../components/ui'
import { Layout } from '../shell/Layout'

interface TrashedPage {
  id: number
  title: string
  status: string
  deleted_at: string | null
}

/** Soft-deleted pages: restore them or delete them for good. */
export function TrashView() {
  const { app } = useApp()
  const t = useT()
  const toast = useToast()
  const [rows, setRows] = useState<TrashedPage[] | null>(null)
  const [confirmId, setConfirmId] = useState<number | null>(null)
  const [busy, setBusy] = useState(false)

  const load = useCallback(() => {
    api<{ data: TrashedPage[] }>(`${app.prefix}/pages/trash`)
      .then((result) => setRows(result.data))
      .catch((error) => toast.error((error as Error).message))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [app.prefix])

  useEffect(load, [load])

  const act = async (action: () => Promise<unknown>, message?: string) => {
    setBusy(true)

    try {
      await action()

      if (message) {
        toast.success(message)
      }

      setConfirmId(null)
      load()
    } catch (error) {
      toast.error((error as Error).message)
    } finally {
      setBusy(false)
    }
  }

  return (
    <Layout crumbs={[{ label: t('dashboard'), to: app.prefix }, { label: t('pages.title'), to: `${app.prefix}/pages` }, { label: t('pages.trash.title') }]}>
      <div className="page">
        <div className="page__head">
          <h1 className="page__title">{t('pages.trash.title')}</h1>
        </div>

        {rows === null ? (
          <Spinner />
        ) : rows.length === 0 ? (
          <p className="field__help">{t('pages.trash.empty')}</p>
        ) : (
          <ul className="security__tokens">
            {rows.map((row) => (
              <li key={row.id}>
                <div>
                  <strong>{row.title}</strong>
                  <span className="field__help">
                    {t('pages.trash.deleted_at')}: {row.deleted_at ? new Date(row.deleted_at).toLocaleString() : ''}
                  </span>
                </div>
                <div className="list__head-actions">
                  <Button variant="secondary" size="sm" loading={busy} onClick={() => void act(() => api(`${app.prefix}/pages/trash/${row.id}/restore`, { method: 'POST', body: {} }), t('pages.trash.restored'))}>
                    {t('pages.trash.restore')}
                  </Button>
                  <Button variant="danger" size="sm" onClick={() => setConfirmId(row.id)}>
                    {t('pages.trash.forever')}
                  </Button>
                </div>
              </li>
            ))}
          </ul>
        )}

        <ConfirmDialog
          open={confirmId !== null}
          title={t('pages.trash.forever')}
          message={t('pages.trash.confirm')}
          confirmLabel={t('pages.trash.forever')}
          cancelLabel={t('actions.cancel')}
          busy={busy}
          onConfirm={() => void act(() => api(`${app.prefix}/pages/trash/${confirmId}`, { method: 'DELETE' }))}
          onCancel={() => setConfirmId(null)}
        />
      </div>
    </Layout>
  )
}
