/**
 * 前台（portal）通用格式化工具
 * 后端时间统一为 'YYYY-MM-DD HH:mm:ss' / 'YYYY-MM-DD' 字符串，
 * 这里做兼容解析与展示格式统一（日期显示统一格式、评分保留 1 位小数）。
 */

/**
 * 日期时间格式化
 * @param {string} value 后端返回的时间字符串（YYYY-MM-DD HH:mm:ss）
 * @param {boolean} withSeconds 是否显示秒
 * @returns {string} 如 2026-12-09 11:00；无效输入返回原值
 */
export function formatDateTime(value, withSeconds = false) {
  if (!value) return ''
  // Safari / 部分环境对 'YYYY-MM-DD HH:mm:ss' 解析不稳定，替换为 '/' 分隔再解析
  const date = new Date(String(value).replace(/-/g, '/'))
  if (Number.isNaN(date.getTime())) return String(value)
  const pad = (n) => String(n).padStart(2, '0')
  const base = `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}`
  return withSeconds ? `${base}:${pad(date.getSeconds())}` : base
}

/**
 * 日期格式化（不含时刻）
 * @param {string} value 后端返回的日期字符串（YYYY-MM-DD）
 */
export function formatDate(value) {
  if (!value) return ''
  const date = new Date(String(value).replace(/-/g, '/'))
  if (Number.isNaN(date.getTime())) return String(value)
  const pad = (n) => String(n).padStart(2, '0')
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
}

/** 评分保留 1 位小数（后端 DECIMAL 可能返回字符串），空值显示 0.0 */
export function formatRating(value) {
  const n = Number(value)
  return Number.isFinite(n) ? n.toFixed(1) : '0.0'
}

/** 取名称首字作为 Logo 占位文字 */
export function firstChar(name) {
  return String(name || '店').trim().charAt(0) || '店'
}

/** 简单 HTML 转义（用于拼接高德 Marker 的 label 内容，防止 XSS） */
export function escapeHtml(text) {
  return String(text ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;')
}

/** 距离展示：<1000 米显示米，否则保留 1 位小数的公里 */
export function formatDistance(meters) {
  const n = Number(meters)
  if (!Number.isFinite(n) || n < 0) return '--'
  return n < 1000 ? `${Math.round(n)} 米` : `${(n / 1000).toFixed(1)} 公里`
}

/** 时长展示：<60 秒显示秒，否则按分钟取整 */
export function formatDuration(seconds) {
  const n = Number(seconds)
  if (!Number.isFinite(n) || n < 0) return '--'
  return n < 60 ? `${Math.round(n)} 秒` : `${Math.round(n / 60)} 分钟`
}
