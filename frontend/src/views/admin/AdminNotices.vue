<!--
  AdminNotices.vue - 管理后台·公告管理
  功能：公告分页表格 + 新增 / 编辑对话框（标题、内容、状态开关）+ 删除确认。
  接口：#54–#57（/api/admin/notices）；前台仅展示 status=1 的公告。
-->
<template>
  <div class="console-page">
    <!-- 页头 -->
    <header class="ef-head">
      <h1>公告管理<small>Notices</small></h1>
      <p>公告展示在前台首页；隐藏的公告不会对顾客可见</p>
    </header>

    <section class="ef-panel">
      <h2>
        <span class="ef-pair"><span class="ef-eyebrow">Notices</span><span>公告列表</span></span>
      </h2>

      <div class="console-toolbar">
        <span class="muted">共 {{ total }} 条公告</span>
        <div class="toolbar-spacer"></div>
        <el-button :loading="loading" @click="load">
          <el-icon><Refresh /></el-icon><span>刷新</span>
        </el-button>
        <el-button type="primary" @click="openCreate">
          <el-icon><Plus /></el-icon><span>新增公告</span>
        </el-button>
      </div>

      <el-table v-loading="loading" :data="list" class="console-table" empty-text="暂无公告，点击右上角新增">
        <el-table-column prop="id" label="ID" width="70" />
        <el-table-column prop="title" label="标题" min-width="180" show-overflow-tooltip />
        <el-table-column prop="content" label="内容" min-width="260" show-overflow-tooltip />
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <span class="ef-state" :class="{ 'is-draft': row.status !== 1 }">
              {{ row.status === 1 ? '显示中' : '已隐藏' }}
            </span>
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="创建时间" width="170" />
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
      :title="dialog.isEdit ? '编辑公告' : '新增公告'"
      width="600px"
      :close-on-click-modal="false"
    >
      <el-form ref="dialogFormRef" :model="dialog.form" :rules="dialogRules" label-width="72px">
        <el-form-item label="标题" prop="title">
          <el-input v-model="dialog.form.title" maxlength="100" show-word-limit placeholder="公告标题（100 字以内）" />
        </el-form-item>
        <el-form-item label="内容" prop="content">
          <el-input
            v-model="dialog.form.content"
            type="textarea"
            :rows="5"
            placeholder="公告内容（以纯文本展示）"
          />
        </el-form-item>
        <el-form-item label="状态">
          <el-switch
            v-model="dialog.form.status"
            :active-value="1"
            :inactive-value="0"
            active-text="显示"
            inactive-text="隐藏"
          />
        </el-form-item>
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
import { createNotice, deleteNotice, getAdminNotices, updateNotice } from '../../api/admin'
import '../../components/console/console.css'

const loading = ref(false)
const list = ref([])
const total = ref(0)
const query = reactive({ page: 1, page_size: 10 })
const dialogFormRef = ref(null)

const dialog = reactive({
  visible: false,
  isEdit: false,
  id: null,
  saving: false,
  form: { title: '', content: '', status: 1 }
})

const dialogRules = {
  title: [
    { required: true, message: '请输入公告标题', trigger: 'blur' },
    { max: 100, message: '标题不超过 100 字', trigger: 'blur' }
  ],
  content: [{ required: true, message: '请输入公告内容', trigger: 'blur' }]
}

/* ---------- 列表 ---------- */

async function load() {
  loading.value = true
  try {
    const data = await getAdminNotices({ page: query.page, page_size: query.page_size })
    list.value = data.list || []
    total.value = data.total || 0
  } catch (error) {
    list.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}

function handleSizeChange() {
  query.page = 1
  load()
}

/* ---------- 新增 / 编辑 ---------- */

function openCreate() {
  dialog.isEdit = false
  dialog.id = null
  dialog.form.title = ''
  dialog.form.content = ''
  dialog.form.status = 1
  dialog.visible = true
  nextTick(() => dialogFormRef.value?.clearValidate())
}

function openEdit(row) {
  dialog.isEdit = true
  dialog.id = row.id
  dialog.form.title = row.title || ''
  dialog.form.content = row.content || ''
  dialog.form.status = row.status ?? 1
  dialog.visible = true
  nextTick(() => dialogFormRef.value?.clearValidate())
}

async function submitDialog() {
  const valid = await dialogFormRef.value?.validate().catch(() => false)
  if (!valid) return
  dialog.saving = true
  const payload = {
    title: dialog.form.title.trim(),
    content: dialog.form.content,
    status: dialog.form.status
  }
  try {
    if (dialog.isEdit) {
      await updateNotice(dialog.id, payload)
      ElMessage.success('公告已更新')
    } else {
      await createNotice(payload)
      ElMessage.success('公告已新增')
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
    await ElMessageBox.confirm(`确定删除公告「${row.title}」吗？删除后不可恢复。`, '删除公告', {
      type: 'warning',
      confirmButtonText: '确认删除',
      cancelButtonText: '取消'
    })
  } catch (error) {
    return
  }
  try {
    await deleteNotice(row.id)
    ElMessage.success('公告已删除')
    if (list.value.length === 1 && query.page > 1) query.page -= 1
    load()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  }
}

onMounted(load)
</script>
