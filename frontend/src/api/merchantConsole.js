/**
 * 商家后台接口封装（对应《接口文档》第六节 #26–#39）
 * 约定：所有函数返回 Promise<data>；错误提示由 api/http.js 响应拦截器统一处理，
 *       页面只需关注业务分支（成功后的刷新、弹窗关闭等）。
 */
import http from './http'

/* ---------- 店铺资料 ---------- */

/** 获取本店完整信息；未创建资料时返回 null */
export const getShop = () => http.get('/merchant/shop')

/** 保存店铺资料（首次保存即创建店铺，进入待审核状态） */
export const updateShop = (data) => http.put('/merchant/shop', data)

/** 切换营业状态：status 0 休息 / 1 营业（仅审核通过后允许） */
export const updateShopStatus = (status) => http.put('/merchant/shop/status', { status })

/** 上传店铺 Logo（multipart，字段 logo），返回 { logo } */
export const uploadShopLogo = (file) => {
  const formData = new FormData()
  formData.append('logo', file)
  return http.post('/merchant/shop/logo', formData)
}

/* ---------- 店铺图片 ---------- */

/** 店铺图片列表，返回 [{ id, path, sort }] */
export const getShopImages = () => http.get('/merchant/shop/images')

/** 批量上传店铺图片（multipart，字段 images[]），返回 { images } */
export const uploadShopImages = (files) => {
  const formData = new FormData()
  files.forEach((file) => formData.append('images[]', file))
  return http.post('/merchant/shop/images', formData)
}

/** 删除指定店铺图片（同时删除物理文件） */
export const deleteShopImage = (id) => http.delete(`/merchant/shop/images/${id}`)

/* ---------- 优惠管理 ---------- */

/** 优惠分页列表，params: { page, page_size } */
export const getPromotions = (params) => http.get('/merchant/promotions', { params })

/** 新增优惠，data: { title, content, start_at, end_at, status } */
export const createPromotion = (data) => http.post('/merchant/promotions', data)

/** 修改优惠（全量更新） */
export const updatePromotion = (id, data) => http.put(`/merchant/promotions/${id}`, data)

/** 删除优惠 */
export const deletePromotion = (id) => http.delete(`/merchant/promotions/${id}`)

/* ---------- 商品管理 ---------- */

/** 商品分页列表，params: { keyword, audit_status, page, page_size } */
export const getProducts = (params) => http.get('/merchant/products', { params })

/** 新增商品（提交后进入待审核），data: { name, price, description, image, status } */
export const createProduct = (data) => http.post('/merchant/products', data)

/** 修改商品（修改后需重新审核） */
export const updateProduct = (id, data) => http.put(`/merchant/products/${id}`, data)

/** 上架 / 下架：status 1 上架 / 0 下架 */
export const updateProductStatus = (id, status) => http.put(`/merchant/products/${id}/status`, { status })

/** 删除商品（同时删除商品图片） */
export const deleteProduct = (id) => http.delete(`/merchant/products/${id}`)

/** 上传商品图片（multipart，字段 image），返回 { image } */
export const uploadProductImage = (file) => {
  const formData = new FormData()
  formData.append('image', file)
  return http.post('/merchant/products/image', formData)
}

/* ---------- 评价回复 ---------- */

/** 本店评价分页，params: { page, page_size, replied? }（0 未回复 / 1 已回复） */
export const getMerchantComments = (params) => http.get('/merchant/comments', { params })

/** 回复评价（可多次回复覆盖），reply ≤ 300 字 */
export const replyComment = (id, reply) => http.post(`/merchant/comments/${id}/reply`, { reply })

/* ---------- 概览统计 ---------- */

/** 本店统计：收藏/评价/未回复/平均评分/优惠/图片 + 近 7 天评价趋势 */
export const getMerchantStats = () => http.get('/merchant/stats')

/* ---------- 公开数据（表单下拉复用） ---------- */

/** 分类列表（公开接口，按 sort 升序） */
export const getCategoryOptions = () => http.get('/categories')
