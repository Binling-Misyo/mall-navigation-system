<!--
  AdminProducts.vue - 管理后台·商品审核
  功能：
  1. 筛选（关键词 / 审核状态）分页表格，待审核行高亮；
  2. 审核对话框（通过 / 驳回，驳回备注必填），通过后商品方可展示并参与前台搜索。
  接口：GET /api/admin/products、PUT /api/admin/products/{id}/audit
-->
<template>
  <div class="console-page">
    <!-- 页头 -->
    <header class="ef-head">
      <h1>商品审核<small>Review</small></h1>
      <p>商家提交的商品需审核通过后，才会展示在店铺页并参与搜索关键词匹配</p>
    </header>

    <section class="ef-panel">
      <h2>
        <span class="ef-pair"><span class="ef-eyebrow">Products</span><span>商品列表</span></span>
      </h2>

      <!-- 筛选工具栏 -->
      <div class="console-toolbar">
        <el-input
          v-model="query.keyword"
          placeholder="搜索商品名称 / 商家名称"
          clearable
          style="width: 240px"
          @keyup.enter="handleSearch"
          @clear="handleSearch"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>
        <el-select v-model="query.audit_status" placeholder="全部审核状态" clearable style="width: 150px" @change="handleSearch">
          <el-option label="待审核" :value="0" />
          <el-option label="已通过" :value="1" />
          <el-option label="已驳回" :value="2" />
        </el-select>
        <el-button type="primary" @click="handleSearch">查询</el-button>
        <el-button @click="resetQuery">重置</el-button>
        <div class="toolbar-spacer"></div>
        <span class="muted">共 {{ total }} 件商品</span>
        <el-button :loading="loading" @click="load">
          <el-icon><Refresh /></el-icon><span>刷新</span>
        </el-button>
      </div>

      <el-table
        v-loading="loading"
        :data="list"
        class="console-table"
        :row-class-name="rowClassName"
        empty-text="没有符合条件的商品"
      >
        <el-table-column label="商品" min-width="230">
          <template #default="{ row }">
            <div class="product-cell">
              <el-image v-if="row.image" :src="row.image" fit="cover" class="product-thumb" />
              <div v-else class="product-thumb img-fallback">
                <el-icon><Goods /></el-icon>
              </div>
              <div class="product-meta">
                <div class="product-name">{{ row.name }}</div>
                <div class="muted desc-line">{{ row.description || '暂无简介' }}</div>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="商家" min-width="160">
          <template #default="{ row }">
            <div class="merchant-name">{{ row.merchant_name || '—' }}</div>
            <div class="muted">{{ row.floor_no || '—' }} / {{ row.shop_no || '—' }}</div>
          </template>
        </el-table-column>
        <el-table-column label="价格" width="110" align="right">
          <template #default="{ row }">
            <span class="price-tag">¥{{ formatPrice(row.price) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="上架状态" width="96" align="center">
          <template #default="{ row }">
            <span class="ef-state" :class="{ 'is-draft': row.status !== 1 }">
              {{ row.status === 1 ? '上架' : '下架' }}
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
        <el-table-column prop="updated_at" label="更新时间" width="170" />
        <el-table-column label="操作" width="100" fixed="right">
          <template #default="{ row }">
            <el-button text type="warning" size="small" @click="openAudit(row)">审核</el-button>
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
    <el-dialog v-model="auditVisible" title="商品审核" width="560px" :close-on-click-modal="false">
      <div v-if="auditTarget" class="audit-summary">
        <div class="audit-product">
          <el-image v-if="auditTarget.image" :src="auditTarget.image" fit="cover" class="audit-img" />
          <div v-else class="audit-img img-fallback">
            <el-icon><Goods /></el-icon>
          </div>
          <div class="audit-meta">
            <div class="audit-name">{{ auditTarget.name }}</div>
            <ul class="ef-facts ef-field">
              <li>¥{{ formatPrice(auditTarget.price) }}</li>
              <li>商家：{{ auditTarget.merchant_name || '—' }}</li>
              <li>{{ auditTarget.floor_no || '—' }} / {{ auditTarget.shop_no || '—' }}</li>
            </ul>
            <div v-if="auditTarget.description" class="audit-desc">{{ auditTarget.description }}</div>
          </div>
        </div>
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
  </div>
</template>

<script setup>
import { nextTick, onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import { ElMessage } from 'element-plus'
import { auditProduct, getAdminProducts } from '../../api/admin'
import '../../components/console/console.css'

const route = useRoute()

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

/** 审核状态元信息：待审核=需要看一眼，已通过=生效，已驳回=在后台 */
const AUDIT_META = {
  0: { text: '待审核', state: 'is-alert' },
  1: { text: '已通过', state: '' },
  2: { text: '已驳回', state: 'is-draft' }
}

function auditMeta(status) {
  return AUDIT_META[status] || { text: '未知', state: 'is-draft' }
}

function formatPrice(value) {
  return Number(value || 0).toFixed(2)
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
    const data = await getAdminProducts({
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
    await auditProduct(auditTarget.value.id, {
      audit_status: auditForm.audit_status,
      audit_remark: auditForm.audit_remark.trim()
    })
    ElMessage.success(auditForm.audit_status === 1 ? '审核通过，商品将展示并参与搜索' : '已驳回该商品')
    auditVisible.value = false
    load()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  } finally {
    auditSaving.value = false
  }
}

onMounted(() => {
  // 支持从数据统计页"待审核商品"卡片带筛选跳转
  const auditStatus = route.query.audit_status
  if (auditStatus !== undefined && [0, 1, 2].includes(Number(auditStatus))) {
    query.audit_status = Number(auditStatus)
  }
  load()
})
</script>

<style scoped>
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
  max-width: 260px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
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
}

.audit-product {
  display: flex;
  gap: 0.75rem;
  align-items: flex-start;
}

.audit-meta {
  min-width: 0;
}

.audit-img {
  width: 64px;
  height: 64px;
  flex-shrink: 0;
  border: 1px solid var(--ef-rule);
}

.audit-name {
  margin-bottom: 0.35rem;
  color: var(--ef-ink);
  font-size: 1rem;
  font-weight: 800;
}

.audit-desc {
  margin-top: 0.4rem;
  color: var(--ef-ink-2);
  font-size: var(--ef-t-field);
  line-height: 1.6;
  max-height: 3.2em;
  overflow: hidden;
}
</style>
