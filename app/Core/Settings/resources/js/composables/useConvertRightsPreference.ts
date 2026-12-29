import { useAuthStore } from '@core/auth/store/auth.store'
import { useSettingsStore } from '../store/settings.store'

// The user's opt-in to have the conversion rights box already ticked.
export function useConvertRightsPreference() {
  const auth = useAuthStore()
  const settings = useSettingsStore()

  async function load(): Promise<boolean> {
    if (!auth.user?.id) return false
    try {
      await settings.fetchUserSettings()
    } catch {
      // Unknown preference: the box stays unticked.
      return false
    }
    return settings.userSettings?.convert_rights_confirmed === true
  }

  async function save(value: boolean): Promise<void> {
    await settings.updateUserSettings({ convert_rights_confirmed: value })
  }

  return { load, save }
}
