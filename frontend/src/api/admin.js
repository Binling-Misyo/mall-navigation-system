/**
 * 管理后台接口封装（对应《接口文档》第七节 #40–#59）
 * 约定：函数返回 Promise<data>；错误提示由 api/http.js 统一处理。
 */
import http from './http'

/* ---------- 数据统计 ---------- */

/** 后台统计：用户/商家/待审核/评价/收藏 + 分类分布 + 趋势 + 热门商家 */
export const getAdminStats = () => http.get('/admin/stats')

/* ---------- 商家管理 ---------- */

/** 商家分页，params: { keyword, category_id, audit_status, page, page_size } */
export const getAdminMerchants = (params) => http.get('/admin/merchants', { params })

/** 商家审核：data: { audit_status: 1|2, audit_remark }（驳回时备注必填） */
export const auditMerchant = (id, data) => http.put(`/admin/merchants/${id}/audit`, data)

/** 商家基础信息维护（部分字段更新） */
export const updateAdminMerchant = (id, data) => http.put(`/admin/merchants/${id}`, data)

/** 删除商家（后端级联删除图片/优惠/评价/收藏/浏览记录及关联账号） */
export const deleteAdminMerchant = (id) => http.delete(`/admin/merchants/${id}`)

/* ---------- 商品审核 ---------- */

/** 商品分页，params: { keyword, audit_status, page, page_size } */
export const getAdminProducts = (params) => http.get('/admin/products', { params })

/** 商品审核：data: { audit_status: 1|2, audit_remark }（驳回时备注必填） */
export const auditProduct = (id, data) => http.put(`/admin/products/${id}/audit`, data)

/* ---------- 用户管理 ---------- */

/** 用户分页，params: { keyword, role, status, page, page_size } */
export const getAdminUsers = (params) => http.get('/admin/users', { params })

/** 启用/禁用用户（禁止操作自己，后端返回 409） */
export const updateUserStatus = (id, status) => http.put(`/admin/users/${id}/status`, { status })

/* ---------- 分类管理 ---------- */

/** 分类分页（含 merchant_count） */
export const getAdminCategories = (params) => http.get('/admin/categories', { params })

/** 新增分类：{ name, icon, sort } */
export const createCategory = (data) => http.post('/admin/categories', data)

/** 修改分类 */
export const updateCategory = (id, data) => http.put(`/admin/categories/${id}`, data)

/** 删除分类（分类下存在商家时后端返回 409） */
export const deleteCategory = (id) => http.delete(`/admin/categories/${id}`)

/* ---------- 评价管理 ---------- */

/** 评价分页，params: { merchant_id, keyword, status, page, page_size } */
export const getAdminComments = (params) => http.get('/admin/comments', { params })

/** 显示/隐藏评价：status 1 显示 / 0 隐藏 */
export const updateCommentStatus = (id, status) => http.put(`/admin/comments/${id}/status`, { status })

/** 删除评价 */
export const deleteAdminComment = (id) => http.delete(`/admin/comments/${id}`)

/* ---------- 公告管理 ---------- */

/** 公告分页（含隐藏公告） */
export const getAdminNotices = (params) => http.get('/admin/notices', { params })

/** 新增公告：{ title, content, status } */
export const createNotice = (data) => http.post('/admin/notices', data)

/** 修改公告 */
export const updateNotice = (id, data) => http.put(`/admin/notices/${id}`, data)

/** 删除公告 */
export const deleteNotice = (id) => http.delete(`/admin/notices/${id}`)

/* ---------- 系统设置 ---------- */

/** 读取设置：{ mall_name, mall_address, entrance_lng, entrance_lat } */
export const getAdminSettings = () => http.get('/admin/settings')

/** 保存设置（全量） */
export const saveAdminSettings = (data) => http.put('/admin/settings', data)

/* ---------- 公开数据（筛选下拉复用） ---------- */

/** 分类列表（公开接口） */
export const getCategoryOptions = () => http.get('/categories')
