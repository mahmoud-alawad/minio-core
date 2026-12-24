import { useEffect, useState } from 'react'
import { api } from '../lib/api'
import { useApp, useT } from '../lib/app'
import { Link } from '../lib/router'
import { Icon } from '../components/Icon'
import { Spinner } from '../components/ui'
import type { DashboardResponse } from '../lib/types'

function Sparkline({ values }: { values: number[] }) {
  const max = Math.max(1, ...values)
  const width = 600
  const height = 140
  const step = values.length > 1 ? width / (values.length - 1) : width
  const points = values.map((value, index) => `${(index * step).toFixed(1)},${(height - (value / max) * (height - 12) - 6).toFixed(1)}`)

  return (
    <svg viewBox={`0 0 ${width} ${height}`} className="spark" preserveAspectRatio="none" role="img" aria-label="Visits">
      <polyline points={`0,${height} ${points.join(' ')} ${width},${height}`} className="spark__area" />
      <polyline points={points.join(' ')} className="spark__line" fill="none" />
    </svg>
  )
}

export function Dashboard() {
  const { app, user } = useApp()
  const t = useT()
  const [range, setRange] = useState(30)
  const [data, setData] = useState<DashboardResponse | null>(null)
  const [failed, setFailed] = useState(false)

  useEffect(() => {
    const controller = new AbortController()

    setFailed(false)
    api<DashboardResponse>(`${app.prefix}?range=${range}`, { signal: controller.signal })
      .then(setData)
      .catch((error: unknown) => {
        if ((error as Error).name !== 'AbortError') {
          setFailed(true)
        }
      })

    return () => controller.abort()
  }, [app.prefix, range])

  if (failed) {
    return <div className="notice notice--error">{t('form.validation_error')}</div>
  }

  if (!data) {
    return <Spinner />
  }

  const delta = data.prevViews > 0 ? Math.round(((data.totalViews - data.prevViews) / data.prevViews) * 100) : null

  return (
    <div className="page">
      <div className="page__head">
        <div>
          <h1 className="page__title">{t('dashboard')}</h1>
          <p className="page__lead">
            {user.name} · {t('dashboard_description')}
          </p>
        </div>
      </div>

      <div className="stats">
        {data.stats.map((stat) => {
          const target = stat.route.startsWith('admin.') ? stat.route.slice('admin.'.length).replace(/\.index$/, '') : null

          return (
            <Link key={stat.label} to={target ? `${app.prefix}/${target}` : app.prefix} className="stat">
              <span className="stat__icon">
                <Icon name={stat.icon} size={18} />
              </span>
              <span className="stat__count">{stat.count}</span>
              <span className="stat__label">{stat.label}</span>
            </Link>
          )
        })}
      </div>

      <section className="card">
        <div className="card__head">
          <div>
            <h2 className="card__title">{data.totalViews.toLocaleString()}</h2>
            {delta !== null ? <span className={`delta ${delta >= 0 ? 'is-up' : 'is-down'}`}>{delta >= 0 ? '+' : ''}{delta}%</span> : null}
          </div>
          <select className="input input--sm" value={range} onChange={(event) => setRange(Number(event.target.value))} aria-label="Range">
            {[7, 14, 30, 90].map((days) => (
              <option key={days} value={days}>
                {days}d
              </option>
            ))}
          </select>
        </div>
        <Sparkline values={data.visits} />
      </section>
    </div>
  )
}
