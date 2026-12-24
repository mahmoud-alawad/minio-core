import { useEffect, useState, type FormEvent } from 'react'
import { api, ApiError } from '../lib/api'
import { useApp, useT } from '../lib/app'
import { useToast } from '../lib/toast'
import { Button, Spinner } from '../components/ui'
import { Layout } from '../shell/Layout'

interface Token {
  id: number
  name: string
  abilities: string[]
  last_used_at: string | null
  expires_at: string | null
  created_at: string | null
}

interface SecurityState {
  two_factor: { enabled: boolean; pending_setup: boolean; recovery_codes_left: number }
  tokens: Token[]
  abilities: string[]
  setup?: { secret: string; uri: string }
  recovery_codes?: string[]
  plain_token?: string
}

function errorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    return Object.values(error.errors)[0]?.[0] ?? error.message
  }

  return (error as Error).message
}

/** Two-factor authentication and personal API tokens of the signed-in user. */
export function SecurityView() {
  const { app } = useApp()
  const t = useT()
  const toast = useToast()
  const url = `${app.prefix}/security`
  const [state, setState] = useState<SecurityState | null>(null)
  const [setup, setSetup] = useState<SecurityState['setup']>()
  const [recovery, setRecovery] = useState<string[]>([])
  const [code, setCode] = useState('')
  const [password, setPassword] = useState('')
  const [confirmDisable, setConfirmDisable] = useState(false)
  const [tokenName, setTokenName] = useState('')
  const [withDrafts, setWithDrafts] = useState(false)
  const [expires, setExpires] = useState('')
  const [plainToken, setPlainToken] = useState('')
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    api<SecurityState>(url).then(setState).catch((error) => toast.error(errorMessage(error)))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const run = async (action: () => Promise<SecurityState>, after?: (next: SecurityState) => void) => {
    setBusy(true)

    try {
      const next = await action()
      setState(next)
      after?.(next)
    } catch (error) {
      toast.error(errorMessage(error))
    } finally {
      setBusy(false)
    }
  }

  const startSetup = () => run(() => api<SecurityState>(`${url}/two-factor`, { method: 'POST', body: {} }), (next) => setSetup(next.setup))

  const confirmSetup = (event: FormEvent) => {
    event.preventDefault()
    void run(
      () => api<SecurityState>(`${url}/two-factor/confirm`, { method: 'POST', body: { code } }),
      (next) => {
        setRecovery(next.recovery_codes ?? [])
        setSetup(undefined)
        setCode('')
      },
    )
  }

  const disable = (event: FormEvent) => {
    event.preventDefault()
    void run(
      () => api<SecurityState>(`${url}/two-factor`, { method: 'DELETE', body: { password } }),
      () => {
        setPassword('')
        setConfirmDisable(false)
        setRecovery([])
      },
    )
  }

  const createToken = (event: FormEvent) => {
    event.preventDefault()
    void run(
      () =>
        api<SecurityState>(`${url}/tokens`, {
          method: 'POST',
          body: { name: tokenName, abilities: withDrafts ? ['read', 'drafts'] : ['read'], expires_in_days: expires ? Number(expires) : null },
        }),
      (next) => {
        setPlainToken(next.plain_token ?? '')
        setTokenName('')
        setExpires('')
      },
    )
  }

  const removeToken = (id: number) => run(() => api<SecurityState>(`${url}/tokens/${id}`, { method: 'DELETE' }))

  const secretGroups = setup?.secret.match(/.{1,4}/g)?.join(' ') ?? ''

  return (
    <Layout crumbs={[{ label: t('dashboard'), to: app.prefix }, { label: t('security.title') }]}>
      <div className="page">
        <div className="page__head">
          <h1 className="page__title">{t('security.title')}</h1>
        </div>

        {!state ? (
          <Spinner />
        ) : (
          <div className="security">
            <section className="card">
              <div className="card__head">
                <h2 className="card__title">{t('security.two_factor.title')}</h2>
                <span className={`badge badge--${state.two_factor.enabled ? 'success' : 'neutral'}`}>
                  {state.two_factor.enabled ? t('security.two_factor.enabled') : t('security.two_factor.disabled')}
                </span>
              </div>

              {recovery.length > 0 ? (
                <div className="notice">
                  <p>{t('security.two_factor.recovery_save')}</p>
                  <pre className="security__codes">{recovery.join('\n')}</pre>
                </div>
              ) : null}

              {setup ? (
                <form className="security__form" onSubmit={confirmSetup}>
                  <p className="field__help">{t('security.two_factor.setup_help')}</p>
                  <div className="field">
                    <span className="field__label">{t('security.two_factor.setup_key')}</span>
                    <code className="security__secret">{secretGroups}</code>
                    <a className="field__help" href={setup.uri}>
                      {t('security.two_factor.open_app')}
                    </a>
                  </div>
                  <div className="field">
                    <label className="field__label" htmlFor="tf-code">
                      {t('security.two_factor.code')}
                    </label>
                    <input id="tf-code" className="input" inputMode="numeric" autoComplete="one-time-code" maxLength={7} value={code} onChange={(event) => setCode(event.target.value)} />
                  </div>
                  <Button type="submit" loading={busy}>
                    {t('security.two_factor.confirm')}
                  </Button>
                </form>
              ) : state.two_factor.enabled ? (
                confirmDisable ? (
                  <form className="security__form" onSubmit={disable}>
                    <div className="field">
                      <label className="field__label" htmlFor="tf-password">
                        {t('security.password')}
                      </label>
                      <input id="tf-password" type="password" className="input" autoComplete="current-password" value={password} onChange={(event) => setPassword(event.target.value)} />
                    </div>
                    <Button type="submit" variant="danger" loading={busy}>
                      {t('security.two_factor.disable')}
                    </Button>
                  </form>
                ) : (
                  <div className="security__row">
                    <span className="field__help">
                      {t('security.two_factor.recovery_left')}: {state.two_factor.recovery_codes_left}
                    </span>
                    <Button variant="secondary" size="sm" onClick={() => setConfirmDisable(true)}>
                      {t('security.two_factor.disable')}
                    </Button>
                  </div>
                )
              ) : (
                <Button loading={busy} onClick={() => void startSetup()}>
                  {t('security.two_factor.enable')}
                </Button>
              )}
            </section>

            <section className="card">
              <div className="card__head">
                <h2 className="card__title">{t('security.tokens.title')}</h2>
              </div>

              {plainToken ? (
                <div className="notice">
                  <p>{t('security.tokens.copy_now')}</p>
                  <code className="security__secret">{plainToken}</code>
                </div>
              ) : null}

              <form className="security__form security__form--inline" onSubmit={createToken}>
                <div className="field">
                  <label className="field__label" htmlFor="tk-name">
                    {t('security.tokens.name')}
                  </label>
                  <input id="tk-name" className="input" required value={tokenName} onChange={(event) => setTokenName(event.target.value)} />
                </div>
                <div className="field">
                  <label className="field__label" htmlFor="tk-exp">
                    {t('security.tokens.expires')}
                  </label>
                  <input id="tk-exp" className="input" type="number" min={1} max={3650} value={expires} onChange={(event) => setExpires(event.target.value)} />
                </div>
                <label className="security__check">
                  <input type="checkbox" checked={withDrafts} onChange={(event) => setWithDrafts(event.target.checked)} />
                  {t('security.tokens.drafts')}
                </label>
                <Button type="submit" loading={busy}>
                  {t('security.tokens.create')}
                </Button>
              </form>

              <ul className="security__tokens">
                {state.tokens.map((token) => (
                  <li key={token.id}>
                    <div>
                      <strong>{token.name}</strong>
                      <span className="field__help">
                        {token.abilities.join(', ')} · {token.last_used_at ? new Date(token.last_used_at).toLocaleString() : t('security.tokens.never_used')}
                      </span>
                    </div>
                    <Button variant="tertiary" size="sm" onClick={() => void removeToken(token.id)}>
                      {t('security.tokens.delete')}
                    </Button>
                  </li>
                ))}
              </ul>
            </section>
          </div>
        )}
      </div>
    </Layout>
  )
}
