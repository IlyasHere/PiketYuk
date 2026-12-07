import test from 'node:test'
import assert from 'node:assert/strict'
import { shouldRetryRead } from '../src/services/readRetryPolicy.js'
import { clearPreviews, getMutationVersion, getPreview, previewGeneration, setPreview, subscribeToMutations } from '../src/services/previewCache.js'

test('GET transient errors retry only once; no write or authentication retries', () => {
  for (const status of [502, 503, 504]) assert.equal(shouldRetryRead({ method: 'get' }, { response: { status } }), true)
  for (const status of [401, 403, 404, 409, 419, 422, 429, 500]) assert.equal(shouldRetryRead({ method: 'get' }, { response: { status } }), false)
  for (const method of ['post', 'put', 'patch', 'delete']) assert.equal(shouldRetryRead({ method }, { code: 'ECONNABORTED' }), false)
  assert.equal(shouldRetryRead({ method: 'get' }, { code: 'ERR_NETWORK' }), true)
  assert.equal(shouldRetryRead({ method: 'get', readRetried: true }, { code: 'ERR_NETWORK' }), false)
  assert.equal(shouldRetryRead({ method: 'get', signal: { aborted: true } }, { code: 'ERR_NETWORK' }), false)
})

test('cache isolated by account; mutation invalidates and notifies once', () => {
  clearPreviews()
  const generation = previewGeneration()
  const version = getMutationVersion()
  let called = 0
  const unsubscribe = subscribeToMutations(() => { called++ })
  setPreview('1:pengelola', 'list', [1], generation)
  assert.deepEqual(getPreview('1:pengelola', 'list'), [1])
  assert.equal(getPreview('2:penghuni', 'list'), null)
  clearPreviews(true)
  assert.equal(getMutationVersion(), version + 1)
  assert.equal(called, 1)
  assert.equal(getPreview('1:pengelola', 'list'), null)
  setPreview('1:pengelola', 'list', [2], generation)
  assert.equal(getPreview('1:pengelola', 'list'), null)
  unsubscribe()
  clearPreviews(true)
  assert.equal(called, 1)
})

test('cache bounded, not used for private photo without a cache key', () => {
  clearPreviews()
  for (let i = 0; i < 35; i++) setPreview('1', `key-${i}`, i, previewGeneration())
  assert.equal(getPreview('1', 'key-0'), null)
  assert.equal(getPreview('1', 'key-34'), 34)
  setPreview('1', null, 'private', previewGeneration())
  assert.equal(getPreview('1', null), null)
})
