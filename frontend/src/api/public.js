/**
 * 公开浏览模块接口封装（对应《接口文档.md》第四节）
 * 覆盖：商场设置 / 分类 / 公告 / 商家列表与详情 / 商家评价 / 导航坐标
 * 所有接口无需登录即可访问。
 */
import http from './http'

/** 商场公开设置：名称、地址、入口经纬度（导航起点） */
export function getPublicSettings() {
  return http.get('/settings/public')
}

/** 商家分类列表（按 sort 升序，含 merchant_count） */
export function getCategories() {
  return http.get('/categories')
}

/** 公告分页列表（仅 status=1，按创建时间倒序） */
export function getNotices(params) {
  return http.get('/notices', { params })
}

/** 公告详情（首页弹窗展示正文用） */
export function getNoticeDetail(id) {
  return http.get(`/notices/${id}`)
}

/**
 * 商家分页列表
 * @param {{ keyword?: string, category_id?: number, sort?: 'default'|'rating'|'newest', page?: number, page_size?: number }} params
 */
export function getMerchants(params) {
  return http.get('/merchants', { params })
}

/**
 * 商品搜索分页（仅上架且审核通过、所属商家公开可见）
 * 关键词支持同义词扩展（如「手机」可命中华为 / 小米等品牌商品与店铺）
 * @param {{ keyword?: string, category_id?: number, sort?: 'default'|'price_asc'|'price_desc'|'newest', page?: number, page_size?: number }} params
 */
export function getProducts(params) {
  return http.get('/products', { params })
}

/** 商家详情（含图片、优惠、是否已收藏） */
export function getMerchantDetail(id) {
  return http.get(`/merchants/${id}`)
}

/** 商家在售商品（仅审核通过且上架的，按排序值倒序） */
export function getMerchantProducts(id) {
  return http.get(`/merchants/${id}/products`)
}

/** 商家评价分页（仅 status=1，倒序） */
export function getMerchantComments(id, params) {
  return http.get(`/merchants/${id}/comments`, { params })
}

/** 导航起点（商场入口）与终点（商家）坐标及楼层铺位信息 */
export function getNavigationRoute(merchantId) {
  return http.get('/navigation/route', { params: { merchant_id: merchantId } })
}
