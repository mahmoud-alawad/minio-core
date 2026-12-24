import { Popover } from '../components/ui'
import { Icon } from '../components/Icon'
import { useT } from '../lib/app'
import type { FieldDef, FieldValue } from '../lib/types'
import { useForm } from './context'
import { PageBuilderField, type BuilderContent } from './PageBuilderField'
import { move, RowShell, SubFields } from './Repeater'

/** Blocks keep a stable id so translations can be merged across reorders. */
function newBlockId(): string {
  return window.crypto?.randomUUID ? window.crypto.randomUUID() : `b-${Date.now()}-${Math.random().toString(16).slice(2)}`
}

interface Block {
  id?: string
  type: string
  data?: Record<string, FieldValue>
}

interface Content {
  mode?: 'blocks' | 'builder'
  builder?: Record<string, BuilderContent>
  blocks?: Block[]
}

interface BlockType {
  key: string
  label: string
  fields: FieldDef[]
}

/** Page content: either an ordered list of typed blocks or the visual page builder. */
export function ContentBuilder({
  field,
  value,
  path,
  onChange,
}: {
  field: FieldDef
  value: FieldValue
  path: string
  onChange: (value: FieldValue) => void
}) {
  const t = useT()
  const { locale, disabled } = useForm()
  const content: Content = value && typeof value === 'object' && !Array.isArray(value) ? (value as Content) : {}
  const mode = content.mode === 'builder' ? 'builder' : 'blocks'
  const blocks = content.blocks ?? []
  const blockTypes = (field.block_types as BlockType[] | undefined) ?? []
  const update = (changes: Partial<Content>) => onChange({ ...content, ...changes })

  return (
    <div className="field">
      <h3 className="field__heading">{field.label}</h3>

      <div className="segmented" role="radiogroup">
        {(['blocks', 'builder'] as const).map((option) => (
          <label key={option} className={`segmented__item${mode === option ? ' is-active' : ''}`}>
            <input
              type="radio"
              className="sr-only"
              checked={mode === option}
              disabled={disabled}
              onChange={() => update({ mode: option })}
            />
            {t(`pages.fields.content_mode_${option}`)}
          </label>
        ))}
      </div>

      {mode === 'builder' ? (
        <PageBuilderField
          key={locale}
          initial={content.builder?.[locale] ?? {}}
          disabled={disabled}
          onChange={(builder) => update({ builder: { ...(content.builder ?? {}), [locale]: builder } })}
        />
      ) : (
        <div className="rows">
          {blocks.map((block, index) => {
            const blockType = blockTypes.find((candidate) => candidate.key === block.type)

            if (!blockType) {
              return null
            }

            return (
              <RowShell
                key={block.id || `new-${index}`}
                title={blockType.label}
                onUp={index > 0 ? () => update({ blocks: move(blocks, index, index - 1) }) : undefined}
                onDown={index < blocks.length - 1 ? () => update({ blocks: move(blocks, index, index + 1) }) : undefined}
                onRemove={() => update({ blocks: blocks.filter((_, i) => i !== index) })}
              >
                {blockType.fields.length === 0 ? (
                  <p className="muted">{t('block_types.field.empty')}</p>
                ) : (
                  <SubFields
                    fields={blockType.fields}
                    row={block.data ?? {}}
                    basePath={`${path}.blocks.${index}.data`}
                    onChange={(data) => update({ blocks: blocks.map((current, i) => (i === index ? { ...current, data } : current)) })}
                  />
                )}
              </RowShell>
            )
          })}

          {disabled ? null : blockTypes.length === 0 ? (
            <p className="muted">{t('pages.fields.content_no_block_types')}</p>
          ) : (
            <Popover
              align="start"
              trigger={({ toggle }) => (
                <button type="button" className="add-row" onClick={toggle}>
                  <span className="add-row__icon">
                    <Icon name="plus" size={14} />
                  </span>
                  {t('pages.fields.content_add_block')}
                </button>
              )}
            >
              {(close) => (
                <ul className="menu">
                  {blockTypes.map((blockType) => (
                    <li key={blockType.key}>
                      <button
                        type="button"
                        className="menu__item"
                        onClick={() => {
                          close()
                          update({ mode: 'blocks', blocks: [...blocks, { id: newBlockId(), type: blockType.key, data: {} }] })
                        }}
                      >
                        {blockType.label}
                      </button>
                    </li>
                  ))}
                </ul>
              )}
            </Popover>
          )}
        </div>
      )}
    </div>
  )
}
