<!--
  AdminMerchants.vue - 管理后台·商家管理
  功能：
  1. 筛选（关键词 / 分类 / 审核状态）分页表格，待审核行高亮；
  2. 审核对话框（通过 / 驳回，驳回备注必填）；
  3. 编辑基础信息对话框；删除（二次确认，提示级联删除范围）。
  接口：#41–#44（/api/admin/merchants）
-->
<template>
  <div class="console-page">
    <!-- 页头 -->
    <header class="ef-head">
      <h1>商家管理<small>Merchants</small></h1>
      <p>审核入驻商家、维护基础信息；删除商家会级联清理其全部关联数据</p>
    </header>

    <section class="ef-panel">
      <h2>
        <span class="ef-pair"><span class="ef-eyebrow">Merchants</span><span>商家列表</span></span>
      </h2>

      <!-- 筛选工具栏 -->
      <div class="console-toolbar">
        <el-input
          v-model="query.keyword"
          placeholder="搜索商家名称 / 地址 / 铺位号"
          clearable
          style="width: 240px"
          @keyup.enter="handleSearch"
          @clear="handleSearch"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>
        <el-select v-model="query.category_id" placeholder="全部分类" clearable style="width: 160px" @change="handleSearch">
          <el-option v-for="item in categories" :key="item.id" :label="item.name" :value="item.id" />
        </el-select>
        <el-select v-model="query.audit_status" placeholder="全部审核状态" clearable style="width: 150px" @change="handleSearch">
          <el-option label="待审核" :value="0" />
          <el-option label="已通过" :value="1" />
          <el-option label="已驳回" :value="2" />
        </el-select>
        <el-button type="primary" @click="handleSearch">查询</el-button>
        <el-button @click="resetQuery">重置</el-button>
        <el-button type="success" plain :loading="exporting" @click="handleExport">导出 CSV</el-button>
        <div class="toolbar-spacer"></div>
        <span class="muted">共 {{ total }} 家商家</span>
        <el-button :loading="loading" @click="load">
          <el-icon><Refresh /></el-icon><span>刷新</span>
        </el-button>
      </div>

      <el-table
        v-loading="loading"
        :data="list"
        class="console-table"
        :row-class-name="rowClassName"
        empty-text="没有符合条件的商家"
      >
        <el-table-column label="商家" min-width="170">
          <template #default="{ row }">
            <div class="merchant-cell">
              <el-image v-if="row.logo" :src="row.logo" fit="cover" class="merchant-logo" />
              <div v-else class="merchant-logo img-fallback">
                <el-icon><Shop /></el-icon>
              </div>
              <div class="merchant-meta">
                <div class="merchant-name">{{ row.name }}</div>
                <div class="muted">ID {{ row.id }}</div>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="category_name" label="分类" width="100">
          <template #default="{ row }">{{ row.category_name || '—' }}</template>
        </el-table-column>
        <el-table-column label="楼层 / 铺位" width="112">
          <template #default="{ row }">{{ row.floor_no || '—' }} / {{ row.shop_no || '—' }}</template>
        </el-table-column>
        <el-table-column prop="address" label="地址" min-width="150" show-overflow-tooltip />
        <el-table-column label="营业状态" width="90" align="center">
          <template #default="{ row }">
            <span class="ef-state" :class="{ 'is-draft': row.status !== 1 }">
              {{ row.status === 1 ? '营业中' : '休息中' }}
            </span>
          </template>
        </el-table-column>
        <el-table-column label="审核状态" width="100" align="center">
          <template #default="{ row }">
            <el-tooltip
              v-if="row.audit_status === 2 && row.audit_remark"
              :content="`驳回原因：${row.audit_remark}`"
              placement="top"
            >
              <span class="ef-state is-draft">已驳回</span>
            </el-tooltip>
            <span v-else class="ef-state" :class="auditMeta(row.audit_status).state">
              {{ auditMeta(row.audit_status).text }}
            </span>
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="创建时间" width="165" />
        <el-table-column label="操作" width="180" fixed="right">
          <template #default="{ row }">
            <div class="op-cell">
              <el-button text type="warning" size="small" @click="openAudit(row)">审核</el-button>
              <el-button text type="primary" size="small" @click="openEdit(row)">编辑</el-button>
              <el-button text type="danger" size="small" @click="handleDelete(row)">删除</el-button>
            </div>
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

    <!-- 审核对话框 -->
    <el-dialog v-model="auditVisible" title="商家审核" width="520px" :close-on-click-modal="false">
      <div v-if="auditTarget" class="audit-summary">
        <div class="audit-name">{{ auditTarget.name }}</div>
        <ul class="ef-facts ef-field">
          <li>分类：{{ auditTarget.category_name || '—' }}</li>
          <li>位置：{{ auditTarget.floor_no || '—' }} / {{ auditTarget.shop_no || '—' }}</li>
          <li>地址：{{ auditTarget.address || '—' }}</li>
        </ul>
      </div>
      <el-form ref="auditFormRef" :model="auditForm" :rules="auditRules" label-width="88px">
        <el-form-item label="审核结果" prop="audit_status">
          <el-radio-group v-model="auditForm.audit_status">
            <el-radio :value="1">通过</el-radio>
            <el-radio :value="2">驳回</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="审核备注" prop="audit_remark">
          <el-input
            v-model="auditForm.audit_remark"
            type="textarea"
            :rows="3"
            maxlength="100"
            show-word-limit
            :placeholder="auditForm.audit_status === 2 ? '驳回时必填，向商家说明原因（100 字以内）' : '选填，可填写审核说明'"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button :disabled="auditSaving" @click="auditVisible = false">取消</el-button>
        <el-button type="primary" :loading="auditSaving" @click="submitAudit">提交审核</el-button>
      </template>
    </el-dialog>

    <!-- 编辑基础信息对话框 -->
    <el-dialog v-model="editVisible" title="编辑商家信息" width="620px" :close-on-click-modal="false">
      <el-form ref="editFormRef" :model="editForm" :rules="editRules" label-width="88px">
        <el-row :gutter="20">
          <el-col :xs="24" :md="12">
            <el-form-item label="商家名称" prop="name">
              <el-input v-model="editForm.name" maxlength="50" show-word-limit />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :md="12">
            <el-form-item label="分类" prop="category_id">
              <el-select v-model="editForm.category_id" placeholder="请选择分类" style="width: 100%">
                <el-option v-for="item in categories" :key="item.id" :label="item.name" :value="item.id" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :xs="12" :md="6">
            <el-form-item label="楼层" prop="floor_no">
              <el-input v-model="editForm.floor_no" maxlength="10" />
            </el-form-item>
          </el-col>
          <el-col :xs="12" :md="6">
            <el-form-item label="铺位号" prop="shop_no">
              <el-input v-model="editForm.shop_no" maxlength="20" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :md="12">
            <el-form-item label="营业时间" prop="opening_hours">
              <el-input v-model="editForm.opening_hours" maxlength="50" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :md="12">
            <el-form-item label="联系电话" prop="phone">
              <el-input v-model="editForm.phone" maxlength="20" />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="地址" prop="address">
              <el-input v-model="editForm.address" maxlength="100" show-word-limit />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="营业状态" prop="status">
              <el-radio-group v-model="editForm.status">
                <el-radio :value="1">营业中</el-radio>
                <el-radio :value="0">休息中</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="简介" prop="description">
              <el-input v-model="editForm.description" type="textarea" :rows="3" maxlength="500" show-word-limit />
            </el-form-item>
          </el-col>
        </el-row>
      </el-form>
      <template #footer>
        <el-button :disabled="editSaving" @click="editVisible = false">取消</el-button>
        <el-button type="primary" :loading="editSaving" @click="submitEdit">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { nextTick, onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  auditMerchant,
  deleteAdminMerchant,
  getAdminMerchants,
  getCategoryOptions,
  updateAdminMerchant
} from '../../api/admin'
import { downloadCsv } from '../../utils/download'
import '../../components/console/console.css'

const route = useRoute()

const loading = ref(false)
const exporting = ref(false)
const list = ref([])
const total = ref(0)
const categories = ref([])

/** 列表筛选与分页 */
const query = reactive({
  keyword: '',
  category_id: '',
  audit_status: '',
  page: 1,
  page_size: 10
})

/** 审核状态元信息：待审核=需要看一眼，已通过=生效，已驳回=在后台 */
const AUDIT_META = {
  0: { text: '待审核', state: 'is-alert' },
  1: { text: '已通过', state: '' },
  2: { text: '已驳回', state: 'is-draft' }
}

function auditMeta(status) {
  return AUDIT_META[status] || { text: '未知', state: 'is-draft' }
}

/** 待审核行高亮（样式见 console.css 的 .row-pending） */
function rowClassName({ row }) {
  return row.audit_status === 0 ? 'row-pending' : ''
}

/** 参数清洗：空字符串 / null 不下发 */
function cleanParam(value) {
  return value === '' || value === null || value === undefined ? undefined : value
}

/* ---------- 列表 ---------- */

async function load() {
  loading.value = true
  try {
    const data = await getAdminMerchants({
      keyword: cleanParam(query.keyword.trim()),
      category_id: cleanParam(query.category_id),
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

async function loadCategories() {
  try {
    categories.value = await getCategoryOptions()
  } catch (error) {
    categories.value = []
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
  query.category_id = ''
  query.audit_status = ''
  query.page = 1
  load()
}

async function handleExport() {
  exporting.value = true
  try {
    await downloadCsv('/admin/export/merchants.csv', {
      keyword: cleanParam(query.keyword.trim()),
      category_id: cleanParam(query.category_id),
      audit_status: cleanParam(query.audit_status)
    }, 'merchants.csv')
  } finally {
    exporting.value = false
  }
}

/* ---------- 审核 ---------- */

const auditVisible = ref(false)
const auditSaving = ref(false)
const auditTarget = ref(null)
const auditFormRef = ref(null)
const auditForm = reactive({ audit_status: 1, audit_remark: '' })

const auditRules = {
  audit_remark: [
    {
      validator: (rule, value, callback) => {
        if (auditForm.audit_status === 2 && !String(value || '').trim()) {
          callback(new Error('驳回时必须填写审核备注'))
          return
        }
        callback()
      },
      trigger: 'blur'
    }
  ]
}

function openAudit(row) {
  auditTarget.value = row
  // 已驳回的商家默认保持驳回、其余默认通过
  auditForm.audit_status = row.audit_status === 2 ? 2 : 1
  auditForm.audit_remark = row.audit_remark || ''
  auditVisible.value = true
  nextTick(() => auditFormRef.value?.clearValidate())
}

async function submitAudit() {
  const valid = await auditFormRef.value?.validate().catch(() => false)
  if (!valid) return
  auditSaving.value = true
  try {
    await auditMerchant(auditTarget.value.id, {
      audit_status: auditForm.audit_status,
      audit_remark: auditForm.audit_remark.trim()
    })
    ElMessage.success(auditForm.audit_status === 1 ? '审核通过，营业中的店铺将出现在前台' : '已驳回该商家')
    auditVisible.value = false
    load()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  } finally {
    auditSaving.value = false
  }
}

/* ---------- 编辑基础信息 ---------- */

const editVisible = ref(false)
const editSaving = ref(false)
const editTarget = ref(null)
const editFormRef = ref(null)
const editForm = reactive({
  name: '',
  category_id: null,
  address: '',
  floor_no: '',
  shop_no: '',
  opening_hours: '',
  phone: '',
  description: '',
  status: 1
})

const editRules = {
  name: [
    { required: true, message: '请输入商家名称', trigger: 'blur' },
    { max: 50, message: '名称不超过 50 字', trigger: 'blur' }
  ],
  category_id: [{ required: true, message: '请选择分类', trigger: 'change' }]
}

function openEdit(row) {
  editTarget.value = row
  editForm.name = row.name || ''
  editForm.category_id = row.category_id ?? null
  editForm.address = row.address || ''
  editForm.floor_no = row.floor_no || ''
  editForm.shop_no = row.shop_no || ''
  editForm.opening_hours = row.opening_hours || ''
  editForm.phone = row.phone || ''
  editForm.description = row.description || ''
  editForm.status = row.status ?? 1
  editVisible.value = true
  nextTick(() => editFormRef.value?.clearValidate())
}

async function submitEdit() {
  const valid = await editFormRef.value?.validate().catch(() => false)
  if (!valid) return
  editSaving.value = true
  try {
    await updateAdminMerchant(editTarget.value.id, {
      name: editForm.name.trim(),
      category_id: editForm.category_id,
      address: editForm.address.trim(),
      floor_no: editForm.floor_no.trim(),
      shop_no: editForm.shop_no.trim(),
      opening_hours: editForm.opening_hours.trim(),
      phone: editForm.phone.trim(),
      description: editForm.description,
      status: editForm.status
    })
    ElMessage.success('商家信息已更新')
    editVisible.value = false
    load()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  } finally {
    editSaving.value = false
  }
}

/* ---------- 删除 ---------- */

async function handleDelete(row) {
  try {
    await ElMessageBox.confirm(
      `删除「${row.name}」将级联删除其店铺图片、优惠、评价、收藏、浏览记录及关联商家账号，且不可恢复。是否继续？`,
      '危险操作：删除商家',
      {
        type: 'warning',
        confirmButtonText: '确认删除',
        cancelButtonText: '取消',
        confirmButtonClass: 'el-button--danger'
      }
    )
  } catch (error) {
    return
  }
  try {
    await deleteAdminMerchant(row.id)
    ElMessage.success('商家已删除')
    if (list.value.length === 1 && query.page > 1) query.page -= 1
    load()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  }
}

onMounted(() => {
  // 支持从数据统计页"待审核商家"卡片带筛选跳转
  const auditStatus = route.query.audit_status
  if (auditStatus !== undefined && [0, 1, 2].includes(Number(auditStatus))) {
    query.audit_status = Number(auditStatus)
  }
  loadCategories()
  load()
})
</script>

<style scoped>
.merchant-cell {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

/* 操作按钮不换行，保持一行排布 */
.op-cell {
  display: flex;
  align-items: center;
  gap: 2px;
  white-space: nowrap;
}

.op-cell .el-button {
  margin-left: 0;
  padding-left: 6px;
  padding-right: 6px;
}

.merchant-logo {
  width: 36px;
  height: 36px;
  flex-shrink: 0;
  border: 1px solid var(--ef-rule);
}

.merchant-meta {
  min-width: 0;
}

.merchant-name {
  font-weight: 600;
  color: var(--ef-ink);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.audit-summary {
  margin-bottom: 1rem;
  padding: 0.75rem 0.9rem;
  border: 1px solid var(--ef-rule);
  background: var(--ef-paper);
  line-height: 1.7;
}

.audit-name {
  margin-bottom: 0.35rem;
  color: var(--ef-ink);
  font-size: 1rem;
  font-weight: 800;
}
</style>
