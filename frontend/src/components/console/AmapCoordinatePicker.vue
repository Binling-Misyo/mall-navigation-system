<!--
  AmapCoordinatePicker.vue - 高德地图坐标选点组件
  两种模式：
  1. 已配置 VITE_AMAP_KEY：加载高德 JS API，支持「搜索地点」+「单击地图选点」+「拖动标记」；
  2. 未配置 Key 或加载失败：降级为经纬度数字输入框 + 提示，不影响其余表单功能。
  使用：<AmapCoordinatePicker v-model="{ lng, lat }" />
-->
<template>
  <!-- 注意：不要使用 amap-* 作为类名前缀，高德 JS API 会注入全局 .amap-toolbar 等样式，导致样式串台 -->
  <div class="acp">
    <template v-if="showMap">
      <div class="acp-toolbar">
        <div class="ef-search acp-search">
          <el-input
            v-model="keyword"
            aria-label="搜索地点"
            placeholder="搜索地点，如：星光购物中心"
            clearable
            @keyup.enter="handleSearch"
          />
        </div>
        <el-button type="primary" :loading="searching" @click="handleSearch">搜索</el-button>
        <span class="acp-coord ef-field">
          <span class="acp-coord-item">经度 <b>{{ coordLngText }}</b></span>
          <span class="acp-coord-sep" aria-hidden="true"></span>
          <span class="acp-coord-item">纬度 <b>{{ coordLatText }}</b></span>
        </span>
      </div>
      <div ref="mapEl" class="acp-canvas" :style="{ height }"></div>
      <div class="acp-tip">单击地图落点，或拖动标记微调店铺位置</div>
    </template>

    <template v-else>
      <el-alert
        type="info"
        :closable="false"
        show-icon
        :title="fallbackTitle"
        :description="fallbackDesc"
      />
      <div class="acp-inputs">
        <div class="acp-field">
          <span class="acp-label">经度（lng）</span>
          <el-input-number
            v-model="lngInput"
            :min="-180"
            :max="180"
            :precision="6"
            :step="0.000001"
            controls-position="right"
            placeholder="如 116.404269"
          />
        </div>
        <div class="acp-field">
          <span class="acp-label">纬度（lat）</span>
          <el-input-number
            v-model="latInput"
            :min="-90"
            :max="90"
            :precision="6"
            :step="0.000001"
            controls-position="right"
            placeholder="如 39.913164"
          />
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'

const props = defineProps({
  /** 坐标对象 { lng, lat }，双向绑定 */
  modelValue: { type: Object, default: () => ({ lng: null, lat: null }) },
  /** 地图高度 */
  height: { type: String, default: '320px' }
})

const emit = defineEmits(['update:modelValue'])

// 高德 Key 走环境变量配置，未配置时自动降级
const AMAP_KEY = import.meta.env.VITE_AMAP_KEY || ''
const AMAP_SECURITY_CODE = import.meta.env.VITE_AMAP_SECURITY_CODE || ''
const hasKey = Boolean(AMAP_KEY)

const mapEl = ref(null)
const keyword = ref('')
const searching = ref(false)
const loadFailed = ref(false)
/** 是否展示地图（有 Key 且加载未失败） */
const showMap = computed(() => hasKey && !loadFailed.value)

let AMap = null
let map = null
let marker = null
let placeSearch = null

/* ---------- 坐标读写 ---------- */

const coordLngText = computed(() => formatCoord(props.modelValue?.lng))
const coordLatText = computed(() => formatCoord(props.modelValue?.lat))

function formatCoord(value) {
  const num = Number(value)
  return value !== null && value !== undefined && value !== '' && Number.isFinite(num)
    ? num.toFixed(6)
    : '未选择'
}

function isValidCoord(lng, lat) {
  const nLng = Number(lng)
  const nLat = Number(lat)
  return (
    lng !== null && lng !== undefined && lng !== '' &&
    lat !== null && lat !== undefined && lat !== '' &&
    Number.isFinite(nLng) && Number.isFinite(nLat)
  )
}

/** 向父组件回传坐标（保留 6 位小数，符合 DECIMAL(10,6)；空值保持 null，避免 Number(null)=0 的隐式错误） */
function emitCoords(lng, lat) {
  const round = (value) => {
    if (value === null || value === undefined || value === '') return null
    const num = Number(value)
    return Number.isFinite(num) ? Number(num.toFixed(6)) : null
  }
  emit('update:modelValue', { lng: round(lng), lat: round(lat) })
}

/* ---------- 降级模式：数字输入 ---------- */

const lngInput = computed({
  get: () => toNumberOrNull(props.modelValue?.lng),
  set: (val) => emitCoords(val, toNumberOrNull(props.modelValue?.lat))
})

const latInput = computed({
  get: () => toNumberOrNull(props.modelValue?.lat),
  set: (val) => emitCoords(toNumberOrNull(props.modelValue?.lng), val)
})

function toNumberOrNull(value) {
  if (value === null || value === undefined || value === '') return null
  const num = Number(value)
  return Number.isFinite(num) ? num : null
}

const fallbackTitle = computed(() =>
  loadFailed.value ? '高德地图加载失败，已切换为手工输入坐标' : '未配置高德地图 Key，已切换为手工输入坐标'
)

const fallbackDesc = computed(() =>
  loadFailed.value
    ? '请检查网络或 Key 配置；当前可直接输入 GCJ-02 经纬度，其余功能不受影响。'
    : '在 .env 中配置 VITE_AMAP_KEY 后即可在地图上选点；当前可直接输入 GCJ-02 经纬度。'
)

/* ---------- 地图模式 ---------- */

/** 地图默认中心：优先使用当前坐标，否则使用默认城市中心 */
function initialCenter() {
  if (isValidCoord(props.modelValue?.lng, props.modelValue?.lat)) {
    return [Number(props.modelValue.lng), Number(props.modelValue.lat)]
  }
  return [116.397428, 39.90923]
}

async function initMap() {
  if (!showMap.value) return
  try {
    // 安全密钥必须在加载 JS API 之前设置
    if (AMAP_SECURITY_CODE) {
      window._AMapSecurityConfig = { securityJsCode: AMAP_SECURITY_CODE }
    }
    const AMapLoader = (await import('@amap/amap-jsapi-loader')).default
    AMap = await AMapLoader.load({
      key: AMAP_KEY,
      version: '2.0',
      plugins: ['AMap.PlaceSearch']
    })
    map = new AMap.Map(mapEl.value, {
      zoom: 17,
      viewMode: '2D',
      center: initialCenter()
    })

    // 已有坐标时先落一个标记
    if (isValidCoord(props.modelValue?.lng, props.modelValue?.lat)) {
      ensureMarker(Number(props.modelValue.lng), Number(props.modelValue.lat))
    }

    // 单击地图选点
    map.on('click', (event) => {
      applyCoords(event.lnglat.getLng(), event.lnglat.getLat(), true)
    })

    placeSearch = new AMap.PlaceSearch({ pageSize: 5 })
  } catch (error) {
    loadFailed.value = true
  }
}

/** 确保地图上存在可拖动的标记，并更新其位置 */
function ensureMarker(lng, lat) {
  if (!map || !AMap) return
  if (!marker) {
    marker = new AMap.Marker({
      position: [lng, lat],
      draggable: true,
      cursor: 'move',
      anchor: 'bottom-center'
    })
    // 拖动结束同步坐标
    marker.on('dragend', () => {
      const position = marker.getPosition()
      applyCoords(position.getLng(), position.getLat(), false)
    })
    map.add(marker)
  } else {
    marker.setPosition([lng, lat])
  }
}

/** 设置坐标：更新标记并回传父组件；recenter 控制是否居中缩放 */
function applyCoords(lng, lat, recenter = true) {
  if (!isValidCoord(lng, lat)) return
  ensureMarker(lng, lat)
  if (recenter && map) {
    map.setZoomAndCenter(17, [Number(lng), Number(lat)])
  }
  emitCoords(lng, lat)
}

/** 搜索地点并定位到第一个结果 */
function handleSearch() {
  if (!placeSearch) return
  const query = keyword.value.trim()
  if (!query) {
    ElMessage.warning('请输入要搜索的地点关键词')
    return
  }
  searching.value = true
  placeSearch.search(query, (status, result) => {
    searching.value = false
    const poi = result?.poiList?.pois?.[0]
    if (status === 'complete' && poi?.location) {
      applyCoords(poi.location.lng, poi.location.lat, true)
      ElMessage.success(`已定位到「${poi.name}」`)
    } else {
      ElMessage.warning('未找到相关地点，请换个关键词试试')
    }
  })
}

// 外部（如接口回填）坐标变化时，同步标记位置
watch(
  () => [props.modelValue?.lng, props.modelValue?.lat],
  ([lng, lat]) => {
    if (!map || !isValidCoord(lng, lat)) return
    const nLng = Number(lng)
    const nLat = Number(lat)
    const position = marker?.getPosition()
    // 位置未变化则跳过，避免选中后反复居中
    if (position && Math.abs(position.getLng() - nLng) < 1e-9 && Math.abs(position.getLat() - nLat) < 1e-9) {
      return
    }
    ensureMarker(nLng, nLat)
    map.setZoomAndCenter(17, [nLng, nLat])
  }
)

onMounted(() => {
  initMap()
})

onBeforeUnmount(() => {
  // 销毁地图实例，释放 DOM 与事件
  map?.destroy()
  map = null
  marker = null
  placeSearch = null
})
</script>

<style scoped>
.acp {
  width: 100%;
}

.acp-toolbar {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
  margin-bottom: 0.6rem;
}

.acp-search {
  flex: 1 1 16rem;
  max-width: 24rem;
  min-width: 0;
}

/* 外框由 .ef-search 负责，去掉 el-input 内层那一圈（同首页 / 商家列表搜索框） */
.acp-search :deep(.el-input__wrapper),
.acp-search :deep(.el-input__wrapper.is-focus),
.acp-search :deep(.el-input.is-focus .el-input__wrapper) {
  box-shadow: none;
  background: none;
  padding: 0;
}

.acp-coord {
  display: inline-flex;
  align-items: center;
  gap: 0.6rem;
  flex: none;
  min-height: 2.5rem;
  margin-left: auto;
  padding: 0.3rem 0.75rem;
  border: 1px solid var(--ef-rule);
  background: var(--ef-paper);
  white-space: nowrap;
}

.acp-coord-item {
  display: inline-flex;
  align-items: baseline;
  gap: 0.35rem;
}

.acp-coord b {
  color: var(--ef-ink);
  font-weight: 800;
  letter-spacing: 0.04em;
}

.acp-coord-sep {
  width: 1px;
  height: 0.9rem;
  background: var(--ef-rule);
}

.acp-canvas {
  width: 100%;
  overflow: hidden;
  background: var(--ef-hatch), var(--ef-paper);
  border: 1px solid var(--ef-ink);
}

.acp-tip {
  margin-top: 0.5rem;
  color: var(--ef-ink-2);
  font-size: var(--ef-t-field);
}

.acp-inputs {
  display: flex;
  gap: 1rem;
  flex-wrap: wrap;
  margin-top: 0.75rem;
}

.acp-field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  flex: 1 1 14rem;
  min-width: 0;
  max-width: 20rem;
}

.acp-field :deep(.el-input-number) {
  width: 100%;
}

.acp-label {
  color: var(--ef-ink-2);
  font-size: var(--ef-t-field);
  font-weight: 600;
}

@media (max-width: 640px) {
  .acp-coord {
    width: 100%;
    margin-left: 0;
    justify-content: space-between;
  }
}
</style>
