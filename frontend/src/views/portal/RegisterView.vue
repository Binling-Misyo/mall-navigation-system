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
        <p class="ef-lede">加入星光购物中心，逛店不迷路</p>
        <ul v-if="mallCity || mallAddress" class="ef-facts ef-field">
          <li v-if="mallCity">{{ mallCity }}</li>
          <li v-if="mallAddress">{{ mallAddress }}</li>
        </ul>
      </section>

      <!-- 右栏：表单板（1px 细线白板，无圆角无投影） -->
      <section class="auth-sheet">
        <h2 class="ef-pair sheet-title">
          <span class="ef-eyebrow slash">Sign up</span>
          <span>注册</span>
        </h2>

        <el-form ref="formRef" :model="form" :rules="rules" label-position="top" size="large" @keyup.enter="onSubmit">
          <el-form-item label="注册身份" prop="role">
            <el-radio-group v-model="form.role" class="role-group">
              <el-radio value="user" border>
                普通用户
                <span class="role-hint">收藏 · 评价 · 导航</span>
              </el-radio>
              <el-radio value="merchant" border>
                商家入驻
                <span class="role-hint">开店 · 需管理员审核</span>
              </el-radio>
            </el-radio-group>
          </el-form-item>

          <el-form-item label="用户名" prop="username">
            <el-input v-model="form.username" placeholder="3–20 位字母、数字或下划线" clearable />
          </el-form-item>

          <el-row :gutter="12">
            <el-col :xs="24" :sm="12">
              <el-form-item label="昵称" prop="nickname">
                <el-input v-model="form.nickname" placeholder="展示用昵称" clearable maxlength="20" />
              </el-form-item>
            </el-col>
            <el-col :xs="24" :sm="12">
              <el-form-item label="手机号（选填）" prop="phone">
                <el-input v-model="form.phone" placeholder="11 位手机号" clearable maxlength="11" />
              </el-form-item>
            </el-col>
          </el-row>

          <el-form-item label="密码" prop="password">
            <el-input v-model="form.password" type="password" placeholder="6–32 位密码" show-password />
          </el-form-item>

          <el-form-item label="确认密码" prop="password_confirm">
            <el-input v-model="form.password_confirm" type="password" placeholder="再次输入密码" show-password />
          </el-form-item>

          <el-form-item label="图形验证码" prop="captcha">
            <div class="captcha-row">
              <el-input v-model="form.captcha" placeholder="输入右侧验证码" maxlength="4" />
              <CaptchaBox ref="captchaRef" />
            </div>
          </el-form-item>

          <el-button type="primary" class="submit-btn" size="large" :loading="loading" @click="onSubmit">
            注册
          </el-button>
        </el-form>

        <p class="sheet-foot">
          <span class="text-muted">已有账号？</span>
          <router-link :to="{ path: '/login', query: route.query }" class="foot-link">直接登录</router-link>
        </p>
      </section>
    </div>

    <p class="auth-foot ef-field">星光购物中心 · 线下购物导航系统</p>
  </div>
</template>

<!--
  注册页（独立于 PortalLayout 的全屏页面，自带页面骨架）
  - 身份选择（普通用户 / 商家）、用户名、昵称、手机号（选填）、密码、确认密码、图形验证码
  - 前端 el-form rules 校验 + 服务端错误提示（http.js 统一弹出）
  - 注册成功即自动登录（后端建立 Session），商家跳转店铺完善页，用户回首页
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
  role: 'user',
  username: '',
  nickname: '',
  phone: '',
  password: '',
  password_confirm: '',
  captcha: ''
})

/** 确认密码一致性校验 */
function validateConfirm(rule, value, callback) {
  if (!value) return callback(new Error('请再次输入密码'))
  if (value !== form.password) return callback(new Error('两次输入的密码不一致'))
  callback()
}

const rules = {
  role: [{ required: true, message: '请选择注册身份', trigger: 'change' }],
  username: [
    { required: true, message: '请输入用户名', trigger: 'blur' },
    { pattern: /^[A-Za-z0-9_]{3,20}$/, message: '3–20 位字母、数字或下划线', trigger: 'blur' }
  ],
  nickname: [
    { required: true, message: '请输入昵称', trigger: 'blur' },
    { min: 1, max: 20, message: '昵称长度 1–20 位', trigger: 'blur' }
  ],
  phone: [{ pattern: /^1\d{10}$/, message: '请输入 11 位手机号', trigger: 'blur' }],
  password: [
    { required: true, message: '请输入密码', trigger: 'blur' },
    { min: 6, max: 32, message: '密码长度 6–32 位', trigger: 'blur' }
  ],
  password_confirm: [{ required: true, validator: validateConfirm, trigger: 'blur' }],
  captcha: [{ required: true, message: '请输入图形验证码', trigger: 'blur' }]
}

/** 注册提交 */
async function onSubmit() {
  if (loading.value) return
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) return

  loading.value = true
  try {
    const user = await store.register({
      role: form.role,
      username: form.username.trim(),
      nickname: form.nickname.trim(),
      phone: form.phone.trim() || undefined, // 选填字段留空则不提交
      password: form.password,
      password_confirm: form.password_confirm,
      captcha: form.captcha.trim()
    })
    ElMessage.success('注册成功，已自动登录')
    if (user.role === 'merchant') {
      // 商家注册后需先完善店铺资料，等待管理员审核
      router.push('/merchant-console/shop')
    } else {
      router.push('/')
    }
  } catch (e) {
    // 验证码一次性：失败后必须换一张，避免重复提交旧码
    captchaRef.value?.refresh()
    form.captcha = ''
  } finally {
    loading.value = false
  }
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
  grid-template-columns: minmax(0, 1fr) minmax(0, 29rem);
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

/* 身份选择：两个等宽的细线框，选中由 Element 的墨色状态表达 */
.role-group {
  display: flex;
  gap: 0.5rem;
  width: 100%;
}

.role-group :deep(.el-radio) {
  flex: 1;
  min-width: 0;
  height: auto;
  margin-right: 0;
  padding: 0.6rem 0.75rem;
  align-items: flex-start;
}

.role-group :deep(.el-radio__label) {
  display: flex;
  flex-direction: column;
  line-height: 1.5;
  white-space: normal;
}

.role-hint {
  color: var(--ef-ink-2);
  font-size: var(--ef-t-field);
  font-weight: 400;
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

@media (max-width: 480px) {
  .role-group {
    flex-direction: column;
  }
}
</style>
