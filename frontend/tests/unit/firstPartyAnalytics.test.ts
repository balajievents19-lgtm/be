import assert from 'node:assert/strict'
import { describe, it } from 'node:test'
import {
  analyticsPagePath,
  isAnalyticsUuid,
  readOrCreateSessionId,
  readOrCreateVisitorId,
  shouldHonorPrivacySignals,
  shouldTrackFirstPartyPath
} from '../../app/utils/firstPartyAnalytics.ts'

const memoryStorage = (): Storage => {
  const data = new Map<string, string>()
  return {
    get length() {
      return data.size
    },
    clear() {
      data.clear()
    },
    getItem(key: string) {
      return data.has(key) ? data.get(key)! : null
    },
    key() {
      return null
    },
    removeItem(key: string) {
      data.delete(key)
    },
    setItem(key: string, value: string) {
      data.set(key, value)
    }
  }
}

describe('first-party analytics helpers', () => {
  it('tracks public pages and skips the admin panel', () => {
    assert.equal(shouldTrackFirstPartyPath('/'), true)
    assert.equal(shouldTrackFirstPartyPath('/gallery/weddings'), true)
    assert.equal(shouldTrackFirstPartyPath('/admin'), false)
    assert.equal(shouldTrackFirstPartyPath('/admin/analytics'), false)
  })

  it('honors Do Not Track and Global Privacy Control', () => {
    assert.equal(shouldHonorPrivacySignals({ doNotTrack: '1' }), true)
    assert.equal(shouldHonorPrivacySignals({ globalPrivacyControl: true }), true)
    assert.equal(shouldHonorPrivacySignals({ doNotTrack: '0' }), false)
  })

  it('reuses a visitor id and rotates an expired session id', () => {
    const local = memoryStorage()
    const session = memoryStorage()
    const visitor = readOrCreateVisitorId(local)
    assert.equal(isAnalyticsUuid(visitor), true)
    assert.equal(readOrCreateVisitorId(local), visitor)

    const firstSession = readOrCreateSessionId(session, 1_000)
    assert.equal(readOrCreateSessionId(session, 2_000), firstSession)
    const rotated = readOrCreateSessionId(session, 1_000 + (31 * 60 * 1000))
    assert.notEqual(rotated, firstSession)
  })

  it('strips hashes from tracked paths', () => {
    assert.equal(analyticsPagePath('/services?ref=home#top'), '/services?ref=home')
  })
})
