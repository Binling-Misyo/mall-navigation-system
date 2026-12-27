<!--
  MerchantShop.vue - 商家后台·店铺管理
  功能：
  1. 店铺资料表单（名称/分类/地址/楼层铺位/营业时间/电话/简介/经纬度选点），首次保存即创建店铺；
  2. Logo 上传（POST /api/merchant/shop/logo）与店铺图片管理（列表/批量上传/删除，最多 20 张）；
  3. 营业状态开关（仅审核通过后可用）。
-->
<template>
  <div class="console-page" v-loading="loading">
    <!-- 页头 -->
    <header class="ef-head">
      <h1>店铺管理<small>Shop</small></h1>
      <p>完善店铺资料后顾客才能在前台浏览、导航与评价</p>
    </header>

    <!-- 状态条：审核状态在左，营业状态开关在最右 -->
    <div class="console-toolbar">
      <span v-if="shop" class="ef-state" :class="auditTag.cls">{{ auditTag.text }}</span>
      <span v-else class="ef-state is-hidden">未创建</span>
      <div class="toolbar-spacer"></div>
      <!-- 营业状态开关：仅审核通过后可用 -->
      <el-tooltip :disabled="!switchDisabledReason" :content="switchDisabledReason" placement="bottom">
        <span class="status-switch">
          <el-switch
            v-model="statusSwitch"
            :active-value="1"
            :inactive-value="0"
            :loading="statusUpdating"
            :disabled="Boolean(switchDisabledReason) || statusUpdating"
            active-text="营业中"
            inactive-text="休息中"
            @change="handleStatusChange"
          />
        </span>
      </el-tooltip>
    </div>

    <!-- 审核状态提醒 -->
    <AuditStatusAlert :shop="shop" />

    <!-- 店铺资料表单 -->
    <section class="ef-panel panel-block">
      <h2>
        <span class="ef-pair"><span class="ef-eyebrow">Shop Details</span><span>店铺资料</span></span>
        <small>首次保存将创建店铺并进入审核流程</small>
      </h2>
      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        label-width="96px"
        class="shop-form"
        status-icon
      >
        <el-row :gutter="24">
          <el-col :xs="24" :md="12">
            <el-form-item label="店铺名称" prop="name">
              <el-input v-model="form.name" maxlength="50" show-word-limit placeholder="如：茶百道" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :md="12">
            <el-form-item label="店铺分类" prop="category_id">
              <el-select v-model="form.category_id" placeholder="请选择分类" style="width: 100%">
                <el-option v-for="item in categories" :key="item.id" :label="item.name" :value="item.id" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :xs="12" :md="6">
            <el-form-item label="楼层" prop="floor_no">
              <el-input v-model="form.floor_no" maxlength="10" placeholder="如：3F" />
            </el-form-item>
          </el-col>
          <el-col :xs="12" :md="6">
            <el-form-item label="铺位号" prop="shop_no">
              <el-input v-model="form.shop_no" maxlength="20" placeholder="如：A-312" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :md="12">
            <el-form-item label="营业时间" prop="opening_hours">
              <el-input v-model="form.opening_hours" maxlength="50" placeholder="如：10:00-22:00" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :md="12">
            <el-form-item label="联系电话" prop="phone">
              <el-input v-model="form.phone" maxlength="20" placeholder="选填，如：0551-12345678" />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="店铺地址" prop="address">
              <el-input v-model="form.address" maxlength="100" show-word-limit placeholder="如：星光购物中心 3F A-312" />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="店铺坐标" prop="lng">
              <div class="coord-wrap">
                <AmapCoordinatePicker v-model="coords" height="300px" />
              </div>
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="店铺简介" prop="description">
              <el-input
                v-model="form.description"
                type="textarea"
                :rows="4"
                maxlength="500"
                show-word-limit
                placeholder="介绍一下店铺特色、主营商品等（选填，500 字以内）"
              />
            </el-form-item>
          </el-col>
        </el-row>
        <div class="form-footer">
          <el-button type="primary" :loading="saving" @click="handleSave">
            <el-icon><Check /></el-icon>
            <span>{{ shop ? '保存修改' : '提交并创建店铺' }}</span>
          </el-button>
          <el-button :disabled="saving" @click="fillForm(shop)">重置</el-button>
          <span class="muted form-tip">修改已通过审核的店铺不会重置审核状态，但会清空驳回备注</span>
        </div>
      </el-form>
    </section>

    <!-- 店铺 Logo -->
    <section class="ef-panel panel-block">
      <h2>
        <span class="ef-pair"><span class="ef-eyebrow">Shop Logo</span><span>店铺 Logo</span></span>
        <small>展示在前台商家列表与详情页</small>
      </h2>
      <div class="logo-wrap">
        <ImageUploader
          v-model="logoPath"
          :upload="uploadLogo"
          :disabled="!shop"
          :max-size="2"
          :tip="shop ? '建议 1:1 正方形，jpg / png / webp，不超过 2MB' : '请先保存店铺资料后再上传 Logo'"
        />
        <ul class="logo-note">
          <li>上传成功后立即生效，无需再次保存资料。</li>
          <li>清晰的 Logo 能让顾客在列表里更快认出你的店。</li>
          <li>旧 Logo 文件将由服务端自动清理。</li>
        </ul>
      </div>
    </section>

    <!-- 店铺图片 -->
    <section class="ef-panel">
      <h2>
        <span class="ef-pair"><span class="ef-eyebrow">Shop Images</span><span>店铺图片</span></span>
        <small>已上传 {{ images.length }} / {{ MAX_IMAGES }} 张（单张不超过 5MB）</small>
      </h2>
      <div v-loading="imageUploading" class="image-grid">
        <div v-for="(item, index) in images" :key="item.id" class="image-item">
          <el-image
            :src="item.path"
            fit="cover"
            class="image-thumb"
            :preview-src-list="previewList"
            :initial-index="index"
            preview-teleported
          />
          <el-button
            class="image-del"
            type="danger"
            size="small"
            @click="handleDeleteImage(item)"
          >
            <el-icon><Delete /></el-icon><span>删除</span>
          </el-button>
        </div>
        <!-- 上传入口（作为网格中的一个格子） -->
        <div v-if="shop && images.length < MAX_IMAGES" class="image-add">
          <el-upload
            multiple
            :show-file-list="false"
            :before-upload="beforeImageUpload"
            :http-request="uploadImage"
            :disabled="imageUploading"
            accept="image/jpeg,image/png,image/webp"
          >
            <div class="image-add-btn">
              <el-icon :size="22"><Plus /></el-icon>
              <span>上传图片</span>
            </div>
          </el-upload>
        </div>
      </div>
      <el-empty
        v-if="!images.length && (!shop || images.length >= MAX_IMAGES)"
        :description="shop ? '还没有店铺图片，上传几张店面照吧' : '保存店铺资料后即可上传店铺图片'"
        :image-size="80"
      />
    </section>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import AmapCoordinatePicker from '../../components/console/AmapCoordinatePicker.vue'
import AuditStatusAlert from '../../components/console/AuditStatusAlert.vue'
import ImageUploader from '../../components/console/ImageUploader.vue'
import {
  deleteShopImage,
  getCategoryOptions,
  getShop,
  getShopImages,
  updateShop,
  updateShopStatus,
  uploadShopImages,
  uploadShopLogo
} from '../../api/merchantConsole'
import '../../components/console/console.css'

/** 店铺图片数量上限（与接口约定一致） */
const MAX_IMAGES = 20

const loading = ref(false)
const saving = ref(false)
/** 店铺信息，null 表示尚未创建 */
const shop = ref(null)
const categories = ref([])
const formRef = ref(null)
const statusSwitch = ref(0)
const statusUpdating = ref(false)

/** 表单模型：字段与 PUT /api/merchant/shop 参数一一对应 */
const form = reactive({
  name: '',
  category_id: null,
  address: '',
  floor_no: '',
  shop_no: '',
  opening_hours: '',
  phone: '',
  description: '',
  lng: null,
  lat: null
})

/** 是否有效数字（排除 null / '' / 非数字） */
function isFiniteNumber(value) {
  return value !== null && value !== undefined && value !== '' && Number.isFinite(Number(value))
}

/** 店铺坐标整体校验（任一项缺失均提示） */
function validateCoords(rule, value, callback) {
  if (!isFiniteNumber(form.lng) || !isFiniteNumber(form.lat)) {
    callback(new Error('请在地图上选点或输入有效经纬度'))
    return
  }
  callback()
}

const rules = {
  name: [
    { required: true, message: '请输入店铺名称', trigger: 'blur' },
    { max: 50, message: '店铺名称不超过 50 字', trigger: 'blur' }
  ],
  category_id: [{ required: true, message: '请选择店铺分类', trigger: 'change' }],
  address: [
    { required: true, message: '请输入店铺地址', trigger: 'blur' },
    { max: 100, message: '地址不超过 100 字', trigger: 'blur' }
  ],
  floor_no: [
    { required: true, message: '请输入楼层', trigger: 'blur' },
    { max: 10, message: '楼层不超过 10 字', trigger: 'blur' }
  ],
  shop_no: [
    { required: true, message: '请输入铺位号', trigger: 'blur' },
    { max: 20, message: '铺位号不超过 20 字', trigger: 'blur' }
  ],
  opening_hours: [
    { required: true, message: '请输入营业时间', trigger: 'blur' },
    { max: 50, message: '营业时间不超过 50 字', trigger: 'blur' }
  ],
  phone: [{ max: 20, message: '电话不超过 20 字', trigger: 'blur' }],
  description: [{ max: 500, message: '简介不超过 500 字', trigger: 'blur' }],
  lng: [{ validator: validateCoords, trigger: 'change' }]
}

/** 审核状态：实线框 = 已生效，虚线框 = 还在排队，黄块 = 需要看一眼 */
const AUDIT_META = {
  0: { text: '待审核', cls: 'is-draft' },
  1: { text: '已通过', cls: '' },
  2: { text: '已驳回', cls: 'is-alert' }
}

const auditTag = computed(() => AUDIT_META[shop.value?.audit_status] || { text: '未知', cls: 'is-hidden' })

/** 营业开关不可用时的原因提示 */
const switchDisabledReason = computed(() => {
  if (!shop.value) return '保存店铺资料并通过审核后可切换营业状态'
  if (shop.value.audit_status !== 1) return '店铺审核通过后才可切换营业状态'
  return ''
})

/** 坐标组件双向绑定 */
const coords = computed({
  get: () => ({ lng: form.lng, lat: form.lat }),
  set: (value) => {
    form.lng = value?.lng ?? null
    form.lat = value?.lat ?? null
  }
})

/* ---------- 数据加载 ---------- */

/** 将接口返回的店铺信息回填表单 */
function fillForm(data) {
  form.name = data?.name || ''
  form.category_id = data?.category_id ?? null
  form.address = data?.address || ''
  form.floor_no = data?.floor_no || ''
  form.shop_no = data?.shop_no || ''
  form.opening_hours = data?.opening_hours || ''
  form.phone = data?.phone || ''
  form.description = data?.description || ''
  form.lng = data?.lng != null ? Number(data.lng) : null
  form.lat = data?.lat != null ? Number(data.lat) : null
  statusSwitch.value = data?.status ?? 0
  nextTick(() => formRef.value?.clearValidate())
}

/** 加载店铺与分类 */
async function loadShop() {
  loading.value = true
  try {
    shop.value = await getShop()
    fillForm(shop.value)
    logoPath.value = shop.value?.logo || ''
    if (shop.value) await loadImages()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  } finally {
    loading.value = false
  }
}

async function loadCategories() {
  try {
    categories.value = await getCategoryOptions()
  } catch (error) {
    categories.value = []
  }
}

/* ---------- 保存店铺 ---------- */

async function handleSave() {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return
  saving.value = true
  try {
    const isNew = !shop.value
    await updateShop({
      name: form.name.trim(),
      category_id: form.category_id,
      address: form.address.trim(),
      floor_no: form.floor_no.trim(),
      shop_no: form.shop_no.trim(),
      opening_hours: form.opening_hours.trim(),
      phone: form.phone.trim(),
      description: form.description,
      lng: Number(form.lng),
      lat: Number(form.lat)
    })
    ElMessage.success(isNew ? '店铺资料已提交，等待管理员审核' : '店铺资料已保存')
    // 保存后重新拉取，确保审核状态 / 备注等信息最新
    await loadShop()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  } finally {
    saving.value = false
  }
}

/* ---------- 营业状态 ---------- */

async function handleStatusChange(value) {
  const previous = shop.value?.status ?? 0
  statusUpdating.value = true
  try {
    await updateShopStatus(value)
    if (shop.value) shop.value.status = value
    ElMessage.success(value === 1 ? '已开始营业' : '已切换为休息状态')
  } catch (error) {
    // 失败回退开关状态
    statusSwitch.value = previous
  } finally {
    statusUpdating.value = false
  }
}

/* ---------- Logo 上传 ---------- */

const logoPath = ref('')

/** 注入给 ImageUploader：返回上传后的图片路径 */
async function uploadLogo(file) {
  const data = await uploadShopLogo(file)
  const path = data?.logo || ''
  if (shop.value && path) shop.value.logo = path
  return path
}

/* ---------- 店铺图片管理 ---------- */

const images = ref([])
const imageUploading = ref(false)

const previewList = computed(() => images.value.map((item) => item.path))

async function loadImages() {
  try {
    images.value = (await getShopImages()) || []
  } catch (error) {
    images.value = []
  }
}

/** 上传前校验：格式 / 大小 / 总数上限 */
function beforeImageUpload(file) {
  const allowed = ['image/jpeg', 'image/png', 'image/webp']
  if (!allowed.includes(file.type)) {
    ElMessage.warning('仅支持 jpg / png / webp 格式的图片')
    return false
  }
  if (file.size > 5 * 1024 * 1024) {
    ElMessage.warning('单张图片不能超过 5MB')
    return false
  }
  if (images.value.length >= MAX_IMAGES) {
    ElMessage.warning(`店铺图片最多 ${MAX_IMAGES} 张`)
    return false
  }
  return true
}

/** 自定义上传：逐张调用接口（单次 ≤5 张的要求天然满足），成功后刷新列表 */
async function uploadImage(options) {
  imageUploading.value = true
  try {
    await uploadShopImages([options.file])
    ElMessage.success('图片上传成功')
    await loadImages()
    options.onSuccess?.()
  } catch (error) {
    options.onError?.(error)
  } finally {
    imageUploading.value = false
  }
}

async function handleDeleteImage(item) {
  try {
    await ElMessageBox.confirm('删除后图片文件不可恢复，且前台将不再展示该图片，确认删除吗？', '删除店铺图片', {
      type: 'warning',
      confirmButtonText: '确认删除',
      cancelButtonText: '取消'
    })
  } catch (error) {
    return
  }
  try {
    await deleteShopImage(item.id)
    ElMessage.success('图片已删除')
    await loadImages()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  }
}

onMounted(() => {
  loadCategories()
  loadShop()
})
</script>

<style scoped>
.panel-block {
  margin-bottom: 1rem;
}

.status-switch {
  display: inline-flex;
  align-items: center;
  min-height: 2.5rem;
}

.shop-form {
  max-width: 1080px;
}

.coord-wrap {
  width: 100%;
}

.form-footer {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
  padding-left: 96px;
}

.form-tip {
  margin-left: 0.25rem;
}

.logo-wrap {
  display: flex;
  align-items: flex-start;
  gap: 1.75rem;
  flex-wrap: wrap;
}

.logo-note {
  flex: 1 1 16rem;
  min-width: 0;
  margin: 0;
  padding: 0;
  list-style: none;
  border-top: 1px solid var(--ef-rule);
  color: var(--ef-ink-2);
  font-size: var(--ef-t-field);
  line-height: 1.7;
}

.logo-note li {
  padding: 0.4rem 0;
  border-bottom: 1px solid var(--ef-rule);
}

.image-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(116px, 1fr));
  gap: 0.75rem;
}

.image-item {
  position: relative;
  aspect-ratio: 1;
  overflow: hidden;
  border: 1px solid var(--ef-rule);
}

.image-thumb {
  width: 100%;
  height: 100%;
  display: block;
}

.image-del {
  position: absolute;
  top: 0;
  right: 0;
}

/* 上传入口是可点的：切掉一个角 */
.image-add {
  aspect-ratio: 1;
  border: 1px dashed var(--ef-ink-2);
  background: var(--ef-hatch), var(--ef-paper);
  -webkit-mask: linear-gradient(-45deg, transparent var(--ef-cut), #000 calc(var(--ef-cut) + 0.5px));
  mask: linear-gradient(-45deg, transparent var(--ef-cut), #000 calc(var(--ef-cut) + 0.5px));
  transition: border-color 0.15s;
}

.image-add:hover {
  border-color: var(--ef-ink);
}

.image-add-btn {
  width: 100%;
  height: 100%;
  min-height: 116px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  color: var(--ef-ink);
  font-size: var(--ef-t-field);
  font-weight: 600;
  cursor: pointer;
}

@media (max-width: 768px) {
  .form-footer {
    padding-left: 0;
  }
}
</style>
