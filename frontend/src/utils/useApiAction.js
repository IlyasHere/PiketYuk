import { useState } from 'react'

export function useApiAction() {
  const [pending, setPending] = useState(false)
  const [error, setError] = useState(null)

  async function run(action) {
    setPending(true)
    setError(null)
    try {
      await action()
    } catch (requestError) {
      setError(requestError)
    } finally {
      setPending(false)
    }
  }

  return { pending, error, run, clearError: () => setError(null) }
}
