import { useEffect, useState } from 'react'
import { api, ApiError, buildQuery } from '../lib/api'
import { useApp, useT } from '../lib/app'
import { Link, useRouter, useSearchParams } from '../lib/router'
import { useToast } from '../lib/toast'
import { Button, ConfirmDialog, LinkButton, Pagination, Spinner } from '../components/ui'
import { Layout } from '../shell/Layout'

interface Definition {
  name: string
  label: string
  type: string
}

interface Submission {
  id: number
  data: Record<string, unknown>
  ip: string | null
  created_at: string | null
  user_agent?: string | null
}

interface ListData {
  title: string
  form: { id: number; title: string }
  definitions: Definition[]
  rows: Submission[]
  meta: { page: number; last_page: number; total: number }
  abilities: { delete: boolean }
}

interface ShowData extends Omit<ListData, 'rows' | 'meta'> {
  submission: Submission
}

const text = (value: unknown): string => (value === null || value === undefined || value === '' ? '—' : String(value))

export function SubmissionsView({ formId }: { formId: string }) {
  const { app } = useApp()
  const t = useT()
  const toast = useToast()
  const { navigate, path } = useRouter()
  const params = useSearchParams()
  const [data, setData] = useState<ListData | null>(null)
  const [selected, setSelected] = useState<Set<number>>(new Set())
  const [confirm, setConfirm] = useState(false)
  const [reload, setReload] = useState(0)
  const base = `${app.prefix}/forms/${formId}/submissions`
  const query = params.toString()

  useEffect(() => {
    api<ListData>(`${base}${query ? `?${query}` : ''}`).then((response) => {
      setData(response)
      setSelected(new Set())
    })
  }, [base, query, reload])

  const remove = async () => {
    const body = new FormData()

    selected.forEach((id) => body.append('ids[]', String(id)))

    try {
      const result = await api<{ message: string }>(base, { method: 'DELETE', body })

      toast.success(result.message)
      setReload((value) => value + 1)
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : 'Error')
    } finally {
      setConfirm(false)
    }
  }

  const crumbs = [
    { label: t('dashboard'), to: `${app.prefix}` },
    { label: 'Forms', to: `${app.prefix}/forms` },
    { label: data?.form.title ?? '…', to: `${app.prefix}/forms/${formId}/edit` },
    { label: data?.title ?? t('forms.submissions.title') },
  ]

  const columns = data?.definitions.slice(0, 4) ?? []

  return (
    <Layout crumbs={crumbs}>
      <div className="page">
        <div className="page__head">
          <h1 className="page__title">{data?.title ?? t('forms.submissions.title')}</h1>
          <a className="btn btn--secondary btn--sm" href={`${base}/export`}>
            {t('forms.submissions.export')}
          </a>
        </div>

        {selected.size > 0 && data?.abilities.delete ? (
          <div className="bulk">
            <span>
              {selected.size} {t('table.selected')}
            </span>
            <Button variant="danger" size="sm" icon="trash" onClick={() => setConfirm(true)}>
              {t('actions.delete_selected')}
            </Button>
          </div>
        ) : null}

        {!data ? (
          <Spinner />
        ) : (
          <div className="table-wrap">
            <table className="table">
              <thead>
                <tr>
                  {data.abilities.delete ? <th className="table__check" /> : null}
                  {columns.map((column) => (
                    <th key={column.name}>{column.label}</th>
                  ))}
                  <th>{t('forms.submissions.submitted_at')}</th>
                  <th>{t('forms.submissions.ip')}</th>
                </tr>
              </thead>
              <tbody>
                {data.rows.length === 0 ? (
                  <tr>
                    <td colSpan={columns.length + 3} className="table__empty">
                      {t('table.no_records')}
                    </td>
                  </tr>
                ) : (
                  data.rows.map((row) => (
                    <tr key={row.id}>
                      {data.abilities.delete ? (
                        <td className="table__check">
                          <input
                            type="checkbox"
                            checked={selected.has(row.id)}
                            onChange={() =>
                              setSelected((current) => {
                                const next = new Set(current)

                                if (next.has(row.id)) {
                                  next.delete(row.id)
                                } else {
                                  next.add(row.id)
                                }

                                return next
                              })
                            }
                          />
                        </td>
                      ) : null}
                      {columns.map((column, index) => (
                        <td key={column.name}>
                          {index === 0 ? (
                            <Link className="cell-link" to={`${app.prefix}/forms/${formId}/submissions/${row.id}`}>
                              {text(row.data[column.name])}
                            </Link>
                          ) : (
                            text(row.data[column.name])
                          )}
                        </td>
                      ))}
                      <td>
                        {columns.length === 0 ? (
                          <Link className="cell-link" to={`${app.prefix}/forms/${formId}/submissions/${row.id}`}>
                            {text(row.created_at)}
                          </Link>
                        ) : (
                          text(row.created_at)
                        )}
                      </td>
                      <td>{text(row.ip)}</td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        )}

        {data ? (
          <div className="table-foot">
            <span className="muted">
              {data.meta.total} {t('forms.submissions.count')}
            </span>
            <Pagination page={data.meta.page} lastPage={data.meta.last_page} onChange={(page) => navigate(`${path}${buildQuery({ page })}`)} />
          </div>
        ) : null}
      </div>

      <ConfirmDialog
        open={confirm}
        title={t('actions.delete')}
        message={t('messages.bulk_delete_confirm')}
        confirmLabel={t('actions.delete')}
        cancelLabel={t('actions.cancel')}
        onConfirm={() => void remove()}
        onCancel={() => setConfirm(false)}
      />
    </Layout>
  )
}

export function SubmissionView({ formId, id }: { formId: string; id: string }) {
  const { app } = useApp()
  const t = useT()
  const toast = useToast()
  const { navigate } = useRouter()
  const [data, setData] = useState<ShowData | null>(null)
  const base = `${app.prefix}/forms/${formId}/submissions`

  useEffect(() => {
    api<ShowData>(`${base}/${id}`).then(setData)
  }, [base, id])

  const remove = async () => {
    try {
      const result = await api<{ message: string }>(`${base}/${id}`, { method: 'DELETE' })

      toast.success(result.message)
      navigate(`${app.prefix}/forms/${formId}/submissions`)
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : 'Error')
    }
  }

  const crumbs = [
    { label: t('dashboard'), to: `${app.prefix}` },
    { label: data?.form.title ?? '…', to: `${app.prefix}/forms/${formId}/edit` },
    { label: t('forms.submissions.title'), to: `${app.prefix}/forms/${formId}/submissions` },
    { label: `#${id}` },
  ]

  return (
    <Layout crumbs={crumbs}>
      <div className="page">
        <div className="page__head">
          <h1 className="page__title">{data?.title ?? t('forms.submissions.show')}</h1>
          {data?.abilities.delete ? (
            <Button variant="danger" size="sm" icon="trash" onClick={() => void remove()}>
              {t('actions.delete')}
            </Button>
          ) : null}
        </div>

        {!data ? (
          <Spinner />
        ) : (
          <dl className="card kv">
            {data.definitions.map((definition) => {
              const value = data.submission.data[definition.name]

              return (
                <div key={definition.name} className="kv__row">
                  <dt>{definition.label}</dt>
                  <dd>
                    {definition.type === 'file' && typeof value === 'string' && value !== '' ? (
                      <a href={`${base}/${id}/files/${definition.name}`}>{value.split('/').pop()}</a>
                    ) : (
                      text(value)
                    )}
                  </dd>
                </div>
              )
            })}
            <div className="kv__row">
              <dt>{t('forms.submissions.submitted_at')}</dt>
              <dd>{text(data.submission.created_at)}</dd>
            </div>
            <div className="kv__row">
              <dt>{t('forms.submissions.ip')}</dt>
              <dd>{text(data.submission.ip)}</dd>
            </div>
            {data.submission.user_agent ? (
              <div className="kv__row">
                <dt>User agent</dt>
                <dd>{data.submission.user_agent}</dd>
              </div>
            ) : null}
          </dl>
        )}
        <div className="page__foot">
          <LinkButton variant="secondary" to={`${app.prefix}/forms/${formId}/submissions`}>
            {t('actions.back')}
          </LinkButton>
        </div>
      </div>
    </Layout>
  )
}
