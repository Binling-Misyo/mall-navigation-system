<template>
  <div class="page-container uc">
    <!-- ① 用户信息头 -->
    <header class="uc-head">
      <el-upload
        class="avatar-uploader"
        accept=".jpg,.jpeg,.png,.webp"
        :show-file-list="false"
        :before-upload="beforeAvatarUpload"
        :http-request="handleAvatarUpload"
      >
        <div class="avatar-wrap" title="点击更换头像">
          <el-avatar :size="76" :src="store.user?.avatar || ''" class="avatar">
            {{ (store.user?.nickname || 'U').slice(0, 1) }}
          </el-avatar>
          <span class="avatar-mask">更换头像</span>
        </div>
      </el-upload>

      <div class="uc-id">
        <p class="ef-eyebrow slash">Profile</p>
        <h1 class="uc-name">{{ store.user?.nickname || '未登录' }}</h1>
        <ul class="ef-facts ef-field">
          <li>@{{ store.user?.username }}</li>
          <li>{{ roleText }}</li>
          <li>手机号 {{ store.user?.phone || '未绑定' }}</li>
        </ul>
      </div>

      <div class="uc-acts">
        <el-button plain @click="onLogout">
          <el-icon><SwitchButton /></el-icon>
          退出登录
        </el-button>
      </div>
    </header>

    <!-- ② 分区导航 + 内容（窄屏时导航自动横过来） -->
    <div class="uc-body">
      <nav class="ef-rail uc-nav" aria-label="个人中心分区">
        <button type="button" :aria-current="activeTab === 'profile' ? 'page' : undefined" @click="activeTab = 'profile'">
          <small>Profile</small>我的资料
        </button>
        <button type="button" :aria-current="activeTab === 'favorites' ? 'page' : undefined" @click="activeTab = 'favorites'">
          <small>Favorites</small>我的收藏
        </button>
        <button type="button" :aria-current="activeTab === 'history' ? 'page' : undefined" @click="activeTab = 'history'">
          <small>History</small>浏览记录
        </button>
        <button type="button" :aria-current="activeTab === 'comments' ? 'page' : undefined" @click="activeTab = 'comments'">
          <small>Reviews</small>我的评价
        </button>
      </nav>

      <div class="uc-main">
        <!-- ———— 我的资料 ———— -->
        <section v-if="activeTab === 'profile'" class="pane">
          <header class="pane-head">
            <h2 class="ef-pair pane-title">
              <span class="ef-eyebrow slash">Profile</span>
              <span>我的资料</span>
            </h2>
          </header>

          <el-form ref="profileFormRef" :model="profileForm" :rules="profileRules" label-position="top" class="profile-form">
            <el-form-item label="昵称" prop="nickname">
              <el-input v-model="profileForm.nickname" maxlength="20" show-word-limit placeholder="1–20 位昵称" />
            </el-form-item>

            <el-form-item label="手机号" prop="phone">
              <el-input v-model="profileForm.phone" maxlength="11" placeholder="输入 11 位新手机号" />
              <p class="field-hint text-muted">
                当前绑定：{{ store.user?.phone || '未绑定' }}。接口按脱敏返回手机号，
                <strong>留空保存将清除已绑定手机号</strong>；不修改请勿留空保存。
              </p>
            </el-form-item>

            <div class="form-actions">
              <el-button type="primary" :loading="profileSaving" @click="saveProfile">保存修改</el-button>
              <el-button plain @click="openPwdDialog">修改密码</el-button>
            </div>
          </el-form>
        </section>

        <!-- ———— 我的收藏 ———— -->
        <section v-if="activeTab === 'favorites'" class="pane">
          <header class="pane-head">
            <h2 class="ef-pair pane-title">
              <span class="ef-eyebrow slash">Favorites</span>
              <span>我的收藏</span>
            </h2>
            <p class="ef-field">共 <span data-fx-load>{{ favTotal }}</span> 家</p>
          </header>

          <div v-loading="favLoading" class="pane-body">
            <ul v-if="favorites.length" class="ef-rows">
              <li v-for="item in favorites" :key="item.merchant_id">
                <div class="row-main">
                  <LogoAvatar :src="item.logo" :name="item.name" :size="52" />
                  <div class="row-text">
                    <router-link :to="`/merchants/${item.merchant_id}`" class="row-name">{{ item.name }}</router-link>
                    <div class="meta">
                      <span>{{ [item.floor_no, item.shop_no].filter(Boolean).join(' · ') || '位置待完善' }}</span>
                      <span>评分 {{ formatRating(item.rating) }}</span>
                      <span>收藏于 {{ formatDateTime(item.created_at) }}</span>
                    </div>
                  </div>
                </div>
                <div class="acts">
                  <el-button size="small" @click="$router.push(`/merchants/${item.merchant_id}`)">详情</el-button>
                  <el-button size="small" plain :loading="favRemovingId === item.merchant_id" @click="cancelFavorite(item)">
                    取消收藏
                  </el-button>
                </div>
              </li>
            </ul>

            <div v-else-if="!favLoading" class="empty">
              <p class="ef-empty">还没有收藏任何商家。收藏的店铺会按收藏时间列在这里。</p>
              <p class="ef-actions">
                <el-button type="primary" @click="$router.push('/merchants')">去逛逛</el-button>
              </p>
            </div>
          </div>

          <div v-if="favTotal > PAGE_SIZE" class="row-pager">
            <el-pagination
              background
              layout="prev, pager, next"
              :total="favTotal"
              :page-size="PAGE_SIZE"
              :current-page="favPage"
              @current-change="onFavPageChange"
            />
          </div>
        </section>

        <!-- ———— 浏览记录 ———— -->
        <section v-if="activeTab === 'history'" class="pane">
          <header class="pane-head">
            <h2 class="ef-pair pane-title">
              <span class="ef-eyebrow slash">History</span>
              <span>浏览记录</span>
            </h2>
            <el-button v-if="historyTotal" link type="danger" @click="clearAllHistory">
              <el-icon><Delete /></el-icon>
              清空记录
            </el-button>
          </header>

          <div v-loading="historyLoading" class="pane-body">
            <ul v-if="historyList.length" class="ef-rows">
              <li v-for="item in historyList" :key="item.merchant_id">
                <div class="row-main">
                  <LogoAvatar :src="item.logo" :name="item.name" :size="52" />
                  <div class="row-text">
                    <router-link :to="`/merchants/${item.merchant_id}`" class="row-name">{{ item.name }}</router-link>
                    <div class="meta">
                      <span>{{ [item.floor_no, item.shop_no].filter(Boolean).join(' · ') || '位置待完善' }}</span>
                      <span>浏览于 {{ formatDateTime(item.viewed_at) }}</span>
                    </div>
                  </div>
                </div>
                <div class="acts">
                  <el-button size="small" @click="$router.push(`/merchants/${item.merchant_id}`)">详情</el-button>
                </div>
              </li>
            </ul>

            <div v-else-if="!historyLoading" class="empty">
              <p class="ef-empty">还没有浏览记录。看过的店铺会按浏览时间列在这里。</p>
            </div>
          </div>

          <div v-if="historyTotal > PAGE_SIZE" class="row-pager">
            <el-pagination
              background
              layout="prev, pager, next"
              :total="historyTotal"
              :page-size="PAGE_SIZE"
              :current-page="historyPage"
              @current-change="onHistoryPageChange"
            />
          </div>
        </section>

        <!-- ———— 我的评价 ———— -->
        <section v-if="activeTab === 'comments'" class="pane">
          <header class="pane-head">
            <h2 class="ef-pair pane-title">
              <span class="ef-eyebrow slash">Reviews</span>
              <span>我的评价</span>
            </h2>
            <p class="ef-field">共 <span data-fx-load>{{ commentsTotal }}</span> 条</p>
          </header>

          <div v-loading="commentsLoading" class="pane-body">
            <ul v-if="myComments.length" class="ef-rows">
              <li v-for="item in myComments" :key="item.id">
                <div class="row-main">
                  <div class="row-text">
                    <div class="comment-head">
                      <router-link :to="`/merchants/${item.merchant_id}`" class="row-name">{{ item.merchant_name }}</router-link>
                      <el-rate :model-value="Number(item.rating) || 0" disabled size="small" />
                      <span v-if="item.status === 0" class="ef-state is-hidden">已隐藏</span>
                    </div>
                    <p class="comment-text">{{ item.content }}</p>
                    <p v-if="item.reply" class="comment-reply">
                      <span class="reply-label">商家回复：</span>{{ item.reply }}
                    </p>
                    <div class="meta">
                      <span>{{ formatDateTime(item.created_at) }}</span>
                    </div>
                  </div>
                </div>
                <div class="acts">
                  <el-button size="small" plain type="danger" @click="removeComment(item)">删除</el-button>
                </div>
              </li>
            </ul>

            <div v-else-if="!commentsLoading" class="empty">
              <p class="ef-empty">还没有发表过评价。写下的评价会按时间列在这里。</p>
              <p class="ef-actions">
                <el-button type="primary" @click="$router.push('/merchants')">去找家店看看</el-button>
              </p>
            </div>
          </div>

          <div v-if="commentsTotal > PAGE_SIZE" class="row-pager">
            <el-pagination
              background
              layout="prev, pager, next"
              :total="commentsTotal"
              :page-size="PAGE_SIZE"
              :current-page="commentsPage"
              @current-change="onCommentsPageChange"
            />
          </div>
        </section>
      </div>
    </div>

    <!-- ③ 修改密码弹窗（接口：POST /api/auth/change-password，含图形验证码） -->
    <el-dialog
      v-model="pwdDialogVisible"
      title="修改密码"
      width="min(440px, calc(100vw - 2rem))"
      destroy-on-close
      @closed="resetPwdForm"
    >
      <el-form ref="pwdFormRef" :model="pwdForm" :rules="pwdRules" label-position="top">
        <el-form-item label="当前密码" prop="old_password">
          <el-input v-model="pwdForm.old_password" type="password" show-password placeholder="请输入当前密码" />
        </el-form-item>
        <el-form-item label="新密码" prop="new_password">
          <el-input v-model="pwdForm.new_password" type="password" show-password placeholder="6–32 位新密码" />
        </el-form-item>
        <el-form-item label="确认新密码" prop="new_password_confirm">
          <el-input v-model="pwdForm.new_password_confirm" type="password" show-password placeholder="再次输入新密码" />
        </el-form-item>
        <el-form-item label="图形验证码" prop="captcha">
          <div class="captcha-row">
            <el-input v-model="pwdForm.captcha" maxlength="4" placeholder="输入右侧验证码" />
            <CaptchaBox ref="pwdCaptchaRef" :height="40" />
          </div>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="pwdDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="pwdSubmitting" @click="submitPwdChange">确认修改</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<!--
  个人中心（登录用户 / 商家 / 管理员均可在前台使用）
  - 头卡：头像上传（POST /api/user/avatar，multipart 字段 avatar）、昵称、角色、退出登录
  - 我的资料：昵称 + 手机号修改（PUT /api/user/profile；手机号空串=清除，保存前后均有提示），保存后刷新 store.fetchMe()
  - 我的收藏 / 浏览记录（可清空）/ 我的评价（可删除）：均为分页列表
  - 修改密码弹窗：POST /api/auth/change-password（含图形验证码）
-->
<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useUserStore } from '../../stores/user'
import { changePassword } from '../../api/auth'
import {
  clearHistory,
  deleteComment,
  getFavorites,
  getHistory,
  getMyComments,
  removeFavorite,
  updateProfile,
  uploadAvatar
} from '../../api/userCenter'
import LogoAvatar from '../../components/portal/LogoAvatar.vue'
import CaptchaBox from '../../components/portal/CaptchaBox.vue'
import { formatDateTime, formatRating } from '../../components/portal/format'

const PAGE_SIZE = 8

const router = useRouter()
const store = useUserStore()

const activeTab = ref('profile')

/** 角色展示文案 */
const roleText = computed(() => {
  const map = { user: '普通用户', merchant: '商家', admin: '管理员' }
  return map[store.user?.role] || '用户'
})

// ———— ① 资料编辑 ————
const profileFormRef = ref(null)
const profileSaving = ref(false)
const profileForm = reactive({ nickname: '', phone: '' })

const profileRules = {
  nickname: [
    { required: true, message: '请输入昵称', trigger: 'blur' },
    { min: 1, max: 20, message: '昵称长度 1–20 位', trigger: 'blur' }
  ],
  phone: [{ pattern: /^1\d{10}$/, message: '请输入 11 位手机号', trigger: 'blur' }]
}

// 用户信息就绪后填充昵称（手机号脱敏，不能回填，只能重新输入）
watch(
  () => store.user?.nickname,
  (nickname) => {
    if (nickname && !profileForm.nickname) profileForm.nickname = nickname
  },
  { immediate: true }
)

async function saveProfile() {
  const valid = await profileFormRef.value.validate().catch(() => false)
  if (!valid) return

  const phone = profileForm.phone.trim()
  // 空串在接口语义中是「清除手机号」，先与用户确认避免误操作
  if (!phone && store.user?.phone) {
    try {
      await ElMessageBox.confirm('手机号一栏留空保存，将清除当前已绑定的手机号。确定继续吗？', '清除手机号确认', {
        type: 'warning',
        confirmButtonText: '清除并保存',
        cancelButtonText: '返回填写'
      })
    } catch (e) {
      return
    }
  }

  profileSaving.value = true
  try {
    await updateProfile({ nickname: profileForm.nickname.trim(), phone })
    await store.fetchMe() // 保存成功后刷新全局用户信息
    profileForm.phone = ''
    ElMessage.success('资料已保存')
  } catch (e) {
    /* 错误提示由 http.js 统一处理 */
  } finally {
    profileSaving.value = false
  }
}

/** 头像上传前置校验：类型 + 大小（≤2MB，与后端一致） */
function beforeAvatarUpload(file) {
  const allowed = ['image/jpeg', 'image/png', 'image/webp']
  if (!allowed.includes(file.type)) {
    ElMessage.error('仅支持 jpg / png / webp 格式的头像')
    return false
  }
  if (file.size > 2 * 1024 * 1024) {
    ElMessage.error('头像大小不能超过 2MB')
    return false
  }
  return true
}

/** 自定义上传：走统一 axios 实例（携带 Cookie 与统一错误提示） */
async function handleAvatarUpload(options) {
  try {
    await uploadAvatar(options.file)
    options.onSuccess?.({})
    ElMessage.success('头像已更新')
    await store.fetchMe()
  } catch (e) {
    options.onError?.(e)
  }
}

// ———— ② 修改密码 ————
const pwdDialogVisible = ref(false)
const pwdFormRef = ref(null)
const pwdCaptchaRef = ref(null)
const pwdSubmitting = ref(false)
const pwdForm = reactive({
  old_password: '',
  new_password: '',
  new_password_confirm: '',
  captcha: ''
})

function validateNewConfirm(rule, value, callback) {
  if (!value) return callback(new Error('请再次输入新密码'))
  if (value !== pwdForm.new_password) return callback(new Error('两次输入的新密码不一致'))
  callback()
}

const pwdRules = {
  old_password: [{ required: true, message: '请输入当前密码', trigger: 'blur' }],
  new_password: [
    { required: true, message: '请输入新密码', trigger: 'blur' },
    { min: 6, max: 32, message: '密码长度 6–32 位', trigger: 'blur' }
  ],
  new_password_confirm: [{ required: true, validator: validateNewConfirm, trigger: 'blur' }],
  captcha: [{ required: true, message: '请输入图形验证码', trigger: 'blur' }]
}

function openPwdDialog() {
  pwdDialogVisible.value = true
}

function resetPwdForm() {
  pwdForm.old_password = ''
  pwdForm.new_password = ''
  pwdForm.new_password_confirm = ''
  pwdForm.captcha = ''
}

async function submitPwdChange() {
  const valid = await pwdFormRef.value.validate().catch(() => false)
  if (!valid) return

  pwdSubmitting.value = true
  try {
    await changePassword({
      old_password: pwdForm.old_password,
      new_password: pwdForm.new_password,
      new_password_confirm: pwdForm.new_password_confirm,
      captcha: pwdForm.captcha.trim()
    })
    ElMessage.success('密码修改成功')
    pwdDialogVisible.value = false
  } catch (e) {
    // 验证码一次性：失败后强制刷新
    pwdCaptchaRef.value?.refresh()
    pwdForm.captcha = ''
  } finally {
    pwdSubmitting.value = false
  }
}

// ———— ③ 我的收藏 ————
const favorites = ref([])
const favTotal = ref(0)
const favPage = ref(1)
const favLoading = ref(false)
const favLoaded = ref(false)
const favRemovingId = ref(null)

async function fetchFavorites() {
  favLoading.value = true
  try {
    const data = await getFavorites({ page: favPage.value, page_size: PAGE_SIZE })
    favorites.value = data?.list || []
    favTotal.value = data?.total || 0
  } catch (e) {
    favorites.value = []
    favTotal.value = 0
  } finally {
    favLoading.value = false
    favLoaded.value = true
  }
}

function onFavPageChange(nextPage) {
  favPage.value = nextPage
  fetchFavorites()
}

async function cancelFavorite(item) {
  favRemovingId.value = item.merchant_id
  try {
    await removeFavorite(item.merchant_id)
    ElMessage.success('已取消收藏')
    // 删除当前页最后一条时回退一页
    if (favorites.value.length === 1 && favPage.value > 1) favPage.value -= 1
    await fetchFavorites()
  } catch (e) {
    /* 错误提示由 http.js 统一处理 */
  } finally {
    favRemovingId.value = null
  }
}

// ———— ④ 浏览记录 ————
const historyList = ref([])
const historyTotal = ref(0)
const historyPage = ref(1)
const historyLoading = ref(false)
const historyLoaded = ref(false)

async function fetchHistory() {
  historyLoading.value = true
  try {
    const data = await getHistory({ page: historyPage.value, page_size: PAGE_SIZE })
    historyList.value = data?.list || []
    historyTotal.value = data?.total || 0
  } catch (e) {
    historyList.value = []
    historyTotal.value = 0
  } finally {
    historyLoading.value = false
    historyLoaded.value = true
  }
}

function onHistoryPageChange(nextPage) {
  historyPage.value = nextPage
  fetchHistory()
}

async function clearAllHistory() {
  try {
    await ElMessageBox.confirm('清空后无法恢复，确定清空全部浏览记录吗？', '清空浏览记录', {
      type: 'warning',
      confirmButtonText: '清空',
      cancelButtonText: '取消'
    })
  } catch (e) {
    return
  }
  try {
    await clearHistory()
    ElMessage.success('浏览记录已清空')
    historyPage.value = 1
    fetchHistory()
  } catch (e) {
    /* 错误提示由 http.js 统一处理 */
  }
}

// ———— ⑤ 我的评价 ————
const myComments = ref([])
const commentsTotal = ref(0)
const commentsPage = ref(1)
const commentsLoading = ref(false)
const commentsLoaded = ref(false)

async function fetchMyComments() {
  commentsLoading.value = true
  try {
    const data = await getMyComments({ page: commentsPage.value, page_size: PAGE_SIZE })
    myComments.value = data?.list || []
    commentsTotal.value = data?.total || 0
  } catch (e) {
    myComments.value = []
    commentsTotal.value = 0
  } finally {
    commentsLoading.value = false
    commentsLoaded.value = true
  }
}

function onCommentsPageChange(nextPage) {
  commentsPage.value = nextPage
  fetchMyComments()
}

async function removeComment(item) {
  try {
    await ElMessageBox.confirm('确定删除这条评价吗？删除后不可恢复。', '删除评价', {
      type: 'warning',
      confirmButtonText: '删除',
      cancelButtonText: '取消'
    })
  } catch (e) {
    return
  }
  try {
    await deleteComment(item.id)
    ElMessage.success('评价已删除')
    if (myComments.value.length === 1 && commentsPage.value > 1) commentsPage.value -= 1
    fetchMyComments()
  } catch (e) {
    /* 错误提示由 http.js 统一处理 */
  }
}

// ———— 标签懒加载：首次切换到对应标签时才请求 ————
watch(activeTab, (tab) => {
  if (tab === 'favorites' && !favLoaded.value) fetchFavorites()
  if (tab === 'history' && !historyLoaded.value) fetchHistory()
  if (tab === 'comments' && !commentsLoaded.value) fetchMyComments()
})

// ———— 退出登录 ————
async function onLogout() {
  await store.logout()
  ElMessage.success('已退出登录')
  router.push('/login')
}
</script>

<style scoped>
.uc {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

/* 头：头像 / 身份字段 / 退出 */
.uc-head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 1rem 1.25rem;
  padding-bottom: 1.5rem;
  border-bottom: 1px solid var(--ef-ink);
}

.avatar-wrap {
  position: relative;
  display: block;
  width: 76px;
  height: 76px;
  overflow: hidden;
  cursor: pointer;
}

.avatar {
  font-size: 30px;
}

.avatar-mask {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: color-mix(in srgb, var(--ef-ink) 72%, transparent);
  color: var(--ef-panel);
  font-size: var(--ef-t-field);
  font-weight: 700;
  opacity: 0;
  transition: opacity 0.15s;
}

.avatar-wrap:hover .avatar-mask {
  opacity: 1;
}

.uc-id {
  flex: 1;
  min-width: 12rem;
}

.uc-name {
  margin: 0.15rem 0 0.5rem;
  font-size: clamp(1.5rem, 3vw, 2rem);
  font-weight: 800;
  line-height: 1.2;
}

.uc-acts {
  flex: none;
}

/* 分区导航（.ef-rail 的按钮版：当前项整格强调色 + 切角） */
.uc-body {
  display: grid;
  grid-template-columns: 12rem minmax(0, 1fr);
}

.uc-nav button {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 0.1rem;
  padding: 0.4rem 1.25rem;
  border: 0;
  background: none;
  color: var(--ef-ink-2);
  font: inherit;
  line-height: 1.3;
  text-align: left;
}

.uc-nav button small {
  font-family: var(--ef-font-ui);
  font-size: 0.6rem;
  font-stretch: var(--ef-wider);
  font-weight: 600;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  opacity: 0.75;
}

.uc-nav button:hover {
  color: var(--ef-ink);
}

.uc-nav button[aria-current='page'] {
  background: linear-gradient(-45deg, transparent calc(var(--ef-cut) - 0.5px), var(--ef-signal) var(--ef-cut));
  color: var(--ef-on-signal);
  font-weight: 700;
}

.uc-nav button[aria-current='page'] small {
  color: var(--ef-on-signal);
  opacity: 1;
}

.uc-main {
  min-width: 0;
  padding-left: 1.5rem;
}

/* 分区内容 */
.pane-head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 0.5rem 1rem;
  margin-bottom: 1rem;
}

.pane-title {
  margin: 0;
}

.pane-title > :last-child {
  font-size: var(--ef-t-h2);
}

.pane-head p {
  margin: 0;
}

.pane-body {
  min-height: 8rem;
}

.pane-body .ef-rows {
  margin: 0;
}

.pane-body .ef-rows > li {
  padding-right: 0;
  padding-left: 0;
}

.row-main {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  min-width: 0;
}

.row-text {
  min-width: 0;
}

.row-name {
  display: inline-block;
  color: var(--ef-ink);
  font-size: var(--ef-t-body);
  font-weight: 700;
  line-height: 1.5;
  text-decoration: underline;
  text-decoration-color: transparent;
  text-decoration-thickness: 0.4em;
  text-underline-offset: -0.18em;
  text-decoration-skip-ink: none;
  transition: text-decoration-color 0.15s;
}

.row-name:hover {
  text-decoration-color: var(--ef-signal);
}

:root[data-theme='dark'] .row-name:hover {
  text-decoration-thickness: 1.5px;
  text-underline-offset: 0.25em;
}

.comment-head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.4rem 0.75rem;
}

.comment-text {
  margin: 0.5rem 0 0;
  line-height: 1.8;
  white-space: pre-wrap;
  word-break: break-word;
}

.comment-reply {
  margin: 0.6rem 0 0;
  padding-left: 0.8rem;
  border-left: 3px solid var(--ef-ink);
  color: var(--ef-ink-2);
  font-size: var(--ef-t-field);
  line-height: 1.7;
}

.reply-label {
  margin-right: 0.35em;
  color: var(--ef-ink);
  font-weight: 700;
}

.profile-form {
  max-width: 28rem;
}

.field-hint {
  margin: 0.4rem 0 0;
  font-size: var(--ef-t-field);
  line-height: 1.7;
}

.form-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
  margin-top: 0.5rem;
}

/* 空状态：细线框里铺斜线纹，中间一块纸色底的句子 */
.empty {
  padding: 1.75rem 1rem;
  border: 1px solid var(--ef-rule);
  background: var(--ef-hatch);
  text-align: center;
}

.empty .ef-empty {
  display: inline-block;
  margin: 0;
  padding: 0.25rem 0.6rem;
  background: var(--ef-paper);
}

.empty .ef-actions {
  justify-content: center;
  margin-top: 1rem;
}

.row-pager {
  display: flex;
  justify-content: center;
  margin-top: 1rem;
}

/* 修改密码弹窗 */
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

@media (max-width: 1099px) {
  .uc-body {
    grid-template-columns: minmax(0, 1fr);
  }

  .uc-body .uc-nav {
    padding: 0.75rem 0;
  }

  .uc-nav button {
    min-height: 2.5rem;
    justify-content: center;
    padding: 0.3rem 0.8rem;
  }

  .uc-nav button:first-child {
    padding-left: 0;
  }

  .uc-main {
    padding: 1.25rem 0 0;
  }
}

@media (max-width: 640px) {
  .pane-body .ef-rows > li {
    grid-template-columns: minmax(0, 1fr);
  }

  .pane-body .ef-rows .acts {
    justify-content: flex-start;
  }
}
</style>
