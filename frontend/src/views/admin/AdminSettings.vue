<!--
  AdminSettings.vue - 管理后台·系统设置
  功能：维护商场名称、地址与入口经纬度（入口坐标用于前台路线导航的起点），
  经纬度复用高德选点组件，与商家端保持一致的操作体验。
  接口：#58 GET /api/admin/settings、#59 PUT /api/admin/settings
-->
<template>
  <div class="console-page" v-loading="loading">
    <!-- 页头 -->
    <header class="ef-head">
      <h1>系统设置<small>Settings</small></h1>
      <p>维护商场基础信息与导航起点坐标</p>
    </header>

    <div class="console-toolbar">
      <div class="toolbar-spacer"></div>
      <el-button :disabled="saving" @click="load">
        <el-icon><Refresh /></el-icon><span>重新加载</span>
      </el-button>
    </div>

    <div class="board">
      <section class="ef-panel">
        <h2>
          <span class="ef-pair"><span class="ef-eyebrow">Mall Info</span><span>商场信息</span></span>
        </h2>

        <!-- 入口坐标用途说明 -->
        <el-alert
          class="setting-tip"
          type="info"
          :closable="false"
          show-icon
          data-flag="说明"
          title="入口坐标用于路线导航起点"
          description="顾客在前台发起「路线导航」时，以商场入口坐标为起点、商家坐标为终点规划步行路线，请确保坐标准确。"
        />

        <el-form ref="formRef" :model="form" :rules="rules" label-width="110px" class="setting-form">
          <el-form-item label="商场名称" prop="mall_name">
            <el-input v-model="form.mall_name" maxlength="50" show-word-limit placeholder="如：星光购物中心" />
          </el-form-item>
          <el-form-item label="商场地址" prop="mall_address">
            <el-input v-model="form.mall_address" maxlength="100" show-word-limit placeholder="如：XX市XX区XX路88号" />
          </el-form-item>
          <el-form-item label="入口坐标" prop="entrance_lng">
            <div class="coord-wrap">
              <AmapCoordinatePicker v-model="entranceCoords" height="300px" />
            </div>
          </el-form-item>
        </el-form>

        <div class="form-footer">
          <p class="ef-actions">
            <el-button type="primary" :loading="saving" @click="handleSave">
              <el-icon><Check /></el-icon><span>保存设置</span>
            </el-button>
            <el-button :disabled="saving" @click="load">重置</el-button>
          </p>
          <span class="muted">保存后立即生效，前台导航将以新入口坐标为起点</span>
        </div>
      </section>

      <!-- 当前表单里的值：真实读数，保存前就能核对 -->
      <section class="ef-panel">
        <h2>
          <span class="ef-pair"><span class="ef-eyebrow">Current Settings</span><span>当前设置</span></span>
        </h2>
        <ul class="ef-ledger">
          <li>
            <span>商场名称</span>
            <span class="ef-field">{{ form.mall_name || '—' }}</span>
          </li>
          <li>
            <span>商场地址</span>
            <span class="ef-field">{{ form.mall_address || '—' }}</span>
          </li>
          <li>
            <span>入口经度</span>
            <span class="ef-field">{{ coordText(form.entrance_lng) }}</span>
          </li>
          <li>
            <span>入口纬度</span>
            <span class="ef-field">{{ coordText(form.entrance_lat) }}</span>
          </li>
        </ul>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { ElMessage } from 'element-plus'
import AmapCoordinatePicker from '../../components/console/AmapCoordinatePicker.vue'
import { getAdminSettings, saveAdminSettings } from '../../api/admin'
import '../../components/console/console.css'

const loading = ref(false)
const saving = ref(false)
const formRef = ref(null)

/** 表单模型：字段与 GET/PUT /api/admin/settings 一致 */
const form = reactive({
  mall_name: '',
  mall_address: '',
  entrance_lng: null,
  entrance_lat: null
})

function isFiniteNumber(value) {
  return value !== null && value !== undefined && value !== '' && Number.isFinite(Number(value))
}

/** 坐标读数：保留 6 位小数，与选点组件一致 */
function coordText(value) {
  return isFiniteNumber(value) ? Number(value).toFixed(6) : '未选择'
}

/** 入口坐标整体校验 */
function validateCoords(rule, value, callback) {
  if (!isFiniteNumber(form.entrance_lng) || !isFiniteNumber(form.entrance_lat)) {
    callback(new Error('请在地图上选点或输入有效的入口经纬度'))
    return
  }
  callback()
}

const rules = {
  mall_name: [
    { required: true, message: '请输入商场名称', trigger: 'blur' },
    { max: 50, message: '名称不超过 50 字', trigger: 'blur' }
  ],
  mall_address: [
    { required: true, message: '请输入商场地址', trigger: 'blur' },
    { max: 100, message: '地址不超过 100 字', trigger: 'blur' }
  ],
  entrance_lng: [{ validator: validateCoords, trigger: 'change' }]
}

/** 坐标组件双向绑定 */
const entranceCoords = computed({
  get: () => ({ lng: form.entrance_lng, lat: form.entrance_lat }),
  set: (value) => {
    form.entrance_lng = value?.lng ?? null
    form.entrance_lat = value?.lat ?? null
  }
})

/** 加载设置（失败时保留默认空值，错误提示由 http.js 处理） */
async function load() {
  loading.value = true
  try {
    const data = await getAdminSettings()
    form.mall_name = data?.mall_name || ''
    form.mall_address = data?.mall_address || ''
    form.entrance_lng = data?.entrance_lng != null ? Number(data.entrance_lng) : null
    form.entrance_lat = data?.entrance_lat != null ? Number(data.entrance_lat) : null
    formRef.value?.clearValidate()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  } finally {
    loading.value = false
  }
}

/** 保存设置（全量字段） */
async function handleSave() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return
  saving.value = true
  try {
    await saveAdminSettings({
      mall_name: form.mall_name.trim(),
      mall_address: form.mall_address.trim(),
      entrance_lng: Number(form.entrance_lng),
      entrance_lat: Number(form.entrance_lat)
    })
    ElMessage.success('系统设置已保存')
    // 保存后重新读取，确保与后端一致
    await load()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<style scoped>
.board {
  display: grid;
  grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
  align-items: start;
  gap: 1rem;
}

.setting-tip {
  margin-bottom: 1.25rem;
}

.coord-wrap {
  width: 100%;
}

.form-footer {
  display: grid;
  gap: 0.5rem;
  padding-left: 110px;
}

@media (max-width: 1023px) {
  .board {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (max-width: 768px) {
  .form-footer {
    padding-left: 0;
  }
}
</style>
