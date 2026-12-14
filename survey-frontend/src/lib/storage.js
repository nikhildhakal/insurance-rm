import { Preferences } from '@capacitor/preferences'

export const storage = {
  async set(key, value) {
    await Preferences.set({ key, value })
  },
  async get(key) {
    const { value } = await Preferences.get({ key })
    return value
  },
  async remove(key) {
    await Preferences.remove({ key })
  },
}
