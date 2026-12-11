const previews = new Map()
let generation = 0

export function previewGeneration() {
  return generation
}

export function getPreview(accountId, key) {
  return key && accountId ? previews.get(`${accountId}:${key}`) ?? null : null
}

export function setPreview(accountId, key, data, expectedGeneration) {
  if (generation === expectedGeneration && key && accountId) previews.set(`${accountId}:${key}`, data)
}

export function clearPreviews() {
  generation += 1
  previews.clear()
}
