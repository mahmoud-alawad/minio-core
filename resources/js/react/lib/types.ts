export interface NavItem {
  label: string
  icon: string
  to: string | null
  href: string | null
  children: NavItem[]
}

export interface NavSection {
  label: string
  items: NavItem[]
}

export interface Bootstrap {
  app: { name: string; prefix: string }
  /** Set on the sign-in page, where no user (and none of the shell data) exists. */
  guest?: boolean
  login?: { action: string; email: string; errors: string[]; status: string }
  user: { id: number; name: string; email: string }
  /** True while the user still has to answer the two-factor challenge. */
  twoFactorPending?: boolean
  locale: string
  dir: 'ltr' | 'rtl'
  locales: { code: string; label: string }[]
  resources: Record<string, { uri: string; name: string }>
  navigation: NavSection[]
  strings: Record<string, unknown>
  /** Other language files (menus, media, forms...) the screens use. */
  extraStrings: Record<string, unknown>
  /** Public URL prefix of stored uploads, to display a stored path. */
  mediaBase: string
}

export interface Option {
  value: string
  label: string
}

export interface Abilities {
  view: boolean
  create: boolean
  update: boolean
  delete: boolean
  duplicate?: boolean
}

export interface ResourceInfo {
  name: string
  uri: string
  permission: string | null
}

export interface Column {
  name: string
  label: string
  type: string
  sortable: boolean
  searchable: boolean
  filterable: boolean
  indent: boolean
  filter: { type: string; options: Option[] }
}

export type Cell = string | number | boolean | null

export interface Row {
  id: number | string
  depth: number
  cells: Record<string, Cell>
}

export interface ListResponse {
  title: string
  resource: ResourceInfo
  abilities: Abilities
  columns: Column[]
  filters: Column[]
  rows: Row[]
  meta: {
    page: number
    last_page: number
    per_page: number
    total: number
    per_page_options: number[]
  }
  query: Record<string, unknown>
}

export interface FieldDef {
  name: string
  type: string
  input_type: string
  label?: string
  placeholder?: string
  help?: string
  description?: string
  translatable: boolean
  required: boolean
  tab: string
  width: 25 | 33 | 50 | 75 | 100
  sidebar: boolean
  panel: string | null
  options: Option[]
  relation_options?: (Option & { group: string | null })[]
  checked_value?: string | number
  unchecked_value?: string | number | null
  value?: string | number
  accept?: string
  rows?: number
  min?: number
  max?: number
  step?: number
  readonly?: boolean
  disabled?: boolean
  [key: string]: unknown
}

export type FieldValue = unknown

export interface FormResponse {
  title: string
  mode: 'create' | 'edit'
  id: number | string | null
  resource: ResourceInfo
  abilities: Abilities
  fields: FieldDef[]
  values: Record<string, FieldValue>
  locale: string
  locales: string[]
  timestamps: { created_at: string | null; updated_at: string | null } | null
  actions?: { label: string; url: string; method?: string }[]
  preview_url?: string | null
  draft?: { values: Record<string, FieldValue>; saved_at: string | null } | null
  revisions_count?: number
  nested?: NestedInfo | null
}

export interface NestedInfo {
  base: string
  rows: { id: number; name: string; label: string; type: string; required: boolean }[]
}

export interface MediaItem {
  id: number
  name: string
  url: string
  size: number
  is_image: boolean
  mime_type?: string
  thumb_url?: string
  alt?: Record<string, string>
  caption?: string | null
  width?: number | null
  height?: number | null
  focal_x?: number | null
  focal_y?: number | null
  folder_id?: number | null
  variants?: Record<string, string>
}

export interface MediaFolder {
  id: number
  name: string
  parent_id: number | null
  count: number
}

export interface DashboardResponse {
  range: number
  stats: {
    label: string
    icon: string
    count: number
    route: string
    manage: string
    active: boolean
  }[]
  labels: string[]
  visits: number[]
  totalViews: number
  prevViews: number
  topPages: { path?: string; title?: string; views?: number; [k: string]: unknown }[]
}
