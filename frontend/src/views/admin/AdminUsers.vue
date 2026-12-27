<!--
  AdminUsers.vue - 管理后台·用户管理
  功能：筛选（关键词 / 角色 / 状态）分页表格；启用 / 禁用开关（禁止操作自己，后端 409，前端回退并兜底提示）。
  接口：#45 GET /api/admin/users、#46 PUT /api/admin/users/{id}/status
-->
<template>
  <div class="console-page">
    <!-- 页头 -->
    <header class="ef-head">
      <h1>用户管理<small>Users</small></h1>
      <p>查看平台账号并按需启用 / 禁用；被禁用的账号将无法登录</p>
    </header>

    <section class="ef-panel">
      <h2>
        <span class="ef-pair"><span class="ef-eyebrow">Users</span><span>用户列表</span></span>
      </h2>

      <!-- 筛选工具栏 -->
      <div class="console-toolbar">
        <el-input
          v-model="query.keyword"
          placeholder="搜索用户名 / 昵称"
          clearable
          style="width: 220px"
          @keyup.enter="handleSearch"
          @clear="handleSearch"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>
        <el-select v-model="query.role" placeholder="全部角色" clearable style="width: 140px" @change="handleSearch">
          <el-option label="普通用户" value="user" />
          <el-option label="商家" value="merchant" />
          <el-option label="管理员" value="admin" />
        </el-select>
        <el-select v-model="query.status" placeholder="全部状态" clearable style="width: 130px" @change="handleSearch">
          <el-option label="正常" :value="1" />
          <el-option label="禁用" :value="0" />
        </el-select>
        <el-button type="primary" @click="handleSearch">查询</el-button>
        <el-button @click="resetQuery">重置</el-button>
        <div class="toolbar-spacer"></div>
        <span class="muted">共 {{ total }} 个账号</span>
        <el-button :loading="loading" @click="load">
          <el-icon><Refresh /></el-icon><span>刷新</span>
        </el-button>
      </div>

      <el-table v-loading="loading" :data="list" class="console-table" empty-text="没有符合条件的用户">
        <el-table-column label="用户" min-width="220">
          <template #default="{ row }">
            <div class="user-cell">
              <el-avatar :size="30" :src="row.avatar || ''">
                <el-icon><UserFilled /></el-icon>
              </el-avatar>
              <div class="user-meta">
                <div class="user-nickname">{{ row.nickname || '—' }}</div>
                <div class="muted">@{{ row.username }}</div>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="角色" width="110" align="center">
          <template #default="{ row }">
            <el-tag :type="roleMeta(row.role).type">{{ roleMeta(row.role).text }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="150" align="center">
          <template #default="{ row }">
            <div class="status-cell">
              <!-- 受控开关：接口成功后才更新行数据，失败自动保持原状 -->
              <el-switch
                :model-value="row.status"
                :active-value="1"
                :inactive-value="0"
                :loading="statusUpdatingId === row.id"
                :disabled="statusUpdatingId === row.id"
                @change="(value) => handleToggleStatus(row, value)"
              />
              <span class="status-text" :class="{ 'is-disabled': row.status !== 1 }">
                {{ row.status === 1 ? '正常' : '禁用' }}
              </span>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="注册时间" width="180" />
        <el-table-column label="操作" width="110" align="center">
          <template #default="{ row }">
            <el-button
              text
              size="small"
              :loading="statusUpdatingId === row.id"
              @click="handleToggleStatus(row, row.status === 1 ? 0 : 1)"
            >
              {{ row.status === 1 ? '禁用' : '启用' }}
            </el-button>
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
import { ElMessage } from 'element-plus'
import { getAdminUsers, updateUserStatus } from '../../api/admin'
import '../../components/console/console.css'

const loading = ref(false)
const list = ref([])
const total = ref(0)
/** 正在提交状态变更的用户 id（用于行内 loading / 防重复点击） */
const statusUpdatingId = ref(null)

const query = reactive({
  keyword: '',
  role: '',
  status: '',
  page: 1,
  page_size: 10
})

/** 角色标签元信息：管理员用墨底，其余用浅灰块 */
const ROLE_META = {
  user: { text: '普通用户', type: 'info' },
  merchant: { text: '商家', type: 'info' },
  admin: { text: '管理员', type: 'primary' }
}

function roleMeta(role) {
  return ROLE_META[role] || { text: role || '未知', type: 'info' }
}

function cleanParam(value) {
  return value === '' || value === null || value === undefined ? undefined : value
}

/* ---------- 列表 ---------- */

async function load() {
  loading.value = true
  try {
    const data = await getAdminUsers({
      keyword: cleanParam(query.keyword.trim()),
      role: cleanParam(query.role),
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
  query.keyword = ''
  query.role = ''
  query.status = ''
  query.page = 1
  load()
}

/* ---------- 启用 / 禁用 ---------- */

async function handleToggleStatus(row, value) {
  if (statusUpdatingId.value === row.id || row.status === value) return
  statusUpdatingId.value = row.id
  try {
    await updateUserStatus(row.id, value)
    row.status = value
    ElMessage.success(value === 1 ? `已启用账号「${row.nickname || row.username}」` : `已禁用账号「${row.nickname || row.username}」`)
  } catch (error) {
    // 开关为受控模式（:model-value），失败后保持原状态，无需回退
    // 兜底提示：禁用自己时后端返回 409；若后端未附带 message，这里补充说明
    if (error.response?.status === 409 && !error.response?.data?.message) {
      ElMessage.warning('不能修改当前登录管理员账号的启用状态')
    }
  } finally {
    statusUpdatingId.value = null
  }
}

onMounted(load)
</script>

<style scoped>
.user-cell {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.user-meta {
  min-width: 0;
}

.user-nickname {
  font-weight: 600;
  color: var(--ef-ink);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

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

.status-text.is-disabled {
  color: var(--ef-ink-2);
  font-weight: 400;
}
</style>
