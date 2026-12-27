/**
 * 地理坐标工具
 * - WGS-84（浏览器 GPS / navigator.geolocation 输出）转 GCJ-02（高德地图坐标系）
 * - 球面距离计算（米），用于「距我多远」与路线可行性判断
 */

const PI = Math.PI
const A = 6378245.0
const EE = 0.00669342162296594323

function outOfChina(lng, lat) {
  return lng < 73.66 || lng > 135.05 || lat < 3.86 || lat > 53.55
}

function transformLat(x, y) {
  let result = -100 + 2 * x + 3 * y + 0.2 * y * y + 0.1 * x * y + 0.2 * Math.sqrt(Math.abs(x))
  result += ((20 * Math.sin(6 * x * PI) + 20 * Math.sin(2 * x * PI)) * 2) / 3
  result += ((20 * Math.sin(y * PI) + 40 * Math.sin((y / 3) * PI)) * 2) / 3
  result += ((160 * Math.sin((y / 12) * PI) + 320 * Math.sin((y * PI) / 30)) * 2) / 3
  return result
}

function transformLng(x, y) {
  let result = 300 + x + 2 * y + 0.1 * x * x + 0.1 * x * y + 0.1 * Math.sqrt(Math.abs(x))
  result += ((20 * Math.sin(6 * x * PI) + 20 * Math.sin(2 * x * PI)) * 2) / 3
  result += ((20 * Math.sin(x * PI) + 40 * Math.sin((x / 3) * PI)) * 2) / 3
  result += ((150 * Math.sin((x / 12) * PI) + 300 * Math.sin((x / 30) * PI)) * 2) / 3
  return result
}

/**
 * WGS-84 转 GCJ-02
 * @param {number} lng 经度（WGS-84）
 * @param {number} lat 纬度（WGS-84）
 * @returns {[number, number]} [经度, 纬度]（GCJ-02）
 */
export function wgs84ToGcj02(lng, lat) {
  const x = Number(lng)
  const y = Number(lat)
  if (!Number.isFinite(x) || !Number.isFinite(y)) return [x, y]
  if (outOfChina(x, y)) return [x, y]

  let dLat = transformLat(x - 105, y - 35)
  let dLng = transformLng(x - 105, y - 35)
  const radLat = (y / 180) * PI
  let magic = Math.sin(radLat)
  magic = 1 - EE * magic * magic
  const sqrtMagic = Math.sqrt(magic)
  dLat = (dLat * 180) / (((A * (1 - EE)) / (magic * sqrtMagic)) * PI)
  dLng = (dLng * 180) / ((A / sqrtMagic) * Math.cos(radLat) * PI)
  return [x + dLng, y + dLat]
}

/**
 * 两点球面距离（Haversine，米）
 */
export function distanceMeters(lng1, lat1, lng2, lat2) {
  const l1 = Number(lng1)
  const a1 = Number(lat1)
  const l2 = Number(lng2)
  const a2 = Number(lat2)
  if (![l1, a1, l2, a2].every(Number.isFinite)) return NaN

  const R = 6371008.8
  const toRad = (deg) => (deg * PI) / 180
  const dLat = toRad(a2 - a1)
  const dLng = toRad(l2 - l1)
  const h =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(toRad(a1)) * Math.cos(toRad(a2)) * Math.sin(dLng / 2) ** 2
  return 2 * R * Math.asin(Math.sqrt(h))
}

/**
 * 请求浏览器定位（WGS-84 原始坐标）
 * 注意：Chrome 仅在 HTTPS 或 localhost 下允许精确定位；
 * 非安全上下文会直接给出可读错误，由界面引导改用「自选位置」。
 */
export function requestBrowserLocation() {
  return new Promise((resolve, reject) => {
    if (!('geolocation' in navigator)) {
      reject(new Error('当前浏览器不支持定位，请使用自选位置'))
      return
    }
    if (window.isSecureContext === false) {
      reject(new Error('当前页面不是 HTTPS/localhost 环境，浏览器禁止定位，请使用自选位置'))
      return
    }
    navigator.geolocation.getCurrentPosition(
      (position) => {
        resolve({
          lng: position.coords.longitude,
          lat: position.coords.latitude,
          accuracy: position.coords.accuracy || 0,
        })
      },
      (error) => {
        const message =
          error.code === 1
            ? '定位权限被拒绝，请在浏览器中允许位置权限，或使用自选位置'
            : error.code === 2
              ? '暂时无法获取位置（信号弱或定位服务不可用），请使用自选位置'
              : '定位超时，请重试或使用自选位置'
        reject(new Error(message))
      },
      { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
    )
  })
}
