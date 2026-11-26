import { useEffect, useState } from 'react'
import Button from '../ui/Button.jsx'
import ApiFeedback from './ApiFeedback.jsx'

export default function ApiPreview({ load, children }) {
  const [data, setData] = useState(null)
  const [pending, setPending] = useState(true)
  const [error, setError] = useState(null)
  const [attempt, setAttempt] = useState(0)

  useEffect(() => {
    const controller = new AbortController()
    load(controller.signal)
      .then((result) => {
        if (!controller.signal.aborted) {
          setData(result)
        }
      })
      .catch((requestError) => {
        if (!controller.signal.aborted) {
          setError(requestError)
        }
      })
      .finally(() => {
        if (!controller.signal.aborted) {
          setPending(false)
        }
      })

    return () => controller.abort()
  }, [load, attempt])

  function retry() {
    setError(null)
    setPending(true)
    setAttempt((count) => count + 1)
  }

  return (
    <>
      <ApiFeedback pending={pending} error={error} />
      {error && <Button variant="secondary" onClick={retry}>Coba lagi</Button>}
      {!pending && !error && data !== null && children(data)}
    </>
  )
}
