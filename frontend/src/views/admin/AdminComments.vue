<!--
  AdminComments.vue - 管理后台·评价管理
  功能：筛选（商家 ID / 关键词 / 状态）分页表格；显示 / 隐藏切换；删除确认。
  接口：#51–#53（/api/admin/comments）
-->
<template>
  <div class="console-page">
    <!-- 页头 -->
    <header class="ef-head">
      <h1>评价管理<small>Reviews</small></h1>
      <p>隐藏的评价不会在前台展示，但仍保留在数据库中</p>
    </header>

    <section class="ef-panel">
      <h2>
        <span class="ef-pair"><span class="ef-eyebrow">Reviews</span><span>评价列表</span></span>
      </h2>

      <!-- 筛选工具栏 -->
      <div class="console-toolbar">
        <el-input-number
          v-model="query.merchant_id"
          :min="1"
          :controls="false"
          placeholder="商家 ID"
          style="width: 120px"
          @keyup.enter="handleSearch"
        />
        <el-input
          v-model="query.keyword"
          placeholder="搜索评价内容 / 用户"
          clearable
          style="width: 220px"
          @keyup.enter="handleSearch"
          @clear="handleSearch"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>
        <el-select v-model="query.status" placeholder="全部状态" clearable style="width: 130px" @change="handleSearch">
          <el-option label="显示中" :value="1" />
          <el-option label="已隐藏" :value="0" />
        </el-select>
        <el-button type="primary" @click="handleSearch">查询</el-button>
        <el-button @click="resetQuery">重置</el-button>
        <el-button type="success" plain :loading="exporting" @click="handleExport">导出 CSV</el-button>
        <div class="toolbar-spacer"></div>
        <span class="muted">共 {{ total }} 条评价</span>
        <el-button :loading="loading" @click="load">
          <el-icon><Refresh /></el-icon><span>刷新</span>
        </el-button>
      </div>

      <el-table v-loading="loading" :data="list" class="console-table" empty-text="没有符合条件的评价">
        <el-table-column prop="id" label="ID" width="70" />
        <el-table-column label="商家" min-width="150" show-overflow-tooltip>
          <template #default="{ row }">{{ merchantName(row) }}</template>
        </el-table-column>
        <el-table-column label="用户" width="130">
          <template #default="{ row }">{{ userName(row) }}</template>
        </el-table-column>
        <el-table-column label="星级" width="140">
          <template #default="{ row }">
            <el-rate :model-value="row.rating || 0" disabled size="small" />
          </template>
        </el-table-column>
        <el-table-column prop="content" label="评价内容" min-width="240" show-overflow-tooltip />
        <el-table-column label="状态" width="140" align="center">
          <template #default="{ row }">
            <div class="status-cell">
              <!-- 受控开关：接口成功后才更新行数据 -->
              <el-switch
                :model-value="row.status"
                :active-value="1"
                :inactive-value="0"
                :loading="statusUpdatingId === row.id"
                :disabled="statusUpdatingId === row.id"
                @change="(value) => handleToggleStatus(row, value)"
              />
              <span class="status-text" :class="{ 'is-hidden': row.status !== 1 }">
                {{ row.status === 1 ? '显示中' : '已隐藏' }}
              </span>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="评价时间" width="170" />
        <el-table-column label="操作" width="90" fixed="right" align="center">
          <template #default="{ row }">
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
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { deleteAdminComment, getAdminComments, updateCommentStatus } from '../../api/admin'
import { downloadCsv } from '../../utils/download'
import '../../components/console/console.css'

const loading = ref(false)
const exporting = ref(false)
const list = ref([])
const total = ref(0)
const statusUpdatingId = ref(null)

const query = reactive({
  merchant_id: null,
  keyword: '',
  status: '',
  page: 1,
  page_size: 10
})

/** 兼容后端可能返回的多种嵌套结构（merchant_name / merchant.name 等） */
function merchantName(row) {
  return row.merchant_name || row.merchant?.name || '—'
}

function userName(row) {
  return row.user_nickname || row.user?.nickname || row.nickname || '—'
}

function cleanParam(value) {
  return value === '' || value === null || value === undefined ? undefined : value
}

/* ---------- 列表 ---------- */

async function load() {
  loading.value = true
  try {
    const data = await getAdminComments({
      merchant_id: cleanParam(query.merchant_id),
      keyword: cleanParam(query.keyword.trim()),
      status: cleanParam(query.status),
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
  query.merchant_id = null
  query.keyword = ''
  query.status = ''
  query.page = 1
  load()
}

async function handleExport() {
  exporting.value = true
  try {
    await downloadCsv('/admin/export/comments.csv', {
      merchant_id: query.merchant_id || undefined,
      status: query.status === '' ? undefined : query.status
    }, 'comments.csv')
  } finally {
    exporting.value = false
  }
}

/* ---------- 显示 / 隐藏 ---------- */

async function handleToggleStatus(row, value) {
  if (statusUpdatingId.value === row.id || row.status === value) return
  statusUpdatingId.value = row.id
  try {
    await updateCommentStatus(row.id, value)
    row.status = value
    ElMessage.success(value === 1 ? '评价已恢复显示' : '评价已隐藏，前台不再展示')
  } catch (error) {
    // 受控开关：失败后保持原状态，错误提示已由 http.js 统一处理
  } finally {
    statusUpdatingId.value = null
  }
}

/* ---------- 删除 ---------- */

async function handleDelete(row) {
  try {
    await ElMessageBox.confirm(
      `确定删除该评价（ID ${row.id}）吗？删除后不可恢复，且商家回复一并删除。`,
      '删除评价',
      { type: 'warning', confirmButtonText: '确认删除', cancelButtonText: '取消' }
    )
  } catch (error) {
    return
  }
  try {
    await deleteAdminComment(row.id)
    ElMessage.success('评价已删除')
    if (list.value.length === 1 && query.page > 1) query.page -= 1
    load()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  }
}

onMounted(load)
</script>

<style scoped>
.status-cell {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.status-text {
  color: var(--ef-ink);
  font-family: var(--ef-font-ui);
  font-size: var(--ef-t-field);
  font-stretch: var(--ef-wide);
  font-weight: 600;
}

.status-text.is-hidden {
  color: var(--ef-ink-2);
  font-weight: 400;
}
</style>
