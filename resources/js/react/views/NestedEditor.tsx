import { useEffect, useState } from 'react'
import { api, ApiError } from '../lib/api'
import { useT } from '../lib/app'
import { useToast } from '../lib/toast'
import { Icon } from '../components/Icon'
import { Badge, Button, ConfirmDialog, Drawer, Spinner } from '../components/ui'
import { FormContext, errorAt } from '../fields/context'
import { FieldRenderer } from '../fields/FieldRenderer'
import { buildFormData } from '../lib/serialize'
import type { FieldValue, FormResponse, NestedInfo } from '../lib/types'

/** Create/edit one nested row (a form, block or custom field) in a drawer. */
function RowDrawer({
  base,
  rowId,
  onClose,
  onSaved,
}: {
  base: string
  rowId: number | null
  onClose: () => void
  onSaved: () => void
}) {
  const t = useT()
  const toast = useToast()
  const [form, setForm] = useState<FormResponse | null>(null)
  const [values, setValues] = useState<Record<string, FieldValue>>({})
  const [errors, setErrors] = useState<Record<string, string[]>>({})
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    api<FormResponse>(rowId === null ? `${base}/create` : `${base}/${rowId}/edit`).then((response) => {
      setForm(response)
      setValues(response.values)
    })
  }, [base, rowId])

  const save = async () => {
    if (!form) {
      return
    }

    setSaving(true)
    setErrors({})

    try {
      const body = buildFormData(form.fields, values, { files: {}, removed: new Set(), locale: form.locale })
      const result = await api<{ message: string }>(rowId === null ? base : `${base}/${rowId}`, {
        method: rowId === null ? 'POST' : 'PUT',
        body,
      })

      toast.success(result.message)
      onSaved()
    } catch (reason) {
      if (reason instanceof ApiError && reason.status === 422) {
        setErrors(reason.errors)
      } else {
        toast.error(reason instanceof ApiError ? reason.message : 'Error')
      }
    } finally {
      setSaving(false)
    }
  }

  return (
    <Drawer
      open
      title={form?.title ?? ''}
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>
            {t('actions.cancel')}
          </Button>
          <Button loading={saving} onClick={() => void save()}>
            {t('actions.save')}
          </Button>
        </>
      }
    >
      {form ? (
        <FormContext.Provider
          value={{
            locale: form.locale,
            errors,
            disabled: false,
            files: {},
            setFile: () => undefined,
            removed: new Set(),
            setRemoved: () => undefined,
            mediaIds: {},
            setMediaId: () => undefined,
          }}
        >
          <div className="stack">
            {form.fields.map((field) => (
              <FieldRenderer
                key={field.name}
                field={field}
                path={field.name}
                value={values[field.name]}
                onChange={(value) => setValues((current) => ({ ...current, [field.name]: value }))}
              />
            ))}
            {Object.keys(errors).length > 0 && !form.fields.some((field) => errorAt(errors, field.name, form.locale)) ? (
              <p className="field__error">{Object.values(errors)[0][0]}</p>
            ) : null}
          </div>
        </FormContext.Provider>
      ) : (
        <Spinner />
      )}
    </Drawer>
  )
}

/** The fields nested under a form, block type or field group, managed in drawers. */
export function NestedEditor({
  nested,
  title,
  onChanged,
}: {
  nested: NestedInfo
  title: string
  onChanged: () => void
}) {
  const t = useT()
  const toast = useToast()
  const [editing, setEditing] = useState<number | null | undefined>(undefined)
  const [removing, setRemoving] = useState<number | null>(null)

  const remove = async () => {
    if (removing === null) {
      return
    }

    try {
      const result = await api<{ message: string }>(`${nested.base}/${removing}`, { method: 'DELETE' })

      toast.success(result.message)
      onChanged()
    } catch (reason) {
      toast.error(reason instanceof ApiError ? reason.message : 'Error')
    } finally {
      setRemoving(null)
    }
  }

  return (
    <section className="card nested">
      <div className="card__head">
        <h2 className="card__title card__title--sm">{title}</h2>
        <Button size="sm" variant="secondary" icon="plus" onClick={() => setEditing(null)}>
          {t('actions.add')}
        </Button>
      </div>

      {nested.rows.length === 0 ? (
        <p className="muted">{t('table.no_records')}</p>
      ) : (
        <ul className="nested__list">
          {nested.rows.map((row) => (
            <li key={row.id} className="nested__row">
              <button type="button" className="nested__main" onClick={() => setEditing(row.id)}>
                <strong>{row.label}</strong>
                <span className="muted">{row.name}</span>
              </button>
              <Badge>{row.type}</Badge>
              {row.required ? <Badge tone="warning">*</Badge> : null}
              <button type="button" className="icon-btn" aria-label={t('actions.delete')} onClick={() => setRemoving(row.id)}>
                <Icon name="trash" size={16} />
              </button>
            </li>
          ))}
        </ul>
      )}

      {editing !== undefined ? (
        <RowDrawer
          base={nested.base}
          rowId={editing}
          onClose={() => setEditing(undefined)}
          onSaved={() => {
            setEditing(undefined)
            onChanged()
          }}
        />
      ) : null}

      <ConfirmDialog
        open={removing !== null}
        title={t('actions.delete')}
        message={t('messages.delete_confirm')}
        confirmLabel={t('actions.delete')}
        cancelLabel={t('actions.cancel')}
        onConfirm={() => void remove()}
        onCancel={() => setRemoving(null)}
      />
    </section>
  )
}
