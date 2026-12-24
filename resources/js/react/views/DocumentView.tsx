import { useCallback, useEffect, useMemo, useState } from 'react'
import { api, ApiError } from '../lib/api'
import { useApp, useT } from '../lib/app'
import { setLeaveGuard, useRouter } from '../lib/router'
import { useToast } from '../lib/toast'
import { Icon } from '../components/Icon'
import { Button, Collapsible, ConfirmDialog, LinkButton, Popover, Spinner, Tabs } from '../components/ui'
import { Layout } from '../shell/Layout'
import { FieldRenderer } from '../fields/FieldRenderer'
import { FormContext, errorAt } from '../fields/context'
import { buildFormData } from '../lib/serialize'
import { NestedEditor } from './NestedEditor'
import { LivePreview, VersionsPanel } from './PageHistory'
import type { FieldDef, FieldValue, FormResponse } from '../lib/types'

/** `singleton` serves a settings-style screen (profile, mail settings) instead of a resource. */
export function DocumentView({ uri, id, singleton = false }: { uri: string; id?: string; singleton?: boolean }) {
  const { app } = useApp()
  const t = useT()
  const toast = useToast()
  const { navigate } = useRouter()
  const [form, setForm] = useState<FormResponse | null>(null)
  const [values, setValues] = useState<Record<string, FieldValue>>({})
  const [files, setFiles] = useState<Record<string, File>>({})
  const [removed, setRemoved] = useState<Set<string>>(new Set())
  const [mediaIds, setMediaIds] = useState<Record<string, number>>({})
  const [errors, setErrors] = useState<Record<string, string[]>>({})
  const [saving, setSaving] = useState(false)
  const [dirty, setDirty] = useState(false)
  const [loadError, setLoadError] = useState<string | null>(null)
  const [tab, setTab] = useState('')
  const [docView, setDocView] = useState<'edit' | 'versions'>('edit')
  const [confirmDelete, setConfirmDelete] = useState(false)
  const [deleting, setDeleting] = useState(false)
  const [reloadKey, setReloadKey] = useState(0)
  const [draftSavedAt, setDraftSavedAt] = useState<string | null>(null)
  const [syncedValues, setSyncedValues] = useState<unknown>(null)
  const [pendingDraft, setPendingDraft] = useState<FormResponse['draft']>(null)
  const [showPreview, setShowPreview] = useState(false)
  const [previewVersion, setPreviewVersion] = useState(0)

  const isEdit = singleton || id !== undefined
  const endpoint = singleton
    ? `${app.prefix}/${uri}`
    : isEdit
      ? `${app.prefix}/${uri}/${id}/edit`
      : `${app.prefix}/${uri}/create`

  useEffect(() => {
    const controller = new AbortController()

    setForm(null)
    setLoadError(null)
    setErrors({})
    setFiles({})
    setRemoved(new Set())
    setMediaIds({})
    setDirty(false)

    api<FormResponse>(endpoint, { signal: controller.signal })
      .then((response) => {
        setForm(response)
        setValues(response.values)
        setPendingDraft(response.draft ?? null)
        setDraftSavedAt(response.draft?.saved_at ?? null)
        setTab((current) => current || (response.fields[0]?.tab ?? 'general'))
      })
      .catch((reason: unknown) => {
        if ((reason as Error).name !== 'AbortError') {
          setLoadError(reason instanceof ApiError ? reason.message : 'Error')
        }
      })

    return () => controller.abort()
  }, [endpoint, reloadKey])

  const supportsDraft = isEdit && !singleton && form !== null && 'draft' in form
  const draftUrl = `${app.prefix}/${uri}/${id}/draft`

  const saveDraft = useCallback(
    async (silent: boolean) => {
      if (!supportsDraft) {
        return
      }

      try {
        const result = await api<{ message: string; saved_at: string }>(draftUrl, { method: 'POST', body: { values } })

        setDraftSavedAt(result.saved_at)
        setSyncedValues(values)
        setPreviewVersion((current) => current + 1)

        if (!silent) {
          toast.success(result.message)
        }
      } catch (reason) {
        if (!silent) {
          toast.error(reason instanceof ApiError ? reason.message : 'Error')
        }
      }
    },
    [supportsDraft, draftUrl, values, toast],
  )

  useEffect(() => {
    if (!supportsDraft || !dirty || syncedValues === values) {
      return
    }

    const timer = window.setTimeout(() => void saveDraft(true), 4000)

    return () => window.clearTimeout(timer)
  }, [supportsDraft, dirty, values, syncedValues, saveDraft])

  const discardDraft = async () => {
    try {
      await api(draftUrl, { method: 'DELETE' })
    } catch {
      // Nothing to discard.
    }

    setPendingDraft(null)
    setDraftSavedAt(null)
    setReloadKey((current) => current + 1)
    setDirty(false)
  }

  useEffect(() => {
    if (!dirty || syncedValues === values) {
      return
    }

    const warn = (event: BeforeUnloadEvent) => event.preventDefault()

    window.addEventListener('beforeunload', warn)
    setLeaveGuard(() => t('messages.leave_confirm'))

    return () => {
      window.removeEventListener('beforeunload', warn)
      setLeaveGuard(null)
    }
  }, [dirty, values, syncedValues])

  const save = useCallback(async () => {
    if (!form || saving) {
      return
    }

    setSaving(true)
    setErrors({})

    try {
      const body = buildFormData(form.fields, values, { files, removed, mediaIds, locale: form.locale })
      const url = singleton ? `${app.prefix}/${uri}` : isEdit ? `${app.prefix}/${uri}/${id}` : `${app.prefix}/${uri}`
      const result = await api<{ message: string; id: number | string }>(url, {
        method: isEdit ? 'PUT' : 'POST',
        body,
      })

      setDirty(false)
      setDraftSavedAt(null)
      setPendingDraft(null)
      toast.success(result.message)

      if (isEdit) {
        const refreshed = await api<FormResponse>(endpoint)

        setForm(refreshed)
        setValues(refreshed.values)
        setFiles({})
        setRemoved(new Set())
        setMediaIds({})
      } else {
        setLeaveGuard(null)
        navigate(`${app.prefix}/${uri}/${result.id}/edit`, { replace: true })
      }
    } catch (reason) {
      if (reason instanceof ApiError && reason.status === 422) {
        setErrors(reason.errors)
        toast.error(t('form.validation_error'))

        // Jump to the first tab holding an invalid field.
        const bad = form.fields.find((field) => errorAt(reason.errors, field.name, form.locale))

        if (bad) {
          setTab(bad.sidebar ? tab : bad.tab)
        }
      } else {
        toast.error(reason instanceof ApiError ? reason.message : 'Error')
      }
    } finally {
      setSaving(false)
    }
  }, [form, saving, values, files, removed, mediaIds, isEdit, singleton, app.prefix, uri, id, endpoint, navigate, toast, t, tab])

  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if ((event.ctrlKey || event.metaKey) && !event.altKey && event.key.toLowerCase() === 's') {
        event.preventDefault()
        void save()
      }
    }

    document.addEventListener('keydown', onKey)

    return () => document.removeEventListener('keydown', onKey)
  }, [save])

  const runAction = async (action: { url: string; method?: string }) => {
    try {
      const result = await api<{ message: string }>(action.url, {
        method: 'POST',
      })

      toast.success(result.message)
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : 'Error')
    }
  }

  const remove = async () => {
    setDeleting(true)

    try {
      const result = await api<{ message: string }>(`${app.prefix}/${uri}/${id}`, { method: 'DELETE' })

      setDirty(false)
      toast.success(result.message)
      setLeaveGuard(null)
      navigate(`${app.prefix}/${uri}`)
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : 'Error')
      setConfirmDelete(false)
    } finally {
      setDeleting(false)
    }
  }

  const mainFields = useMemo(() => (form?.fields ?? []).filter((field) => !field.sidebar), [form])
  const sideFields = useMemo(() => (form?.fields ?? []).filter((field) => field.sidebar), [form])
  const tabs = useMemo(() => {
    const ids = [...new Set(mainFields.map((field) => field.tab))]

    return ids.map((tabId) => ({
      id: tabId,
      label: t(`form.tab_${tabId}`) === `tab ${tabId}`.replace(/_/g, ' ') ? tabId.replace(/[_-]/g, ' ') : t(`form.tab_${tabId}`),
      count: mainFields.filter((field) => field.tab === tabId && errorAt(errors, field.name, form?.locale ?? '')).length,
    }))
  }, [mainFields, errors, form, t])

  const listCrumb = { label: form?.title ?? uri, to: `${app.prefix}/${uri}` }
  const crumbs = singleton
    ? [{ label: t('dashboard'), to: `${app.prefix}` }, { label: form?.title ?? uri }]
    : [
        { label: t('dashboard'), to: `${app.prefix}` },
        listCrumb,
        { label: isEdit ? t('actions.edit') : t('actions.create') },
      ]

  if (loadError) {
    return (
      <Layout crumbs={crumbs}>
        <div className="notice notice--error">{loadError}</div>
      </Layout>
    )
  }

  if (!form) {
    return (
      <Layout crumbs={crumbs}>
        <Spinner />
      </Layout>
    )
  }

  const canSave = isEdit ? form.abilities.update : form.abilities.create

  const duplicate = async () => {
    try {
      const result = await api<{ message: string; id: number }>(`${app.prefix}/${uri}/${id}/duplicate`, { method: 'POST' })

      toast.success(result.message)
      setLeaveGuard(null)
      navigate(`${app.prefix}/${uri}/${result.id}/edit`)
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : t('actions.error'))
    }
  }

  const renderField = (field: FieldDef) => (
    <div key={field.name} className="doc__cell" style={{ '--span': field.width } as React.CSSProperties}>
      <FieldRenderer
        field={field}
        path={field.name}
        value={values[field.name]}
        onChange={(value) => {
          setValues((current) => ({ ...current, [field.name]: value }))
          setDirty(true)
        }}
      />
    </div>
  )

  const formContext = {
    locale: form.locale,
    errors,
    disabled: !canSave,
    files,
    setFile: (path: string, file: File | null) => {
      setFiles((current) => {
        const next = { ...current }

        if (file) {
          next[path] = file
        } else {
          delete next[path]
        }

        return next
      })
      setDirty(true)
    },
    mediaIds,
    setMediaId: (path: string, id: number | null) =>
      setMediaIds((current) => {
        const next = { ...current }

        if (id) {
          next[path] = id
        } else {
          delete next[path]
        }

        return next
      }),
    removed,
    setRemoved: (path: string, remove: boolean) =>
      setRemoved((current) => {
        const next = new Set(current)

        if (remove) {
          next.add(path)
        } else {
          next.delete(path)
        }

        return next
      }),
  }

  const panels = new Map<string, FieldDef[]>()

  sideFields.forEach((field) => {
    const name = field.panel ?? ''

    panels.set(name, [...(panels.get(name) ?? []), field])
  })

  const entryTitle =
    [values.title, values.name, values.label]
      .map((value) => (value && typeof value === 'object' && !Array.isArray(value) ? ((value as Record<string, unknown>)[form?.locale ?? ''] ?? Object.values(value)[0]) : value))
      .find((value): value is string => typeof value === 'string' && value !== '') ?? ''

  return (
    <Layout crumbs={crumbs}>
      <FormContext.Provider value={formContext}>
      <form
        className="doc"
        onSubmit={(event) => {
          event.preventDefault()
          void save()
        }}
        noValidate
      >
        <header className="doc__head">
          <h1 className="page__title">{singleton ? form.title : isEdit ? entryTitle || form.title : t('actions.create')}</h1>
          {isEdit && !singleton ? (
            <nav className="doc-tabs" aria-label={form.title}>
              <button type="button" className={`doc-tab${docView === 'edit' ? ' is-active' : ''}`} onClick={() => setDocView('edit')}>
                {t('doc_tabs.edit')}
              </button>
              {supportsDraft && form.abilities.view ? (
                <button type="button" className={`doc-tab${docView === 'versions' ? ' is-active' : ''}`} onClick={() => setDocView('versions')}>
                  {t('doc_tabs.versions')}
                  {form.revisions_count ? <span className="tabs__count">{form.revisions_count}</span> : null}
                </button>
              ) : null}
              <a className="doc-tab" href={endpoint} target="_blank" rel="noopener">
                {t('doc_tabs.api')}
              </a>
            </nav>
          ) : null}
        </header>

        <div className="doc__bar">
          <div className="doc__bar-meta">
            {dirty ? (
              <span>
                <strong>{draftSavedAt && syncedValues === values ? t('pages.draft.autosaved') : t('messages.unsaved_changes').split('.')[0]}</strong>
              </span>
            ) : null}
            {isEdit && form.timestamps?.updated_at ? (
              <span>
                {t('form.updated_at')}: <strong>{new Date(form.timestamps.updated_at).toLocaleString()}</strong>
              </span>
            ) : null}
            {isEdit && form.timestamps?.created_at ? (
              <span>
                {t('roles.created_at')}: <strong>{new Date(form.timestamps.created_at).toLocaleString()}</strong>
              </span>
            ) : null}
            {!isEdit ? <span>{t('actions.create')}</span> : null}
          </div>
          <div className="doc__bar-actions">
            {isEdit && form.preview_url ? (
              <a
                className="btn btn--secondary"
                href={`${form.preview_url}${form.preview_url.includes('?') ? '&' : '?'}locale=${encodeURIComponent(form.locale)}`}
                target="_blank"
                rel="noopener"
              >
                {t('actions.preview')}
              </a>
            ) : null}
            {supportsDraft && canSave ? (
              <Button variant="secondary" onClick={() => void saveDraft(false)}>
                {t('pages.draft.save')}
              </Button>
            ) : null}
            {canSave ? (
              <Button type="submit" loading={saving} title={t('form.press_to_save')}>
                {saving ? t('actions.saving') : t('actions.save')}
              </Button>
            ) : null}
            {(form.actions ?? []).length > 0 || supportsDraft || (isEdit && !singleton && (form.abilities.duplicate || form.abilities.delete)) ? (
              <Popover
                trigger={({ toggle }) => (
                  <button type="button" className="icon-btn" aria-label={t('table.actions')} onClick={toggle}>
                    <Icon name="more-vertical" size={16} />
                  </button>
                )}
              >
                {(close) => (
                  <div className="menu">
                    {(form.actions ?? []).map((action) => (
                      <button
                        key={action.url}
                        type="button"
                        className="menu__item"
                        onClick={() => {
                          close()
                          void runAction(action)
                        }}
                      >
                        {action.label}
                      </button>
                    ))}
                    {supportsDraft && canSave ? (
                      <button
                        type="button"
                        className="menu__item"
                        onClick={() => {
                          close()
                          setShowPreview((current) => !current)
                        }}
                      >
                        {t('pages.draft.live_preview')}
                      </button>
                    ) : null}
                    {isEdit && !singleton && form.abilities.duplicate ? (
                      <button
                        type="button"
                        className="menu__item"
                        onClick={() => {
                          close()
                          void duplicate()
                        }}
                      >
                        {t('table.duplicate')}
                      </button>
                    ) : null}
                    {isEdit && !singleton && form.abilities.delete ? (
                      <button
                        type="button"
                        className="menu__item menu__item--danger"
                        onClick={() => {
                          close()
                          setConfirmDelete(true)
                        }}
                      >
                        {t('actions.delete')}
                      </button>
                    ) : null}
                  </div>
                )}
              </Popover>
            ) : null}
          </div>
        </div>

        {pendingDraft ? (
          <div className="notice notice--info draftbar">
            <span>
              {t('pages.draft.found')} {pendingDraft.saved_at ? new Date(pendingDraft.saved_at).toLocaleString() : ''}
            </span>
            <span className="draftbar__actions">
              <Button
                variant="secondary"
                size="sm"
                onClick={() => {
                  setValues((current) => ({ ...current, ...pendingDraft.values }))
                  setDirty(true)
                  setPendingDraft(null)
                }}
              >
                {t('pages.draft.restore')}
              </Button>
              <Button variant="secondary" size="sm" onClick={() => void discardDraft()}>
                {t('pages.draft.discard')}
              </Button>
            </span>
          </div>
        ) : null}

        {docView === 'versions' && supportsDraft ? (
          <div className="doc__versions">
            <VersionsPanel base={`${app.prefix}/${uri}/${id}`} refreshKey={reloadKey + (form.revisions_count ?? 0)} onRestored={() => setReloadKey((current) => current + 1)} />
          </div>
        ) : null}

        <div className={`doc__layout${showPreview ? ' doc__layout--split' : ''}`} hidden={docView === 'versions' && supportsDraft}>
          <div className="doc__main-col">
          <div className="doc__main">
            {tabs.length > 1 ? <Tabs tabs={tabs} active={tab} onChange={setTab} /> : null}
            <div className="doc__grid">
              {mainFields.filter((field) => tabs.length <= 1 || field.tab === tab).map(renderField)}
            </div>
          </div>

          {form.nested ? (
            <NestedEditor
              nested={form.nested}
              title={t('form.nested_editor')}
              onChanged={() => void api<FormResponse>(endpoint).then((fresh) => setForm((current) => (current ? { ...current, nested: fresh.nested } : fresh)))}
            />
          ) : null}
          </div>

          {showPreview && form.preview_url ? (
            <LivePreview url={`${form.preview_url}${form.preview_url.includes('?') ? '&' : '?'}locale=${encodeURIComponent(form.locale)}&draft=1`} version={previewVersion} />
          ) : null}

          <aside className="doc__side">
            {[...panels.entries()].map(([name, fields]) => (
              <Collapsible key={name} title={name || t('form.information')}>
                {fields.map(renderField)}
              </Collapsible>
            ))}

            {isEdit && !singleton && uri === 'forms' ? (
              <Collapsible title={t('forms.submissions.title')}>
                <LinkButton variant="secondary" size="sm" to={`${app.prefix}/forms/${id}/submissions`}>
                  {t('forms.submissions.title')}
                </LinkButton>
              </Collapsible>
            ) : null}

            {form.timestamps ? (
              <Collapsible title={t('form.information')} defaultOpen>
                <dl className="meta">
                  <dt>{t('roles.created_at')}</dt>
                  <dd>{form.timestamps.created_at ? new Date(form.timestamps.created_at).toLocaleString() : '—'}</dd>
                  <dt>{t('form.updated_at')}</dt>
                  <dd>{form.timestamps.updated_at ? new Date(form.timestamps.updated_at).toLocaleString() : '—'}</dd>
                </dl>
              </Collapsible>
            ) : null}

          </aside>
        </div>
      </form>
      </FormContext.Provider>

      <ConfirmDialog
        open={confirmDelete}
        title={t('actions.delete')}
        message={t('messages.delete_confirm')}
        confirmLabel={t('actions.delete')}
        cancelLabel={t('actions.cancel')}
        busy={deleting}
        onConfirm={() => void remove()}
        onCancel={() => setConfirmDelete(false)}
      />
    </Layout>
  )
}
