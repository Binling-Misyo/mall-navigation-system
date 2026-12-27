<template>
  <div class="amap-view" :class="{ 'is-fullscreen': fullscreen }" :style="{ height }">
    <!-- 未配置 Key：友好占位，不影响页面其他功能 -->
    <div v-if="!hasKey" class="amap-placeholder">
      <el-icon :size="34" class="placeholder-icon"><MapLocation /></el-icon>
      <p class="ef-eyebrow slash">Map unavailable</p>
      <p class="placeholder-title">未配置高德地图 Key</p>
      <p class="placeholder-desc">{{ address || '地图预览暂不可用' }}</p>
    </div>

    <!-- Key 存在但脚本加载失败：同样降级为占位提示 -->
    <div v-else-if="failed" class="amap-placeholder">
      <el-icon :size="34" class="placeholder-icon"><WarningFilled /></el-icon>
      <p class="ef-eyebrow slash">Map failed</p>
      <p class="placeholder-title">地图加载失败</p>
      <p class="placeholder-desc">{{ address || '请稍后刷新重试' }}</p>
    </div>

    <!-- 正常状态：高德地图容器 -->
    <div v-show="hasKey && !failed" ref="mapEl" class="amap-canvas"></div>

    <!-- 全屏切换按钮（小窗右上角 / 全屏内右上角） -->
    <button
      v-if="hasKey && !failed"
      type="button"
      class="ef-chip map-fullscreen-btn"
      :title="fullscreen ? '退出全屏（Esc）' : '全屏查看地图'"
      @click.stop="toggleFullscreen"
    >
      <el-icon><Close v-if="fullscreen" /><FullScreen v-else /></el-icon>
      <span>{{ fullscreen ? '退出全屏' : '全屏查看' }}</span>
    </button>

    <!-- 操作提示（仅小窗显示） -->
    <span v-if="hasKey && !failed && !fullscreen" class="map-hint ef-field">点击地图全屏 · 按住拖动查看</span>
  </div>
</template>

<!--
  AmapView 商家位置地图组件（详情页使用）
  - 通过 @amap/amap-jsapi-loader 加载高德地图 JS API 2.0
  - Key / 安全密钥从构建环境变量读取（VITE_AMAP_KEY / VITE_AMAP_SECURITY_CODE），
    加载前设置 window._AMapSecurityConfig（高德 2.0 安全密钥要求的初始化方式）
  - 点击地图或右上角按钮进入全屏查看（全屏内支持拖动平移与滚轮缩放，Esc 退出）
  - 未配置 Key 或加载失败时显示占位提示，不抛出错误、不阻塞其余功能
-->
<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import AMapLoader from '@amap/amap-jsapi-loader'
import { escapeHtml } from './format'

const props = defineProps({
  /** 经度（GCJ-02 十进制度） */
  lng: { type: [Number, String], required: true },
  /** 纬度（GCJ-02 十进制度） */
  lat: { type: [Number, String], required: true },
  /** 地点名称（Marker 标签） */
  name: { type: String, default: '' },
  /** 地址描述（占位提示兜底文案） */
  address: { type: String, default: '' },
  /** 容器高度 */
  height: { type: String, default: '320px' }
})

// 构建期注入的高德配置；.env 未填则为空串
const hasKey = Boolean(import.meta.env.VITE_AMAP_KEY)
const securityCode = import.meta.env.VITE_AMAP_SECURITY_CODE || ''

const mapEl = ref(null)
const failed = ref(false)
const fullscreen = ref(false)

let mapInstance = null
let markerInstance = null
let bodyOverflow = ''

// Key 无效时官方脚本不回调，加载 Promise 永不落定；超时后按失败处理展示占位
const LOAD_TIMEOUT = 8000

/** 经纬度归一化为 [lng, lat] 数字数组 */
function toPosition() {
  return [Number(props.lng), Number(props.lat)]
}

/** 地图初始化：创建地图实例 + 商家 Marker */
async function initMap() {
  if (!hasKey || !mapEl.value) return
  try {
    // 安全密钥必须在加载 JS API 之前挂到 window 上
    if (securityCode) {
      window._AMapSecurityConfig = { securityJsCode: securityCode }
    }
    const AMap = await Promise.race([
      AMapLoader.load({
        key: import.meta.env.VITE_AMAP_KEY,
        version: '2.0',
        plugins: []
      }),
      new Promise((_, reject) => setTimeout(() => reject(new Error('高德地图脚本加载超时')), LOAD_TIMEOUT))
    ])
    const position = toPosition()
    mapInstance = new AMap.Map(mapEl.value, {
      zoom: 16,
      center: position,
      scrollWheel: false,
      dragEnable: true,
      viewMode: '2D'
    })

    // 点击地图（非拖动）进入全屏查看
    mapInstance.on('click', () => {
      if (!fullscreen.value) enterFullscreen()
    })
    // Marker 顶部悬浮显示商家名称（内容先转义，防 XSS）；墨底板 + 切角，与全站标签一致
    const labelHtml = `<div style="padding:4px 10px;background:#161616;color:#fffefa;font-size:12px;font-weight:700;line-height:1.4;white-space:nowrap;box-shadow:0 2px 8px rgba(0,0,0,.28);clip-path:polygon(0 0,100% 0,100% calc(100% - 6px),calc(100% - 6px) 100%,0 100%);">${escapeHtml(props.name)}</div>`
    markerInstance = new AMap.Marker({
      position,
      title: props.name,
      label: {
        content: labelHtml,
        direction: 'top',
        offset: new AMap.Pixel(0, -6)
      }
    })
    mapInstance.add(markerInstance)
  } catch (e) {
    // 网络异常 / Key 无效等情况统一降级为占位，不向控制台外部抛出
    console.error('[AmapView] 地图加载失败：', e)
    failed.value = true
  }
}

/** 坐标变化（如切换商家）时移动视野 */
function recenter() {
  if (!mapInstance || !markerInstance) return
  const position = toPosition()
  markerInstance.setPosition(position)
  mapInstance.setCenter(position)
}

watch(() => [props.lng, props.lat], recenter)

/** 进入/退出全屏：锁定页面滚动，等待布局稳定后重算地图尺寸 */
function applyFullscreen(enabled) {
  if (fullscreen.value === enabled) return
  fullscreen.value = enabled
  if (enabled) {
    bodyOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
  } else {
    document.body.style.overflow = bodyOverflow
  }
  nextTick(() => {
    window.setTimeout(() => {
      if (!mapInstance) return
      mapInstance.setStatus({ scrollWheel: enabled })
      if (typeof mapInstance.resize === 'function') mapInstance.resize()
    }, 120)
  })
}

function enterFullscreen() {
  applyFullscreen(true)
}

function toggleFullscreen() {
  applyFullscreen(!fullscreen.value)
}

function onKeydown(event) {
  if (event.key === 'Escape' && fullscreen.value) {
    applyFullscreen(false)
  }
}

onMounted(() => {
  window.addEventListener('keydown', onKeydown)
  initMap()
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
  if (fullscreen.value) {
    document.body.style.overflow = bodyOverflow
    fullscreen.value = false
  }
  // 组件卸载时销毁地图实例，释放监听与 DOM
  if (mapInstance) {
    mapInstance.destroy()
    mapInstance = null
    markerInstance = null
  }
})
</script>

<style scoped>
.amap-view {
  position: relative;
  width: 100%;
  overflow: hidden;
  background: var(--ef-paper);
  border: 1px solid var(--ef-rule);
}

.amap-canvas {
  width: 100%;
  height: 100%;
}

.amap-view.is-fullscreen {
  position: fixed;
  inset: 0;
  z-index: 3000;
  height: 100vh !important;
  border: 0;
}

.map-fullscreen-btn {
  position: absolute;
  top: 0.6rem;
  right: 0.6rem;
  z-index: 10;
  cursor: pointer;
}

.map-hint {
  position: absolute;
  right: 0.6rem;
  bottom: 0.6rem;
  z-index: 10;
  padding: 0.1rem 0.5rem;
  border: 1px solid var(--ef-rule);
  background: var(--ef-panel);
  pointer-events: none;
}

.amap-placeholder {
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  padding: 1rem;
  text-align: center;
  background: var(--ef-hatch), var(--ef-paper);
}

.placeholder-icon {
  margin-bottom: 0.3rem;
  color: var(--ef-ink-2);
}

.placeholder-title {
  margin: 0;
  font-size: 1rem;
  font-weight: 800;
  color: var(--ef-ink);
}

.placeholder-desc {
  margin: 0;
  font-size: var(--ef-t-field);
  font-family: var(--ef-font-ui);
  font-stretch: var(--ef-wide);
  color: var(--ef-ink-2);
}
</style>
