<template>
  <div class="amap-route" :class="{ 'is-fullscreen': fullscreen }" :style="{ height }">
    <div ref="mapEl" class="amap-canvas"></div>

    <!-- 全屏切换按钮（小窗右上角 / 全屏内右上角） -->
    <button
      type="button"
      class="ef-chip map-fullscreen-btn"
      :title="fullscreen ? '退出全屏（Esc）' : '全屏查看地图'"
      @click.stop="toggleFullscreen"
    >
      <el-icon><Close v-if="fullscreen" /><FullScreen v-else /></el-icon>
      <span>{{ fullscreen ? '退出全屏' : '全屏查看' }}</span>
    </button>

    <!-- 操作提示（仅小窗显示） -->
    <span v-if="!fullscreen" class="map-hint ef-field">点击地图全屏 · 按住拖动查看</span>

    <!-- 路线规划进行中的轻量遮罩 -->
    <div v-if="loading" class="route-loading">
      <span class="ef-eyebrow slash">Routing</span>
      <span>正在规划步行路线…</span>
      <span class="route-bar" aria-hidden="true"><i></i></span>
    </div>
  </div>
</template>

<!--
  AmapRouteView 步行路线规划地图组件（导航页使用）
  - 使用高德 JS API 2.0 的 AMap.Walking 插件，规划「出发位置 → 商家」步行路线
  - 出发位置由父页面决定：我的位置（自动定位/自选城市地点）或商场入口
  - 传入 map 实例后路线自动绘制并自适应视野；起点/终点使用自定义 Marker
  - 规划成功后向父组件 emit('steps')，携带总距离、总时长与分步文字指引
  - 点击地图或右上角按钮进入全屏查看（全屏内支持拖动平移与滚轮缩放，Esc 退出）
  - Key 缺失场景由父页面提前判断（本组件仅在已配置 Key 时渲染）
-->
<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import AMapLoader from '@amap/amap-jsapi-loader'
import { escapeHtml } from './format'

const props = defineProps({
  /** 起点：我的位置或商场入口 { lng, lat, name } */
  start: { type: Object, required: true },
  /** 终点：商家 { lng, lat, name, floor_no, shop_no } */
  merchant: { type: Object, required: true },
  /** 容器高度 */
  height: { type: String, default: '420px' }
})

const emit = defineEmits(['steps', 'failed'])

const mapEl = ref(null)
const loading = ref(true)
const fullscreen = ref(false)

const securityCode = import.meta.env.VITE_AMAP_SECURITY_CODE || ''
let mapInstance = null
let bodyOverflow = ''

// Key 无效时官方脚本不回调，加载 Promise 永不落定；超时后按失败处理走降级分支
const LOAD_TIMEOUT = 8000

/** Marker 气泡样式（高德以 HTML 字符串渲染，故此处内联样式）；起点墨底、终点琥珀底，右下切角 */
function markerContent(text, role) {
  const isEnd = role === 'end'
  const bg = isEnd ? '#ffb31f' : '#161616'
  const fg = isEnd ? '#161616' : '#fffefa'
  return `<div style="padding:4px 10px;background:${bg};color:${fg};font-size:12px;font-weight:700;line-height:1.4;white-space:nowrap;box-shadow:0 2px 8px rgba(0,0,0,.28);clip-path:polygon(0 0,100% 0,100% calc(100% - 6px),calc(100% - 6px) 100%,0 100%);">${escapeHtml(text)}</div>`
}

/** 生成分步指引数据（去除高德多余字段，只保留页面需要的） */
function normalizeSteps(route) {
  return (route.steps || []).map((step) => ({
    instruction: step.instruction || '前行',
    distance: step.distance || 0
  }))
}

/** 加载地图并规划步行路线 */
async function initRoute() {
  if (!mapEl.value) return
  try {
    if (securityCode) {
      window._AMapSecurityConfig = { securityJsCode: securityCode }
    }
    const AMap = await Promise.race([
      AMapLoader.load({
        key: import.meta.env.VITE_AMAP_KEY,
        version: '2.0',
        plugins: ['AMap.Walking']
      }),
      new Promise((_, reject) => setTimeout(() => reject(new Error('高德地图脚本加载超时')), LOAD_TIMEOUT))
    ])

    const start = [Number(props.start.lng), Number(props.start.lat)]
    const end = [Number(props.merchant.lng), Number(props.merchant.lat)]

    mapInstance = new AMap.Map(mapEl.value, {
      zoom: 17,
      center: start,
      scrollWheel: false,
      dragEnable: true,
      viewMode: '2D'
    })

    // 点击地图（非拖动）进入全屏查看
    mapInstance.on('click', () => {
      if (!fullscreen.value) enterFullscreen()
    })

    // 起点（我的位置 / 商场入口）与终点（店铺）Marker
    mapInstance.add(
      new AMap.Marker({
        position: start,
        title: props.start.name || '出发地',
        zIndex: 110,
        label: {
          content: markerContent(props.start.name || '出发地', 'start'),
          direction: 'top',
          offset: new AMap.Pixel(0, -6)
        }
      })
    )
    mapInstance.add(
      new AMap.Marker({
        position: end,
        title: props.merchant.name,
        zIndex: 110,
        label: {
          content: markerContent(props.merchant.name || '店铺', 'end'),
          direction: 'top',
          offset: new AMap.Pixel(0, -6)
        }
      })
    )

    // Walking 插件：传 map 自动绘制路线并自适应视野；自定义 Marker 已添加，隐藏默认起终点图标
    const walking = new AMap.Walking({ map: mapInstance, hideMarkers: true, autoFitView: true })
    walking.search(start, end, (status, result) => {
      loading.value = false
      if (status === 'complete' && result.routes && result.routes.length) {
        const route = result.routes[0]
        emit('steps', {
          distance: route.distance,
          time: route.time,
          steps: normalizeSteps(route)
        })
      } else {
        // 起终点过近、坐标异常或服务额度受限时进入降级分支
        console.warn('[AmapRouteView] 步行路线规划未成功：', status)
        emit('failed')
      }
    })
  } catch (e) {
    console.error('[AmapRouteView] 地图加载失败：', e)
    loading.value = false
    emit('failed')
  }
}

/** 进入/退出全屏：锁定页面滚动，等待布局稳定后重算地图尺寸与视野 */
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
      // 全屏后可视范围变大，重新自适应起终点与路线
      if (enabled && typeof mapInstance.setFitView === 'function') {
        mapInstance.setFitView(null, false, [80, 80, 80, 80])
      }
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
  initRoute()
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
  if (fullscreen.value) {
    document.body.style.overflow = bodyOverflow
    fullscreen.value = false
  }
  if (mapInstance) {
    mapInstance.destroy()
    mapInstance = null
  }
})
</script>

<style scoped>
.amap-route {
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

.amap-route.is-fullscreen {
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

.route-loading {
  position: absolute;
  inset: 0;
  z-index: 5;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  background: color-mix(in srgb, var(--ef-paper) 88%, transparent);
  color: var(--ef-ink);
  font-size: 0.9rem;
  font-weight: 700;
  text-align: center;
}

.route-bar {
  width: 11rem;
  height: 4px;
  margin-top: 0.2rem;
  overflow: hidden;
  background: var(--ef-chip);
}

.route-bar i {
  display: block;
  width: 40%;
  height: 100%;
  background: var(--ef-ink);
  animation: route-scan 1.1s var(--ef-mech) infinite;
}

@keyframes route-scan {
  from {
    transform: translateX(-100%);
  }
  to {
    transform: translateX(250%);
  }
}

@media (prefers-reduced-motion: reduce) {
  .route-bar i {
    width: 100%;
    animation: none;
  }
}
</style>
