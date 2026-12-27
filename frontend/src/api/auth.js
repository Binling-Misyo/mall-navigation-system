/**
 * 认证模块接口封装（对应《接口文档.md》第三节）
 * 覆盖：图形验证码 / 注册 / 登录 / 退出 / 当前用户 / 修改密码
 * 说明：登录与注册会同时更新 Pinia 用户状态，因此页面统一通过 stores/user.js 调用，
 *       本文件保留独立的接口函数，便于其他场景（如修改密码）复用。
 */
import http from './http'

/** 登录（用户 / 商家 / 管理员统一入口） */
export function login(payload) {
  return http.post('/auth/login', payload)
}

/** 注册（user 或 merchant，成功后服务端自动登录） */
export function register(payload) {
  return http.post('/auth/register', payload)
}

/** 退出登录（销毁 Session） */
export function logout() {
  return http.post('/auth/logout')
}

/** 获取当前登录用户信息（HTTP 401 表示未登录） */
export function fetchMe() {
  return http.get('/auth/me')
}

/** 修改密码（旧密码 + 新密码 + 图形验证码） */
export function changePassword(payload) {
  return http.post('/auth/change-password', payload)
}

/**
 * 图形验证码图片地址
 * 带时间戳参数防止浏览器缓存；服务端为一次性验证码，任何一次校验（无论成败）后都需刷新
 */
export function captchaUrl() {
  return `/api/captcha?t=${Date.now()}`
}
