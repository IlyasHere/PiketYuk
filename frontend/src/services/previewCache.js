const previews = new Map()
const listeners = new Set()
const maxAge = 60_000
const maxEntries = 32
let generation = 0
let mutationVersion = 0

export function previewGeneration() {
  return generation
}

export function getMutationVersion() {
  return mutationVersion
}

export function subscribeToMutations(listener) {
  listeners.add(listener)
  return () => listeners.delete(listener)
}

export function getPreview(accountId, key) {
  if (!key || !accountId) return null
  const cacheKey = `${accountId}:${key}`
  const entry = previews.get(cacheKey)
  if (!entry || Date.now() - entry.savedAt > maxAge) {
    previews.delete(cacheKey)
    return null
  }
  return entry.data
}

export function setPreview(accountId, key, data, expectedGeneration) {
  if (generation !== expectedGeneration || !key || !accountId) return
  const cacheKey = `${accountId}:${key}`
  previews.delete(cacheKey)
  previews.set(cacheKey, { data, savedAt: Date.now() })
  if (previews.size > maxEntries) previews.delete(previews.keys().next().value)
}

export function clearPreviews(revalidate = false) {
  generation += 1
  previews.clear()
  if (revalidate) {
    mutationVersion += 1
    listeners.forEach((listener) => listener())
  }
}
