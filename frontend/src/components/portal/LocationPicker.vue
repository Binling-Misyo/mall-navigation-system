<template>
  <el-dialog
    :model-value="modelValue"
    title="选择当前位置"
    width="560px"
    class="location-dialog"
    @update:model-value="emit('update:modelValue', $event)"
    @open="syncFromStore"
  >
    <!-- 当前位置 -->
    <div class="current-card">
      <span class="current-icon" aria-hidden="true">
        <el-icon><Location /></el-icon>
      </span>
      <div class="current-text">
        <p class="current-name">
          <span class="current-name-text">{{ locationStore.location.name }}</span>
          <span class="ef-state" :class="sourceTag.cls">{{ sourceTag.text }}</span>
        </p>
        <p class="current-sub ef-field">
          {{ locationStore.location.city }} · {{ coordsText }}
        </p>
      </div>
    </div>

    <!-- 自动定位 -->
    <div class="locate-row">
      <el-button type="primary" plain :loading="locationStore.locating" @click="onAutoLocate">
        <el-icon v-if="!locationStore.locating"><Aim /></el-icon>
        自动定位
      </el-button>
      <span class="locate-hint text-muted">调用浏览器定位，需 HTTPS/localhost 且允许位置权限</span>
    </div>
    <el-alert
      v-if="locationStore.locateError"
      :title="locationStore.locateError"
      type="warning"
      show-icon
      :closable="false"
      class="locate-alert"
    />

    <el-divider content-position="left">或 自选城市与地点</el-divider>

    <!-- 手动选择 -->
    <el-form label-width="64px" class="manual-form">
      <el-form-item label="城市">
        <div class="field">
          <el-select v-model="selectedCity" @change="onCityChange">
            <el-option v-for="city in DEMO_CITIES" :key="city.name" :label="city.name" :value="city.name" />
          </el-select>
          <p class="form-hint text-muted">其他城市为市中心演示坐标，跨城仅展示直线距离</p>
        </div>
      </el-form-item>
      <el-form-item label="地点">
        <el-select v-model="selectedSpot">
          <el-option v-for="spot in spotOptions" :key="spot.name" :label="spot.name" :value="spot.name" />
        </el-select>
      </el-form-item>
      <el-form-item v-if="currentSpot" label="坐标">
        <span class="coord-text ef-field">
          {{ currentSpot.lng.toFixed(6) }}, {{ currentSpot.lat.toFixed(6) }}
          <span class="coords-note text-muted">（{{ currentSpot.note }}）</span>
        </span>
      </el-form-item>
    </el-form>

    <template #footer>
      <div class="dialog-footer">
        <button type="button" class="ef-btn small" @click="onUseDefault">恢复默认演示位置</button>
        <div class="footer-right">
          <el-button @click="close">取消</el-button>
          <el-button type="primary" @click="confirm">设为当前位置</el-button>
        </div>
      </div>
    </template>
  </el-dialog>
</template>

<!--
  当前位置选择器（全站共用）
  - 自动定位：navigator.geolocation（WGS-84）转 GCJ-02 后写入位置仓库
  - 自选位置：城市下拉 + 预置地点，覆盖周口师范学院周边与河南省内主要城市演示点
  - 非 HTTPS/localhost 环境下浏览器会禁止定位，此处以可读提示引导改用自选位置
-->
<script setup>
import { computed, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { DEFAULT_LOCATION, DEMO_CITIES } from '../../data/demoLocations'
import { useLocationStore } from '../../stores/location'

defineProps({
  modelValue: { type: Boolean, default: false }
})

const emit = defineEmits(['update:modelValue'])

const locationStore = useLocationStore()

const selectedCity = ref(DEFAULT_LOCATION.city)
const selectedSpot = ref(DEFAULT_LOCATION.name)

const spotOptions = computed(
  () => DEMO_CITIES.find((city) => city.name === selectedCity.value)?.spots || []
)

const currentSpot = computed(
  () => spotOptions.value.find((spot) => spot.name === selectedSpot.value) || spotOptions.value[0] || null
)

const coordsText = computed(
  () =>
    `${Number(locationStore.location.lng).toFixed(6)}, ${Number(locationStore.location.lat).toFixed(6)}`
)

const sourceTag = computed(() => {
  const map = {
    default: { text: '默认演示', cls: 'is-draft' },
    auto: { text: '自动定位', cls: 'is-alert' },
    manual: { text: '手动选择', cls: '' }
  }
  return map[locationStore.location.source] || map.manual
})

/** 打开弹窗时，把当前仓库位置同步到手动选择项 */
function syncFromStore() {
  const stored = locationStore.location
  const city = DEMO_CITIES.find((item) => item.name === stored.city)
  if (city) {
    selectedCity.value = city.name
    selectedSpot.value = city.spots.some((spot) => spot.name === stored.name)
      ? stored.name
      : city.spots[0].name
  } else {
    selectedCity.value = DEFAULT_LOCATION.city
    selectedSpot.value = DEFAULT_LOCATION.name
  }
}

function onCityChange() {
  const first = spotOptions.value[0]
  selectedSpot.value = first ? first.name : ''
}

async function onAutoLocate() {
  const ok = await locationStore.locate()
  if (ok) {
    ElMessage.success('自动定位成功，已更新当前位置')
    close()
  }
}

function onUseDefault() {
  locationStore.useDefault()
  syncFromStore()
  ElMessage.success('已恢复默认演示位置')
}

function confirm() {
  const city = DEMO_CITIES.find((item) => item.name === selectedCity.value)
  if (!city || !currentSpot.value) return
  locationStore.setManual(city, currentSpot.value)
  ElMessage.success(`当前位置已设为：${currentSpot.value.name}`)
  close()
}

function close() {
  emit('update:modelValue', false)
}
</script>

<style scoped>
.current-card {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.8rem 0.9rem;
  border: 1px solid var(--ef-rule);
  background: var(--ef-paper);
}

.current-icon {
  display: grid;
  place-items: center;
  width: 2.5rem;
  height: 2.5rem;
  flex: none;
  background: var(--ef-ink);
  color: var(--ef-panel);
}

.current-text {
  min-width: 0;
}

.current-name {
  margin: 0;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.3rem 0.5rem;
  font-size: 1rem;
  font-weight: 800;
  line-height: 1.4;
  color: var(--ef-ink);
}

.current-name-text {
  min-width: 0;
  overflow-wrap: anywhere;
}

.current-sub {
  margin: 0.2rem 0 0;
}

.locate-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-top: 0.9rem;
  flex-wrap: wrap;
}

.locate-hint {
  font-size: 0.78rem;
}

.locate-alert {
  margin-top: 0.75rem;
}

.manual-form {
  margin-top: 0.25rem;
}

/* 弹窗底色是 panel，分隔线文字底衬同步成 panel，避免露出一条纸色 */
:deep(.el-divider__text) {
  background: var(--ef-panel);
}

.field {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.manual-form :deep(.el-select) {
  width: 100%;
}

.form-hint {
  margin: 0;
  font-size: 0.78rem;
  line-height: 1.5;
}

.coord-text {
  font-size: 0.88rem;
  font-weight: 600;
  color: var(--ef-ink);
  overflow-wrap: anywhere;
}

.coords-note {
  font-weight: 400;
  font-size: 0.78rem;
}

.dialog-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.6rem;
}

.footer-right {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-left: auto;
}

@media (max-width: 640px) {
  :global(.location-dialog) {
    width: 92% !important;
  }
}
</style>