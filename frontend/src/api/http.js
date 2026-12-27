import axios from 'axios'
import { ElMessage } from 'element-plus'
import router from '../router'
import { useUserStore } from '../stores/user'

const http = axios.create({
  baseURL: '/api',
  timeout: 15000,
  withCredentials: true
})

http.interceptors.response.use(
  (res) => {
    if (res.config.responseType === 'blob') {
      return res
    }
    const body = res.data
    if (body && typeof body === 'object' && 'code' in body) {
      if (body.code === 0) return body.data
      if (res.config?.silent !== true) {
        ElMessage.error(body.message || '请求失败')
      }
      return Promise.reject(new Error(body.message || '请求失败'))
    }
    return body
  },
  (err) => {
    const status = err.response?.status
    const url = err.config?.url || ''
    const isMeProbe = url.includes('/auth/me')
    const silent = err.config?.silent === true
    const msg = err.response?.data?.message || err.message || '网络错误'
    if (status === 401) {
      const store = useUserStore()
      store.clear()
      const current = router.currentRoute.value
      if (!isMeProbe && current.path !== '/login') {
        router.push({ path: '/login', query: { redirect: current.fullPath } })
      }
    }
    // /auth/me 是路由守卫的登录态探测，游客返回 401 属于正常情况，不弹错
    if (!silent && !(isMeProbe && status === 401)) {
      ElMessage.error(msg)
    }
    return Promise.reject(err)
  }
)

export default http
