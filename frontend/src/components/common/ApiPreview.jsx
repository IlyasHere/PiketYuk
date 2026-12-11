import { useEffect, useState } from 'react'
import { useAuth } from '../../context/AuthContext.jsx'
import { getPreview, previewGeneration, setPreview } from '../../services/previewCache.js'
import Button from '../ui/Button.jsx'
import ApiFeedback from './ApiFeedback.jsx'

export default function ApiPreview({ load, cacheKey, initialData = null, children }) {
  const { user } = useAuth()
  const accountKey = user ? `${user.id_user}:${user.role}` : null
  const [data, setData] = useState(() => getPreview(accountKey, cacheKey) ?? initialData)
  const [error, setError] = useState(null)
  const [attempt, setAttempt] = useState(0)

  useEffect(() => {
    const controller = new AbortController()
    globalThis.queueMicrotask(() => {
      if (controller.signal.aborted) return
      const generation = previewGeneration()

      load(controller.signal)
        .then((result) => {
          if (!controller.signal.aborted && generation === previewGeneration()) {
            setData(result)
            setPreview(accountKey, cacheKey, result, generation)
            setError(null)
          }
        })
        .catch((requestError) => {
          if (!controller.signal.aborted) {
            if (requestError.status === 401 || requestError.status === 403) setData(null)
            setError(requestError)
          }
        })
    })

    return () => controller.abort()
  }, [load, accountKey, cacheKey, attempt])

  function retry() {
    setError(null)
    setAttempt((count) => count + 1)
  }

  return (
    <>
      <ApiFeedback pending={false} error={error} />
      {error && <Button variant="secondary" onClick={retry}>Coba lagi</Button>}
      {data !== null && children(data)}
    </>
  )
}
