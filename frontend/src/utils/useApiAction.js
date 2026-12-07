import { useRef, useState } from 'react'

export function useApiAction() {
  const [pending, setPending] = useState(false)
  const running = useRef(false)
  const [error, setError] = useState(null)

  async function run(action) {
    if (running.current) return
    running.current = true
    setPending(true)
    setError(null)
    try {
      await action()
    } catch (requestError) {
      setError(requestError)
    } finally {
      running.current = false
      setPending(false)
    }
  }

  return { pending, error, run, clearError: () => setError(null) }
}
