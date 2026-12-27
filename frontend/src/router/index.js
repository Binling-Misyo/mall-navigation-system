import { createRouter, createWebHistory } from 'vue-router'
import { useUserStore } from '../stores/user'

const routes = [
  {
    path: '/',
    component: () => import('../layouts/PortalLayout.vue'),
    children: [
      { path: '', name: 'home', component: () => import('../views/portal/HomeView.vue'), meta: { title: '首页' } },
      { path: 'merchants', name: 'merchant-list', component: () => import('../views/portal/MerchantListView.vue'), meta: { title: '商家列表' } },
      { path: 'merchants/:id', name: 'merchant-detail', component: () => import('../views/portal/MerchantDetailView.vue'), meta: { title: '商家详情' } },
      { path: 'navigate/:id', name: 'navigation', component: () => import('../views/portal/NavigationView.vue'), meta: { title: '路线导航' } },
      {
        path: 'user',
        name: 'user-center',
        component: () => import('../views/portal/UserCenterView.vue'),
        meta: { title: '个人中心', requiresAuth: true, roles: ['user', 'merchant', 'admin'] }
      },
      { path: '403', name: 'forbidden', component: () => import('../views/portal/ForbiddenView.vue'), meta: { title: '无权限' } }
    ]
  },
  { path: '/login', name: 'login', component: () => import('../views/portal/LoginView.vue'), meta: { title: '登录' } },
  { path: '/register', name: 'register', component: () => import('../views/portal/RegisterView.vue'), meta: { title: '注册' } },
  {
    path: '/merchant-console',
    component: () => import('../layouts/MerchantLayout.vue'),
    meta: { requiresAuth: true, roles: ['merchant'] },
    children: [
      { path: '', redirect: '/merchant-console/dashboard' },
      { path: 'dashboard', name: 'merchant-dashboard', component: () => import('../views/merchant/MerchantDashboard.vue'), meta: { title: '商家概览' } },
      { path: 'shop', name: 'merchant-shop', component: () => import('../views/merchant/MerchantShop.vue'), meta: { title: '店铺管理' } },
      { path: 'promotions', name: 'merchant-promotions', component: () => import('../views/merchant/MerchantPromotions.vue'), meta: { title: '优惠管理' } },
      { path: 'products', name: 'merchant-products', component: () => import('../views/merchant/MerchantProducts.vue'), meta: { title: '商品管理' } },
      { path: 'comments', name: 'merchant-comments', component: () => import('../views/merchant/MerchantComments.vue'), meta: { title: '评价回复' } }
    ]
  },
  {
    path: '/admin',
    component: () => import('../layouts/AdminLayout.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
    children: [
      { path: '', redirect: '/admin/dashboard' },
      { path: 'dashboard', name: 'admin-dashboard', component: () => import('../views/admin/AdminDashboard.vue'), meta: { title: '数据统计' } },
      { path: 'merchants', name: 'admin-merchants', component: () => import('../views/admin/AdminMerchants.vue'), meta: { title: '商家管理' } },
      { path: 'products', name: 'admin-products', component: () => import('../views/admin/AdminProducts.vue'), meta: { title: '商品审核' } },
      { path: 'users', name: 'admin-users', component: () => import('../views/admin/AdminUsers.vue'), meta: { title: '用户管理' } },
      { path: 'categories', name: 'admin-categories', component: () => import('../views/admin/AdminCategories.vue'), meta: { title: '分类管理' } },
      { path: 'comments', name: 'admin-comments', component: () => import('../views/admin/AdminComments.vue'), meta: { title: '评价管理' } },
      { path: 'notices', name: 'admin-notices', component: () => import('../views/admin/AdminNotices.vue'), meta: { title: '公告管理' } },
      { path: 'settings', name: 'admin-settings', component: () => import('../views/admin/AdminSettings.vue'), meta: { title: '系统设置' } }
    ]
  },
  { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('../views/portal/NotFoundView.vue'), meta: { title: '页面不存在' } }
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 })
})

router.beforeEach(async (to) => {
  const store = useUserStore()
  if (!store.loaded) {
    await store.fetchMe()
  }
  if (to.meta.requiresAuth && !store.isLoggedIn) {
    return { path: '/login', query: { redirect: to.fullPath } }
  }
  if (to.meta.roles && !to.meta.roles.includes(store.role)) {
    return { path: '/403' }
  }
  if ((to.path === '/login' || to.path === '/register') && store.isLoggedIn) {
    return { path: '/' }
  }
})

router.afterEach((to) => {
  document.title = (to.meta.title ? to.meta.title + ' · ' : '') + '星光购物中心'
})

export default router
