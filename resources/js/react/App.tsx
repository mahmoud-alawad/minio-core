import { useApp, useT } from './lib/app'
import { Link, useRouter } from './lib/router'
import { Layout } from './shell/Layout'
import { Dashboard } from './views/Dashboard'
import { ListView } from './views/ListView'
import { DocumentView } from './views/DocumentView'
import { MediaView } from './views/MediaView'
import { MenuBuilder } from './views/MenuBuilder'
import { TrashView } from './views/TrashView'
import { SecurityView } from './views/SecurityView'
import { TwoFactorChallenge } from './views/TwoFactorChallenge'
import { SubmissionsView, SubmissionView } from './views/SubmissionsView'

function NotFound() {
  const { app } = useApp()
  const t = useT()

  return (
    <Layout crumbs={[{ label: t('dashboard'), to: app.prefix }, { label: '404' }]}>
      <div className="empty">
        <h1 className="page__title">404</h1>
        <p className="page__lead">
          <Link to={app.prefix}>{t('dashboard')}</Link>
        </p>
      </div>
    </Layout>
  )
}

export function App() {
  const { app, resources, twoFactorPending } = useApp()
  const { path } = useRouter()
  const t = useT()
  const base = app.prefix
  const segments = path.slice(base.length).split('/').filter(Boolean)

  if (twoFactorPending) {
    return <TwoFactorChallenge />
  }

  if (segments.length === 0) {
    return (
      <Layout crumbs={[{ label: t('dashboard') }]}>
        <Dashboard />
      </Layout>
    )
  }

  const [uri, second, third] = segments

  if (segments.length === 1 && uri === 'media') {
    return <MediaView />
  }

  if (segments.length === 2 && uri === 'pages' && second === 'trash') {
    return <TrashView />
  }

  if (segments.length === 1 && uri === 'security') {
    return <SecurityView />
  }

  if (segments.length === 1 && (uri === 'profile' || uri === 'mail-settings')) {
    return <DocumentView key={uri} uri={uri} singleton />
  }

  if (!resources[uri]) {
    return <NotFound />
  }

  if (segments.length === 1) {
    return <ListView key={uri} uri={uri} />
  }

  if (segments.length === 2 && second === 'create') {
    return <DocumentView key={`${uri}:create`} uri={uri} />
  }

  if (uri === 'forms' && third === 'submissions') {
    return segments.length === 3 ? <SubmissionsView key={second} formId={second} /> : <SubmissionView key={segments[3]} formId={second} id={segments[3]} />
  }

  if (uri === 'menus' && third === 'edit') {
    return <MenuBuilder key={second} id={second} />
  }

  if (segments.length === 3 && third === 'edit') {
    return <DocumentView key={`${uri}:${second}`} uri={uri} id={second} />
  }

  return <NotFound />
}
