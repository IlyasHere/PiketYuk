import { useEffect, useMemo, useState, useSyncExternalStore } from 'react'
import { useAuth } from '../../context/AuthContext.jsx'
import { getMutationVersion, getPreview, previewGeneration, setPreview, subscribeToMutations } from '../../services/previewCache.js'
import Button from '../ui/Button.jsx'
import ApiFeedback from './ApiFeedback.jsx'

// Isolasi data tampilan berdasarkan akun dan jenis data. Tidak ada cache persisten di browser.
export default function ApiPreview(props) {
  const { user } = useAuth()
  const accountKey = user ? `${user.id_user}:${user.role}` : null
  return <PreviewContent key={`${accountKey}:${props.cacheKey ?? ''}`} {...props} accountKey={accountKey} />
}

function PreviewContent({ load, cacheKey, initialData = null, accountKey, refreshKey = 0, children }) {
  const [state, setState] = useState(() => ({
    data: getPreview(accountKey, cacheKey) ?? initialData, error: null, completed: null, load,
  }))
  const [attempt, setAttempt] = useState(0)
  const mutationVersion = useSyncExternalStore(subscribeToMutations, getMutationVersion)
  const request = useMemo(() => ({ load, refreshKey, attempt, mutationVersion }), [load, refreshKey, attempt, mutationVersion])
  const pending = state.completed !== request
  const data = state.load === load ? state.data : null
  const error = pending ? null : state.error

  useEffect(() => {
    const controller = new AbortController()
    // StrictMode dapat memasang ulang effect; jangan mulai request yang sudah dibatalkan.
    globalThis.queueMicrotask(() => {
      if (controller.signal.aborted) return
      const generation = previewGeneration()
      const isCurrent = () => !controller.signal.aborted && mutationVersion === getMutationVersion()

      Promise.resolve().then(() => load(controller.signal))
        .then((result) => {
          if (!isCurrent()) return
          setPreview(accountKey, cacheKey, result, generation)
          setState({ data: result, error: null, completed: request, load })
        })
        .catch((requestError) => {
          if (!isCurrent()) return
          const hideData = [401, 403, 404].includes(requestError.status) || !cacheKey
          setState((previous) => ({
            data: hideData || previous.load !== load ? null : previous.data,
            error: requestError, completed: request, load,
          }))
        })
    })

    return () => controller.abort()
  }, [load, accountKey, cacheKey, request, mutationVersion])

  return (
    <div aria-busy={pending} className="space-y-3">
      <ApiFeedback pending={pending} error={error} loadingText={data !== null ? 'Memperbarui data…' : 'Memuat data…'} />
      {error && <Button variant="secondary" onClick={() => setAttempt((count) => count + 1)}>Coba lagi</Button>}
      {data !== null && <div inert={pending || Boolean(error)}>{children(data)}</div>}
    </div>
  )
}
