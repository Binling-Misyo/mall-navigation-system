<template>
  <div class="auth">
    <header class="auth-top">
      <router-link to="/" class="ef-btn small">返回首页</router-link>
    </header>

    <div class="auth-body">
      <!-- 左栏：品牌与真实位置信息（来自已有常量，不发请求） -->
      <section class="auth-side">
        <p class="ef-eyebrow slash">Starlight Mall</p>
        <h1 class="side-title">星光购物中心</h1>
        <p class="ef-lede">登录后可收藏商家、发表评价、获取导航路线</p>
        <ul v-if="mallCity || mallAddress" class="ef-facts ef-field">
          <li v-if="mallCity">{{ mallCity }}</li>
          <li v-if="mallAddress">{{ mallAddress }}</li>
        </ul>
      </section>

      <!-- 右栏：表单板（1px 细线白板，无圆角无投影） -->
      <section class="auth-sheet">
        <h2 class="ef-pair sheet-title">
          <span class="ef-eyebrow slash">Sign in</span>
          <span>登录</span>
        </h2>

        <el-form ref="formRef" :model="form" :rules="rules" label-position="top" size="large" @keyup.enter="onSubmit">
          <el-form-item label="用户名" prop="username">
            <el-input v-model="form.username" placeholder="请输入用户名" clearable />
          </el-form-item>

          <el-form-item label="密码" prop="password">
            <el-input v-model="form.password" type="password" placeholder="请输入密码" show-password />
          </el-form-item>

          <el-form-item label="图形验证码" prop="captcha">
            <div class="captcha-row">
              <el-input v-model="form.captcha" placeholder="输入右侧验证码" maxlength="4" />
              <CaptchaBox ref="captchaRef" />
            </div>
          </el-form-item>

          <el-button type="primary" class="submit-btn" size="large" :loading="loading" @click="onSubmit">
            登录
          </el-button>
        </el-form>

        <p class="sheet-foot">
          <span class="text-muted">还没有账号？</span>
          <router-link :to="{ path: '/register', query: route.query }" class="foot-link">立即注册</router-link>
        </p>
      </section>
    </div>

    <p class="auth-foot ef-field">星光购物中心 · 线下购物导航系统</p>
  </div>
</template>

<!--
  登录页（独立于 PortalLayout 的全屏页面，自带页面骨架）
  - 用户名 / 密码 / 图形验证码，登录成功后按角色跳转：
    admin → /admin；merchant → /merchant-console（未创建店铺 → /merchant-console/shop）；
    user → redirect 参数指定的站内地址或首页
  - 验证码为一次性：任何一次提交失败（含密码错误）都会消耗掉服务端验证码，故失败后自动刷新
-->
<script setup>
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { useUserStore } from '../../stores/user'
import { DEFAULT_LOCATION, DEMO_CITIES } from '../../data/demoLocations'
import CaptchaBox from '../../components/portal/CaptchaBox.vue'

const route = useRoute()
const router = useRouter()
const store = useUserStore()

/** 左栏展示用的真实位置信息：取自已有演示坐标常量，不发起任何请求 */
const mallCity = DEFAULT_LOCATION.city
const mallAddress = DEMO_CITIES.flatMap((city) => city.spots).find((spot) => spot.name === '星光购物中心南门')?.note?.split(' · ')[1] || ''

const formRef = ref(null)
const captchaRef = ref(null)
const loading = ref(false)

const form = reactive({
  username: '',
  password: '',
  captcha: ''
})

const rules = {
  username: [
    { required: true, message: '请输入用户名', trigger: 'blur' },
    { pattern: /^[A-Za-z0-9_]{3,20}$/, message: '3–20 位字母、数字或下划线', trigger: 'blur' }
  ],
  password: [
    { required: true, message: '请输入密码', trigger: 'blur' },
    { min: 6, max: 32, message: '密码长度 6–32 位', trigger: 'blur' }
  ],
  captcha: [{ required: true, message: '请输入图形验证码', trigger: 'blur' }]
}

/** 登录提交 */
async function onSubmit() {
  if (loading.value) return
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) return

  loading.value = true
  try {
    const user = await store.login({
      username: form.username.trim(),
      password: form.password,
      captcha: form.captcha.trim()
    })
    ElMessage.success('登录成功')
    goByRole(user)
  } catch (e) {
    // 登录失败（密码错误 / 验证码错误等）：验证码已被消耗，刷新并清空输入
    captchaRef.value?.refresh()
    form.captcha = ''
  } finally {
    loading.value = false
  }
}

/** 按角色与店铺完善情况决定跳转目标 */
function goByRole(user) {
  const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : ''

  if (user.role === 'admin') {
    router.push('/admin')
    return
  }
  if (user.role === 'merchant') {
    // 商家尚未创建店铺资料时，引导先完善店铺（否则后台无数据可管）
    router.push(user.merchant ? '/merchant-console' : '/merchant-console/shop')
    return
  }
  // 普通用户：回跳来源页（仅接受站内路径）
  router.push(redirect && redirect.startsWith('/') ? redirect : '/')
}
</script>

<style scoped>
.auth {
  min-height: 100dvh;
  display: flex;
  flex-direction: column;
}

.auth-top {
  display: flex;
  align-items: center;
  padding: 0.75rem var(--ef-pad);
  border-bottom: 1px solid var(--ef-rule);
}

.auth-body {
  flex: 1;
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 27rem);
}

.auth-side {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 1rem;
  min-width: 0;
  padding: clamp(2rem, 5vw, 3.5rem) var(--ef-pad);
}

.side-title {
  margin: 0;
  font-size: clamp(1.9rem, 4vw, 2.6rem);
  font-weight: 800;
  line-height: 1.15;
}

.auth-side .ef-lede {
  margin: 0;
}

.auth-sheet {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 1.5rem;
  min-width: 0;
  padding: clamp(2rem, 5vw, 3.5rem) var(--ef-pad);
  background: var(--ef-panel);
  border-left: 1px solid var(--ef-rule);
}

.sheet-title {
  margin: 0;
}

.sheet-title > :last-child {
  font-size: var(--ef-t-title);
}

.captcha-row {
  display: flex;
  align-items: stretch;
  gap: 0.5rem;
  width: 100%;
}

.captcha-row .el-input {
  flex: 1;
  min-width: 0;
}

.submit-btn {
  width: 100%;
  margin-top: 0.5rem;
}

.sheet-foot {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 0.35rem;
  margin: 0;
}

.foot-link {
  color: var(--ef-ink);
  font-weight: 700;
  text-decoration: underline;
  text-decoration-color: var(--ef-rule);
  text-decoration-thickness: 2px;
  text-underline-offset: 0.25em;
}

.foot-link:hover {
  text-decoration-color: var(--ef-trace);
}

.auth-foot {
  margin: 0;
  padding: 1rem var(--ef-pad) 1.5rem;
  border-top: 1px solid var(--ef-rule);
}

@media (max-width: 899px) {
  .auth-body {
    grid-template-columns: minmax(0, 1fr);
  }

  .auth-side {
    padding-block: 2rem;
  }

  .auth-sheet {
    border-left: 0;
    border-top: 1px solid var(--ef-rule);
  }
}
</style>
