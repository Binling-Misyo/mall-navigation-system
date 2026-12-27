<template>
  <div v-loading="loading" class="page-container nav-page">
    <!-- 面包屑与页头 -->
    <div class="nav-top">
      <p class="ef-crumb ef-field">
        <router-link to="/">首页</router-link>
        <router-link :to="`/merchants/${merchantId}`">商家详情</router-link>
        <span>路线导航</span>
      </p>

      <header class="ef-sheet-head nav-head">
        <div class="head-main">
          <p class="ef-eyebrow slash">Navigation</p>
          <h1 class="nav-title">步行导航</h1>
        </div>
        <button type="button" class="ef-btn small" @click="goBackDetail">
          <el-icon><Back /></el-icon>
          返回商家详情
        </button>
      </header>
      <p class="ef-lede ef-read nav-lede">从你的位置或商场入口出发，一路走到店门口</p>
    </div>

    <template v-if="routeData">
      <!-- 出发位置：我的位置（自动定位 / 自选）或商场入口 -->
      <section class="ef-panel start-card">
        <div class="start-main">
          <p class="ef-eyebrow slash">Start</p>
          <p class="start-name">
            <el-icon><Location /></el-icon>
            <span class="start-name-text">
              {{ startMode === 'user' ? locationStore.location.name : `${routeData.mall?.name || '商场'} · 入口` }}
            </span>
            <span
              v-if="startMode === 'user' && locationStore.location.source === 'default'"
              class="ef-state is-draft"
            >
              默认演示
            </span>
            <span
              v-else-if="startMode === 'user' && locationStore.location.source === 'auto'"
              class="ef-state is-alert"
            >
              自动定位
            </span>
            <span v-else-if="startMode === 'user'" class="ef-state">手动选择</span>
          </p>
          <p class="start-desc text-muted">{{ startDesc }}</p>
        </div>
        <div class="start-actions">
          <div class="ef-seg start-seg" role="radiogroup" aria-label="出发位置">
            <label>
              <input v-model="startMode" type="radio" name="start-mode" value="user" />
              <span>我的位置</span>
            </label>
            <label>
              <input v-model="startMode" type="radio" name="start-mode" value="entrance" />
              <span>商场入口</span>
            </label>
          </div>
          <el-button size="small" plain @click="pickerVisible = true">
            <el-icon><Aim /></el-icon>
            定位 / 选择位置
          </el-button>
        </div>
      </section>

      <!-- 未配置 Key 的友好提示（仍展示文字指引信息） -->
      <el-alert
        v-if="!hasKey"
        type="warning"
        show-icon
        :closable="false"
        title="未配置高德地图 Key，暂无法展示地图路线"
        description="请联系管理员在 .env 中配置 VITE_AMAP_KEY / VITE_AMAP_SECURITY_CODE。以下仍提供楼层、铺位与入口信息，可对照商场导视牌前往。"
      />
      <!-- 地图加载/路线规划失败的降级提示 -->
      <el-alert
        v-else-if="mapFailed"
        type="warning"
        show-icon
        :closable="false"
        title="路线规划暂时失败"
        description="可能是网络波动或高德服务额度受限，请稍后刷新重试。以下仍提供入口与楼层信息。"
      />

      <!-- 路线概览卡 -->
      <section class="ef-panel overview-card">
        <div class="overview-route">
          <div class="point">
            <span class="point-dot start" aria-hidden="true"></span>
            <div class="point-text">
              <p class="point-label ef-field">起点 · {{ startMode === 'user' ? '我的位置' : '商场入口' }}</p>
              <p class="point-value">
                {{ startMode === 'user' ? locationStore.location.name : (routeData.mall?.name || '星光购物中心') }}
              </p>
              <p class="point-sub text-muted">{{ startSubText }}</p>
            </div>
          </div>

          <div class="route-dash" aria-hidden="true"></div>

          <div class="point">
            <span class="point-dot end" aria-hidden="true"></span>
            <div class="point-text">
              <p class="point-label ef-field">终点 · 目标店铺</p>
              <p class="point-value">{{ routeData.merchant?.name }}</p>
              <p class="point-sub text-muted">
                {{ floorShopText }}
              </p>
            </div>
          </div>
        </div>

        <div v-if="routeSteps || straightDistance !== null" class="overview-stats">
          <template v-if="routeSteps">
            <div class="stat">
              <span class="stat-value">{{ formatDistance(routeSteps.distance) }}</span>
              <span class="stat-label">全程距离</span>
            </div>
            <div class="stat">
              <span class="stat-value">约 {{ formatDuration(routeSteps.time) }}</span>
              <span class="stat-label">预计步行</span>
            </div>
            <div class="stat">
              <span class="stat-value">{{ routeSteps.steps.length }} 步</span>
              <span class="stat-label">路线步骤</span>
            </div>
          </template>
          <div v-if="straightDistance !== null" class="stat">
            <span class="stat-value">{{ formatDistance(straightDistance) }}</span>
            <span class="stat-label">直线距离</span>
          </div>
        </div>
      </section>

      <!-- 起点过远（跨城自选位置）：步行导航不适用，仅展示直线距离 -->
      <el-alert
        v-if="startTooFar"
        type="info"
        show-icon
        :closable="false"
        title="起点距离商场较远，仅展示直线距离"
        :description="`当前位置距目标店铺约 ${formatDistance(straightDistance)}，步行路线仅支持同城短途。可切换为「商场入口」，或点击「定位 / 选择位置」选择周口师范学院周边地点。`"
      />

      <!-- 地图（已配置 Key、起点在同城范围内且未失败时渲染；规划结果通过 AmapRouteView 事件回传） -->
      <section v-if="hasKey && !mapFailed && !startTooFar" class="ef-panel map-section">
        <AmapRouteView
          v-if="startPoint && routeData.merchant?.lng && routeData.merchant?.lat"
          :key="routeKey"
          :start="startPoint"
          :merchant="routeData.merchant"
          height="420px"
          @steps="onSteps"
          @failed="onRouteFailed"
        />
        <p v-else class="ef-empty map-empty">起终点坐标缺失，无法规划路线</p>
      </section>

      <!-- 分步文字指引 -->
      <section class="ef-panel steps-card">
        <h2 class="panel-head">
          <span class="ef-pair"><span class="ef-eyebrow">Steps</span><span>步行指引</span></span>
          <span v-if="routeSteps" class="ef-field">{{ routeSteps.steps.length }} 步</span>
        </h2>

        <div v-if="routeSteps" class="steps-list">
          <div v-for="(step, index) in routeSteps.steps" :key="index" class="step-item">
            <span class="step-index ef-tag">{{ index + 1 }}</span>
            <span class="step-instruction ef-read">{{ step.instruction }}</span>
            <span class="step-distance ef-field">{{ formatDistance(step.distance) }}</span>
          </div>
        </div>

        <div v-else-if="hasKey && !mapFailed && !startTooFar" class="steps-loading">
          <el-skeleton :rows="3" animated />
        </div>

        <!-- 无 Key / 规划失败 / 起点过远时的文字兜底信息 -->
        <div v-else class="fallback-info">
          <el-descriptions :column="1" border>
            <el-descriptions-item :label="startMode === 'user' ? '我的位置' : '商场入口'">
              {{ startMode === 'user' ? (startPoint?.name || '--') : (routeData.mall?.name || '星光购物中心') }}
              <template v-if="startMode === 'entrance'">
                · {{ routeData.mall?.address || '地址信息维护中' }}
              </template>
            </el-descriptions-item>
            <el-descriptions-item v-if="startPoint" label="出发坐标">
              {{ formatCoord(startPoint.lng) }}, {{ formatCoord(startPoint.lat) }}
            </el-descriptions-item>
            <el-descriptions-item v-if="straightDistance !== null" label="直线距离">
              {{ formatDistance(straightDistance) }}
            </el-descriptions-item>
            <el-descriptions-item label="目标店铺">
              {{ routeData.merchant?.name }}（{{ floorShopText }}）
            </el-descriptions-item>
          </el-descriptions>
          <p class="fallback-tip text-muted">
            <template v-if="startTooFar">
              起点距离较远，步行导航仅支持同城短途；可切换为「商场入口」或选择周口师范学院周边的位置。
            </template>
            <template v-else>
              进入商场后，可沿楼层导视牌前往 {{ floorShopText }}；如需地图路线，请稍后刷新重试或联系管理员检查高德 Key 配置。
            </template>
          </p>
        </div>
      </section>
    </template>

    <!-- 游客禁用导航：提示需要登录 -->
    <div v-else-if="!loading && !store.isLoggedIn" class="state-block">
      <p class="ef-eyebrow slash">Sign in required</p>
      <p class="ef-empty state-text">登录后才能使用路线导航功能</p>
      <p class="ef-actions">
        <button type="button" class="ef-btn go" @click="goLogin">去登录</button>
        <button type="button" class="ef-btn" @click="goBackDetail">返回商家详情</button>
      </p>
    </div>

    <div v-else-if="!loading" class="state-block">
      <p class="ef-eyebrow slash">Not found</p>
      <p class="ef-empty state-text">未找到该商家的导航信息</p>
      <p class="ef-actions">
        <button type="button" class="ef-btn go" @click="$router.push('/merchants')">返回商家列表</button>
      </p>
    </div>

    <LocationPicker v-model="pickerVisible" />
  </div>
</template>

<!--
  路线导航页
  - GET /api/navigation/route?merchant_id= 获取商场入口与商家（终点）坐标及楼层铺位
  - 起点可选「我的位置」（自动定位 / 自选城市地点，位置仓库全站共享）或「商场入口」
  - 已配置高德 Key 且起点在同城范围（≤5km）：AMap.Walking 规划路线并绘制，展示距离/耗时与分步文字指引
  - 未配置 Key、规划失败或起点过远：el-alert 友好提示 + 起点/直线距离/楼层/铺位文字信息兜底
-->
<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { getNavigationRoute } from '../../api/public'
import AmapRouteView from '../../components/portal/AmapRouteView.vue'
import LocationPicker from '../../components/portal/LocationPicker.vue'
import { useLocationStore } from '../../stores/location'
import { useUserStore } from '../../stores/user'
import { distanceMeters } from '../../utils/geo'
import { formatDistance, formatDuration } from '../../components/portal/format'

const route = useRoute()
const router = useRouter()

const locationStore = useLocationStore()
const store = useUserStore()

// 构建期注入的高德 Key（为空时进入无 Key 降级模式）
const hasKey = Boolean(import.meta.env.VITE_AMAP_KEY)

const merchantId = computed(() => Number(route.params.id))

const routeData = ref(null)
const loading = ref(false)
const mapFailed = ref(false)
const routeSteps = ref(null) // { distance, time, steps: [{ instruction, distance }] }
const pickerVisible = ref(false)

/** 起点模式：user = 我的位置（自动定位/自选），entrance = 商场入口 */
const startMode = ref('user')

/** 当前起点坐标对象（含名称，供地图 Marker 与文字兜底展示） */
const startPoint = computed(() => {
  if (!routeData.value) return null
  if (startMode.value === 'entrance') {
    const entrance = routeData.value.entrance
    if (!entrance) return null
    return { name: '商场入口', lng: Number(entrance.lng), lat: Number(entrance.lat) }
  }
  const loc = locationStore.location
  return { name: loc.name, lng: Number(loc.lng), lat: Number(loc.lat) }
})

/** 起点到目标店铺的直线距离（米） */
const straightDistance = computed(() => {
  const start = startPoint.value
  const target = routeData.value?.merchant
  if (!start || !target?.lng || !target?.lat) return null
  const value = distanceMeters(start.lng, start.lat, Number(target.lng), Number(target.lat))
  return Number.isFinite(value) ? value : null
})

/** 跨城自选位置时步行路线无意义，超过 5 公里只展示直线距离 */
const startTooFar = computed(() => straightDistance.value !== null && straightDistance.value > 5000)

/** 起点变化时强制重建地图组件，重新规划路线 */
const routeKey = computed(
  () => `${startMode.value}:${startPoint.value?.lng ?? ''}:${startPoint.value?.lat ?? ''}`
)

/** 起点下方说明文案 */
const startDesc = computed(() => {
  if (startMode.value === 'entrance') return routeData.value?.mall?.address || '以商场入口为起点'
  const loc = locationStore.location
  if (loc.source === 'auto') return `${loc.city} · 浏览器自动定位结果`
  if (loc.source === 'manual') return `${loc.city} · 手动选择的地点`
  return `${loc.city} · 默认演示位置，可自动定位或自选城市地点`
})

/** 概览卡起点副文本 */
const startSubText = computed(() => {
  if (startMode.value === 'entrance') return routeData.value?.mall?.address || '地址信息维护中'
  const loc = locationStore.location
  const coords = `${formatCoord(loc.lng)}, ${formatCoord(loc.lat)}`
  return loc.source === 'default' ? `${coords} · 默认演示位置` : `${loc.city} · ${coords}`
})

/** 「楼层 · 铺位」展示文本 */
const floorShopText = computed(() => {
  const target = routeData.value?.merchant
  if (!target) return ''
  const parts = [target.floor_no, target.shop_no].filter(Boolean)
  return parts.length ? parts.join(' · ') : '位置待完善'
})

/** 坐标保留 6 位小数展示 */
function formatCoord(value) {
  const n = Number(value)
  return Number.isFinite(n) ? n.toFixed(6) : '--'
}

async function loadRoute() {
  // 游客禁用导航功能：不请求接口，由模板展示登录提示
  if (!store.isLoggedIn) {
    routeData.value = null
    loading.value = false
    return
  }
  loading.value = true
  mapFailed.value = false
  routeSteps.value = null
  try {
    routeData.value = await getNavigationRoute(merchantId.value)
  } catch (e) {
    routeData.value = null
  } finally {
    loading.value = false
  }
}

/** 步行路线规划成功：接收总距离/总时长/分步指引 */
function onSteps(payload) {
  routeSteps.value = payload
  mapFailed.value = false
}

/** 地图加载或路线规划失败：切换为文字兜底展示 */
function onRouteFailed() {
  mapFailed.value = true
}

function goBackDetail() {
  router.push(`/merchants/${merchantId.value}`)
}

function goLogin() {
  router.push({ path: '/login', query: { redirect: route.fullPath } })
}

// 从导航页直接切换商家时重新加载
watch(
  () => route.params.id,
  () => {
    if (route.params.id) loadRoute()
  }
)

// 起点模式或当前位置变化时，清空上一次的路线结果（地图通过 routeKey 重建）
watch([startMode, () => locationStore.location.lng, () => locationStore.location.lat], () => {
  routeSteps.value = null
  mapFailed.value = false
})

onMounted(loadRoute)
</script>

<style scoped>
.nav-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.nav-top {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.nav-top .ef-crumb {
  margin: 0;
}

.nav-title {
  margin: 0.2rem 0 0;
  font-size: clamp(1.5rem, 4vw, var(--ef-t-title));
  font-weight: 800;
  line-height: 1.25;
}

.nav-head .ef-btn {
  flex: none;
}

.nav-lede {
  margin: 0;
}

/* ———— 出发位置 ———— */
.start-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem 1.5rem;
  flex-wrap: wrap;
}

.start-main {
  min-width: 0;
}

.start-name {
  margin: 0.35rem 0 0;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.4rem 0.55rem;
  font-size: 1.15rem;
  font-weight: 800;
  line-height: 1.4;
  color: var(--ef-ink);
}

.start-name .el-icon {
  flex: none;
  color: var(--ef-ink-2);
}

.start-name-text {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
}

.start-desc {
  margin: 0.3rem 0 0;
}

.start-actions {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-wrap: wrap;
}

.start-seg {
  min-width: 12rem;
}

.start-seg label {
  white-space: nowrap;
}

/* ———— 路线概览 ———— */
.overview-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.25rem 2rem;
  flex-wrap: wrap;
}

.overview-route {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  flex: 1;
  min-width: min(100%, 18rem);
}

.point {
  display: flex;
  align-items: flex-start;
  gap: 0.6rem;
  min-width: 0;
}

.point-dot {
  flex: none;
  width: 0.65rem;
  height: 0.65rem;
  margin-top: 0.45rem;
}

.point-dot.start {
  background: var(--ef-ink);
}

.point-dot.end {
  background: var(--ef-signal);
  border: 1px solid var(--ef-ink);
}

.point-text {
  min-width: 0;
}

.point-label {
  margin: 0;
}

.point-value {
  margin: 0.15rem 0 0;
  font-size: 1.05rem;
  font-weight: 800;
  line-height: 1.4;
  color: var(--ef-ink);
  overflow-wrap: anywhere;
}

.point-sub {
  margin: 0.2rem 0 0;
  font-size: 0.78rem;
  overflow-wrap: anywhere;
}

/* 起点到终点的虚线连接：用小方块点阵，不用圆点 */
.route-dash {
  flex: 1;
  min-width: 2.5rem;
  height: 1px;
  margin-top: 0.78rem;
  background: repeating-linear-gradient(90deg, var(--ef-rule) 0 6px, transparent 6px 12px);
}

.overview-stats {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem 1.5rem;
  padding-left: 1.25rem;
  border-left: 1px solid var(--ef-rule);
}

.stat {
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
  min-width: 4rem;
}

.stat-value {
  font-family: var(--ef-font-ui);
  font-stretch: var(--ef-wide);
  font-size: 1.3rem;
  font-weight: 800;
  line-height: 1.25;
  font-variant-numeric: tabular-nums;
  color: var(--ef-ink);
  white-space: nowrap;
}

.stat-label {
  font-size: 0.72rem;
  color: var(--ef-ink-2);
}

/* ———— 地图 ———— */
.map-section {
  padding: 0.75rem;
}

.map-empty {
  margin: 0.5rem 0;
}

/* ———— 分步指引 ———— */
.panel-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
  margin: 0 0 0.75rem;
  padding-bottom: 0.6rem;
  border-bottom: 1px solid var(--ef-rule);
  font-size: var(--ef-t-h2);
  font-weight: 700;
}

.panel-head .ef-pair > :last-child {
  font-size: var(--ef-t-h2);
}

.steps-list {
  display: flex;
  flex-direction: column;
}

.step-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.7rem 0;
  border-bottom: 1px solid var(--ef-rule);
}

.step-item:last-child {
  padding-bottom: 0.2rem;
  border-bottom: 0;
}

.step-index {
  flex: none;
  justify-content: center;
  min-width: 1.9rem;
  padding: 0.15rem 0.4rem;
}

.step-instruction {
  flex: 1;
  min-width: 0;
  font-size: var(--ef-t-body);
  line-height: 1.65;
  color: var(--ef-ink);
}

.step-distance {
  flex: none;
  white-space: nowrap;
}

.steps-loading {
  padding: 0.5rem 0;
}

.fallback-info {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.fallback-tip {
  margin: 0;
  line-height: 1.8;
}

/* ———— 空 / 未登录状态 ———— */
.state-block {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  max-width: 34rem;
  padding: 1.5rem 0 0.5rem;
}

.state-block .ef-empty {
  margin: 0;
}

.state-block .ef-actions {
  margin-top: 0.5rem;
}

@media (max-width: 640px) {
  /* 窄屏：起点 / 终点纵向排布，避免两列挤压换行 */
  .overview-route {
    flex-direction: column;
    align-items: stretch;
    gap: 0.75rem;
  }

  .route-dash {
    display: none;
  }
}

@media (max-width: 768px) {
  .overview-stats {
    width: 100%;
    padding-left: 0;
    padding-top: 0.85rem;
    border-left: 0;
    border-top: 1px solid var(--ef-rule);
  }

  .start-actions {
    width: 100%;
  }

  .start-seg {
    flex: 1;
    min-width: 0;
  }
}
</style>