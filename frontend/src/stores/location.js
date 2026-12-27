import { defineStore } from 'pinia'
import { DEFAULT_LOCATION, DEMO_CITIES } from '../data/demoLocations'
import { requestBrowserLocation, wgs84ToGcj02 } from '../utils/geo'

const STORAGE_KEY = 'mallnav:location'

/** 读取本地缓存的位置（校验失败时返回 null，回退默认演示位置） */
function loadStoredLocation() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    if (!raw) return null
    const data = JSON.parse(raw)
    if (data.source === 'default') return { ...DEFAULT_LOCATION }
    // 手动选择的预置地点以最新演示数据为准，避免旧缓存沿用已校准前的坐标
    if (data.source === 'manual') {
      const city = DEMO_CITIES.find((item) => item.name === data.city)
      const spot = city?.spots.find((s) => s.name === data.name)
      if (city && spot) {
        return {
          name: spot.name,
          city: city.name,
          lng: Number(spot.lng),
          lat: Number(spot.lat),
          source: 'manual'
        }
      }
    }
    const lng = Number(data.lng)
    const lat = Number(data.lat)
    if (!data.name || !Number.isFinite(lng) || !Number.isFinite(lat)) return null
    return {
      name: String(data.name),
      city: String(data.city || ''),
      lng,
      lat,
      source: ['auto', 'manual', 'default'].includes(data.source) ? data.source : 'manual'
    }
  } catch {
    return null
  }
}

/**
 * 当前位置仓库
 * source：default（默认演示位置）/ auto（浏览器自动定位）/ manual（自选城市地点）
 */
export const useLocationStore = defineStore('location', {
  state: () => ({
    location: loadStoredLocation() || { ...DEFAULT_LOCATION },
    locating: false,
    locateError: ''
  }),

  getters: {
    isDefault: (state) => state.location.source === 'default'
  },

  actions: {
    persist() {
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(this.location))
      } catch {
        /* 隐私模式等场景写入失败时不影响使用 */
      }
    },

    /** 自选城市与地点 */
    setManual(city, spot) {
      this.location = {
        name: spot.name,
        city: city.name,
        lng: Number(spot.lng),
        lat: Number(spot.lat),
        source: 'manual'
      }
      this.locateError = ''
      this.persist()
    },

    /** 恢复默认演示位置（周口师范学院南门） */
    useDefault() {
      this.location = { ...DEFAULT_LOCATION }
      this.locateError = ''
      this.persist()
    },

    /**
     * 浏览器自动定位（WGS-84 → GCJ-02）
     * @returns {Promise<boolean>} 是否定位成功
     */
    async locate() {
      this.locating = true
      this.locateError = ''
      try {
        const position = await requestBrowserLocation()
        const [lng, lat] = wgs84ToGcj02(position.lng, position.lat)
        if (!Number.isFinite(lng) || !Number.isFinite(lat)) {
          throw new Error('定位结果异常，请使用自选位置')
        }
        this.location = {
          name: '我的位置',
          city: '自动定位',
          lng: Number(lng.toFixed(6)),
          lat: Number(lat.toFixed(6)),
          source: 'auto'
        }
        this.persist()
        return true
      } catch (error) {
        this.locateError = error?.message || '定位失败，请使用自选位置'
        return false
      } finally {
        this.locating = false
      }
    }
  }
})
