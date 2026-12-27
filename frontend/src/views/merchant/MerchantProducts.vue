<!--
  MerchantProducts.vue - 商家后台·商品管理
  功能：
  1. 商品分页列表（图片/名称、价格、审核状态、上架状态、更新时间）；
  2. 新增 / 编辑对话框（名称、价格、简介、图片上传、上架状态），提交后进入待审核；
  3. 上架 / 下架切换（审核通过的商品才会展示在前台）；
  4. 删除商品（二次确认，同时删除商品图片）。
  接口：/api/merchant/products 系列
-->
<template>
  <div class="console-page">
    <!-- 页头 -->
    <header class="ef-head">
      <h1>商品管理<small>Products</small></h1>
      <p>上架商品需管理员审核；顾客可通过商品名称搜索到本店（不涉及线上交易）</p>
    </header>

    <!-- 筛选条：主操作放最右 -->
    <div class="console-toolbar">
      <el-input
        v-model="query.keyword"
        placeholder="搜索商品名称"
        clearable
        class="toolbar-input"
        @keyup.enter="handleSearch"
        @clear="handleSearch"
      >
        <template #prefix>
          <el-icon><Search /></el-icon>
        </template>
      </el-input>
      <el-select
        v-model="query.audit_status"
        placeholder="全部审核状态"
        clearable
        class="toolbar-select"
        @change="handleSearch"
      >
        <el-option label="待审核" :value="0" />
        <el-option label="已通过" :value="1" />
        <el-option label="已驳回" :value="2" />
      </el-select>
      <el-button @click="handleSearch">查询</el-button>
      <el-button @click="resetQuery">重置</el-button>
      <div class="toolbar-spacer"></div>
      <el-button type="primary" @click="openCreate">
        <el-icon><Plus /></el-icon><span>新增商品</span>
      </el-button>
    </div>

    <section class="ef-panel">
      <h2>
        <span class="ef-pair"><span class="ef-eyebrow">Product List</span><span>商品列表</span></span>
        <small>共 {{ total }} 件商品</small>
      </h2>

      <el-table
        v-loading="loading"
        :data="list"
        class="console-table"
        empty-text="暂无商品，点击右上角「新增商品」创建第一件吧"
      >
        <el-table-column label="商品" min-width="240">
          <template #default="{ row }">
            <div class="product-cell">
              <el-image v-if="row.image" :src="row.image" fit="cover" class="product-thumb" />
              <div v-else class="product-thumb thumb-fallback">
                <el-icon><Goods /></el-icon>
              </div>
              <div class="product-meta">
                <div class="product-name">{{ row.name }}</div>
                <div class="muted desc-line">{{ row.description || '暂无简介' }}</div>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="价格" width="110" align="right">
          <template #default="{ row }">
            <span class="price-tag">¥{{ formatPrice(row.price) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="审核状态" width="110" align="center">
          <template #default="{ row }">
            <el-tooltip
              v-if="row.audit_status === 2 && row.audit_remark"
              :content="`驳回原因：${row.audit_remark}`"
              placement="top"
            >
              <span class="ef-state" :class="auditMeta(row.audit_status).cls">
                {{ auditMeta(row.audit_status).text }}
              </span>
            </el-tooltip>
            <span v-else class="ef-state" :class="auditMeta(row.audit_status).cls">
              {{ auditMeta(row.audit_status).text }}
            </span>
          </template>
        </el-table-column>
        <el-table-column label="上架状态" width="110" align="center">
          <template #default="{ row }">
            <el-switch
              class="row-switch"
              :model-value="row.status === 1"
              :disabled="row.audit_status !== 1"
              @change="toggleStatus(row)"
            />
          </template>
        </el-table-column>
        <el-table-column prop="updated_at" label="更新时间" width="170" />
        <el-table-column label="操作" width="140" fixed="right">
          <template #default="{ row }">
            <el-button text type="primary" size="small" @click="openEdit(row)">编辑</el-button>
            <el-button text type="danger" size="small" @click="handleDelete(row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>

      <div class="console-pager">
        <el-pagination
          v-model:current-page="query.page"
          v-model:page-size="query.page_size"
          :total="total"
          :page-sizes="[10, 20, 50]"
          background
          layout="total, sizes, prev, pager, next, jumper"
          @size-change="handleSizeChange"
          @current-change="load"
        />
      </div>
    </section>

    <!-- 新增 / 编辑对话框 -->
    <el-dialog
      v-model="dialog.visible"
      :title="dialog.isEdit ? '编辑商品' : '新增商品'"
      width="620px"
      :close-on-click-modal="false"
    >
      <el-form ref="dialogFormRef" :model="dialog.form" :rules="dialogRules" label-width="88px">
        <el-form-item label="商品名称" prop="name">
          <el-input v-model="dialog.form.name" maxlength="100" show-word-limit placeholder="如：云朵奶绿" />
        </el-form-item>
        <el-form-item label="标价（元）" prop="price">
          <el-input-number
            v-model="dialog.form.price"
            :min="0"
            :max="999999"
            :precision="2"
            :step="1"
            controls-position="right"
            style="width: 220px"
          />
        </el-form-item>
        <el-form-item label="商品简介" prop="description">
          <el-input
            v-model="dialog.form.description"
            type="textarea"
            :rows="3"
            maxlength="500"
            show-word-limit
            placeholder="描述商品卖点、规格等（500 字以内）"
          />
        </el-form-item>
        <el-form-item label="商品图片">
          <ImageUploader v-model="dialog.form.image" :upload="doUploadImage" tip="建议正方形实拍图，jpg / png / webp，不超过 2MB" />
        </el-form-item>
        <el-form-item label="上架状态">
          <el-switch
            v-model="dialog.form.status"
            :active-value="1"
            :inactive-value="0"
            active-text="上架"
            inactive-text="下架"
          />
        </el-form-item>
        <el-alert
          type="info"
          :closable="false"
          show-icon
          title="保存后商品将提交管理员审核，审核通过后才可展示并参与搜索"
        />
      </el-form>
      <template #footer>
        <el-button :disabled="dialog.saving" @click="dialog.visible = false">取消</el-button>
        <el-button type="primary" :loading="dialog.saving" @click="submitDialog">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { nextTick, onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  createProduct,
  deleteProduct,
  getProducts,
  updateProduct,
  updateProductStatus,
  uploadProductImage
} from '../../api/merchantConsole'
import ImageUploader from '../../components/console/ImageUploader.vue'
import '../../components/console/console.css'

const loading = ref(false)
const list = ref([])
const total = ref(0)

/** 列表筛选与分页 */
const query = reactive({
  keyword: '',
  audit_status: '',
  page: 1,
  page_size: 10
})

/** 审核状态元信息：实线框 = 已生效，虚线框 = 还在排队，黄块 = 需要看一眼 */
const AUDIT_META = {
  0: { text: '待审核', cls: 'is-draft' },
  1: { text: '已通过', cls: '' },
  2: { text: '已驳回', cls: 'is-alert' }
}

function auditMeta(status) {
  return AUDIT_META[status] || { text: '未知', cls: 'is-hidden' }
}

function formatPrice(value) {
  return Number(value || 0).toFixed(2)
}

/** 参数清洗：空字符串 / null 不下发 */
function cleanParam(value) {
  return value === '' || value === null || value === undefined ? undefined : value
}

/* ---------- 列表 ---------- */

async function load() {
  loading.value = true
  try {
    const data = await getProducts({
      keyword: cleanParam(query.keyword.trim()),
      audit_status: cleanParam(query.audit_status),
      page: query.page,
      page_size: query.page_size
    })
    list.value = data.list || []
    total.value = data.total || 0
  } catch (error) {
    list.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  query.page = 1
  load()
}

function handleSizeChange() {
  query.page = 1
  load()
}

function resetQuery() {
  query.keyword = ''
  query.audit_status = ''
  query.page = 1
  load()
}

/* ---------- 上架 / 下架 ---------- */

async function toggleStatus(row) {
  const next = row.status === 1 ? 0 : 1
  try {
    await updateProductStatus(row.id, next)
    row.status = next
    ElMessage.success(next === 1 ? '商品已上架' : '商品已下架')
  } catch (error) {
    // 错误提示已由 http.js 统一处理，保持原状态
  }
}

/* ---------- 新增 / 编辑 ---------- */

const dialogFormRef = ref(null)

const dialog = reactive({
  visible: false,
  isEdit: false,
  id: null,
  saving: false,
  form: {
    name: '',
    price: 0,
    description: '',
    image: '',
    status: 1
  }
})

const dialogRules = {
  name: [
    { required: true, message: '请输入商品名称', trigger: 'blur' },
    { max: 100, message: '名称不超过 100 字', trigger: 'blur' }
  ],
  price: [{ required: true, message: '请输入商品标价', trigger: 'change' }]
}

/** 商品图片上传：返回后端最终相对路径 */
async function doUploadImage(file) {
  const data = await uploadProductImage(file)
  return data?.image || ''
}

function openCreate() {
  dialog.isEdit = false
  dialog.id = null
  dialog.form.name = ''
  dialog.form.price = 0
  dialog.form.description = ''
  dialog.form.image = ''
  dialog.form.status = 1
  dialog.visible = true
  nextTick(() => dialogFormRef.value?.clearValidate())
}

function openEdit(row) {
  dialog.isEdit = true
  dialog.id = row.id
  dialog.form.name = row.name || ''
  dialog.form.price = Number(row.price || 0)
  dialog.form.description = row.description || ''
  dialog.form.image = row.image || ''
  dialog.form.status = row.status ?? 1
  dialog.visible = true
  nextTick(() => dialogFormRef.value?.clearValidate())
}

async function submitDialog() {
  const valid = await dialogFormRef.value?.validate().catch(() => false)
  if (!valid) return
  dialog.saving = true
  const payload = {
    name: dialog.form.name.trim(),
    price: dialog.form.price,
    description: dialog.form.description.trim(),
    image: dialog.form.image || '',
    status: dialog.form.status
  }
  try {
    if (dialog.isEdit) {
      await updateProduct(dialog.id, payload)
      ElMessage.success('商品已更新，需重新审核')
    } else {
      await createProduct(payload)
      ElMessage.success('商品已提交审核')
      query.page = 1
    }
    dialog.visible = false
    load()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  } finally {
    dialog.saving = false
  }
}

/* ---------- 删除 ---------- */

async function handleDelete(row) {
  try {
    await ElMessageBox.confirm(`确定删除商品「${row.name}」吗？删除后不可恢复。`, '删除商品', {
      type: 'warning',
      confirmButtonText: '确认删除',
      cancelButtonText: '取消'
    })
  } catch (error) {
    return
  }
  try {
    await deleteProduct(row.id)
    ElMessage.success('商品已删除')
    if (list.value.length === 1 && query.page > 1) query.page -= 1
    load()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  }
}

onMounted(load)
</script>

<style scoped>
.toolbar-input {
  width: 13.75rem;
  max-width: 100%;
}

.toolbar-select {
  width: 9.5rem;
  max-width: 100%;
}

.product-cell {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.product-thumb {
  width: 44px;
  height: 44px;
  flex-shrink: 0;
  border: 1px solid var(--ef-rule);
}

.thumb-fallback {
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--ef-hatch), var(--ef-paper);
  color: var(--ef-ink-2);
}

.product-meta {
  min-width: 0;
}

.product-name {
  font-weight: 600;
  color: var(--ef-ink);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.desc-line {
  max-width: 320px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

/* 表格里的开关：把可点区域撑到 40px 以上 */
.row-switch {
  padding: 0.45rem 0;
}
</style>
