/**
 * 用户中心模块接口封装（对应《接口文档.md》第五节）
 * 覆盖：个人资料 / 头像上传 / 收藏 / 浏览记录 / 我的评价
 * 所有接口均需登录（后端按 Session 角色校验）。
 */
import http from './http'

/** 修改个人资料（nickname 必填；phone 空串表示清除已绑定手机号） */
export function updateProfile(payload) {
  return http.put('/user/profile', payload)
}

/**
 * 上传头像（multipart/form-data，字段名 avatar）
 * @param {File} file 已通过前端类型/大小校验的图片文件
 */
export function uploadAvatar(file) {
  const formData = new FormData()
  formData.append('avatar', file)
  // 交由 axios 依据 FormData 自动生成 multipart 边界
  return http.post('/user/avatar', formData)
}

/** 我的收藏分页 */
export function getFavorites(params) {
  return http.get('/user/favorites', { params })
}

/** 收藏商家 */
export function addFavorite(merchantId) {
  return http.post(`/user/favorites/${merchantId}`)
}

/** 取消收藏 */
export function removeFavorite(merchantId) {
  return http.delete(`/user/favorites/${merchantId}`)
}

/** 浏览记录分页（viewed_at 倒序） */
export function getHistory(params) {
  return http.get('/user/history', { params })
}

/**
 * 记录/刷新一次浏览（同商家自动去重更新浏览时间）
 * 详情页进入时静默调用：失败不打断页面，仅吞掉异常
 * （网络/服务器错误提示由 http.js 统一拦截器负责，页面不再重复提示）
 */
export function recordHistory(merchantId) {
  return http.post(`/user/history/${merchantId}`, undefined, { silent: true }).catch(() => null)
}

/** 清空本人全部浏览记录 */
export function clearHistory() {
  return http.delete('/user/history')
}

/** 我的评价分页（倒序） */
export function getMyComments(params) {
  return http.get('/user/comments', { params })
}

/** 发表评价（同一商家仅允许一条，重复提交返回 409） */
export function createComment(payload) {
  return http.post('/user/comments', payload)
}

/** 删除自己的评价 */
export function deleteComment(id) {
  return http.delete(`/user/comments/${id}`)
}
