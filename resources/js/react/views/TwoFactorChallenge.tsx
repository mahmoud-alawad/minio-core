import { useState, type FormEvent } from 'react'
import { api, ApiError } from '../lib/api'
import { submitLogout } from '../lib/logout'
import { useApp, useT } from '../lib/app'
import { Button } from '../components/ui'

/** Shown instead of the admin until the user has entered an authenticator or recovery code. */
export function TwoFactorChallenge() {
  const { app, user } = useApp()
  const t = useT()
  const [code, setCode] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  const submit = async (event: FormEvent) => {
    event.preventDefault()
    setBusy(true)
    setError('')

    try {
      await api(`${app.prefix}/security/two-factor/verify`, { method: 'POST', body: { code } })
      window.location.reload()
    } catch (caught) {
      setError(caught instanceof ApiError ? (Object.values(caught.errors)[0]?.[0] ?? caught.message) : (caught as Error).message)
      setBusy(false)
    }
  }

  const logout = () => submitLogout(app.prefix)

  return (
    <div className="challenge">
      <form className="card challenge__card" onSubmit={submit}>
        <h1 className="card__title">{t('security.two_factor.title')}</h1>
        <p className="field__help">{user.email}</p>
        <p>{t('security.two_factor.challenge')}</p>
        <div className={`field${error ? ' has-error' : ''}`}>
          <label className="field__label" htmlFor="challenge-code">
            {t('security.two_factor.code')}
          </label>
          <input id="challenge-code" className="input" autoFocus autoComplete="one-time-code" value={code} onChange={(event) => setCode(event.target.value)} />
          {error ? <span className="field__error">{error}</span> : null}
        </div>
        <Button type="submit" loading={busy}>
          {t('security.two_factor.verify')}
        </Button>
        <Button variant="tertiary" onClick={logout}>
          {t('security.two_factor.sign_out')}
        </Button>
      </form>
    </div>
  )
}
