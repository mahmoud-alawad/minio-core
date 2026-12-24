import { useEffect, useRef, useState } from 'react'
import type { Editor } from 'grapesjs'
import { Button } from '../components/ui'
import { useT } from '../lib/app'

export interface BuilderContent {
  html?: string
  css?: string
  project?: string
}

/** Drag & drop blocks offered in the builder sidebar. */
const BLOCKS: { id: string; label: string; category: string; content: string }[] = [
  { id: 'section', label: 'Section', category: 'Layout', content: '<section style="padding:48px 24px;"><div style="max-width:1100px;margin:0 auto;">Section</div></section>' },
  {
    id: 'columns-2',
    label: '2 columns',
    category: 'Layout',
    content:
      '<div style="display:flex;gap:24px;flex-wrap:wrap;"><div style="flex:1;min-width:240px;padding:12px;">Column 1</div><div style="flex:1;min-width:240px;padding:12px;">Column 2</div></div>',
  },
  {
    id: 'columns-3',
    label: '3 columns',
    category: 'Layout',
    content:
      '<div style="display:flex;gap:24px;flex-wrap:wrap;"><div style="flex:1;min-width:200px;padding:12px;">Column 1</div><div style="flex:1;min-width:200px;padding:12px;">Column 2</div><div style="flex:1;min-width:200px;padding:12px;">Column 3</div></div>',
  },
  { id: 'heading', label: 'Heading', category: 'Basic', content: '<h2>Heading</h2>' },
  { id: 'text', label: 'Text', category: 'Basic', content: '<p>Write your text here.</p>' },
  { id: 'image', label: 'Image', category: 'Basic', content: { type: 'image' } as unknown as string },
  { id: 'link', label: 'Link', category: 'Basic', content: '<a href="#">Link</a>' },
  {
    id: 'button',
    label: 'Button',
    category: 'Basic',
    content: '<a href="#" style="display:inline-block;padding:10px 22px;background:#111;color:#fff;border-radius:6px;text-decoration:none;">Button</a>',
  },
  {
    id: 'video',
    label: 'Video',
    category: 'Basic',
    content: { type: 'video', src: 'https://www.youtube.com/embed/', style: { height: '350px', width: '100%' } } as unknown as string,
  },
  {
    id: 'hero',
    label: 'Hero',
    category: 'Sections',
    content:
      '<section style="padding:96px 24px;text-align:center;background:#f4f4f5;"><div style="max-width:760px;margin:0 auto;"><h1>Headline</h1><p>A short supporting sentence that explains the page.</p><a href="#" style="display:inline-block;padding:12px 26px;background:#111;color:#fff;border-radius:6px;text-decoration:none;">Call to action</a></div></section>',
  },
]

/**
 * Visual page builder (GrapesJS). `initial` is only read on mount, so remount
 * with a `key` to load another locale's content.
 */
export function PageBuilderField({
  initial,
  disabled,
  onChange,
}: {
  initial: BuilderContent
  disabled?: boolean
  onChange: (content: BuilderContent) => void
}) {
  const t = useT()
  const holder = useRef<HTMLDivElement>(null)
  const callback = useRef(onChange)
  const [expanded, setExpanded] = useState(false)
  const [status, setStatus] = useState<'loading' | 'ready' | 'failed'>('loading')

  callback.current = onChange

  useEffect(() => {
    if (!holder.current) {
      return
    }

    // Own element per instance (StrictMode mounts effects twice in dev).
    const element = document.createElement('div')

    holder.current.appendChild(element)

    let ready = false
    let cancelled = false
    let timer: number | undefined
    let editor: Editor | null = null

    // GrapesJS is large: only fetched when the builder is actually opened.
    void Promise.all([import('grapesjs'), import('grapesjs/dist/css/grapes.min.css')]).then(([{ default: grapesjs }]) => {
      if (cancelled) {
        return
      }

      const instance = grapesjs.init({
        container: element,
        height: '100%',
        width: 'auto',
        fromElement: false,
        storageManager: false,
        undoManager: { trackSelection: false },
      })

      editor = instance
      setStatus('ready')

      BLOCKS.forEach((block) =>
        instance.Blocks.add(block.id, { label: block.label, category: block.category, content: block.content, attributes: { class: 'gjs-fonts gjs-f-b1' } }),
      )

      let project: unknown = null

      try {
        project = initial.project ? JSON.parse(initial.project) : null
      } catch {
        project = null
      }

      if (project) {
        instance.loadProjectData(project as Parameters<Editor['loadProjectData']>[0])
      } else if (initial.html) {
        instance.setComponents(initial.html)
        instance.setStyle(initial.css ?? '')
      }

      instance.on('load', () => {
        ready = true
      })
      instance.on('update', () => {
        if (!ready) {
          return
        }

        window.clearTimeout(timer)
        timer = window.setTimeout(() => {
          callback.current({ html: instance.getHtml(), css: instance.getCss() ?? '', project: JSON.stringify(instance.getProjectData()) })
        }, 250)
      })
    }).catch((error: unknown) => {
      console.error('Page builder failed to load', error)

      if (!cancelled) {
        setStatus('failed')
      }
    })

    return () => {
      cancelled = true
      window.clearTimeout(timer)
      editor?.destroy()
      editor = null
      element.remove()
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  return (
    <div className={`pagebuilder${expanded ? ' is-expanded' : ''}${disabled ? ' is-disabled' : ''}`}>
      <div className="pagebuilder__bar">
        <Button variant="secondary" size="sm" icon={expanded ? 'x' : 'external'} onClick={() => setExpanded(!expanded)}>
          {expanded ? t('pages.fields.builder_exit_fullscreen') : t('pages.fields.builder_fullscreen')}
        </Button>
      </div>
      {status === 'failed' ? <p className="field__error">{t('pages.fields.builder_load_failed')}</p> : null}
      <div ref={holder} className="pagebuilder__canvas" />
    </div>
  )
}
