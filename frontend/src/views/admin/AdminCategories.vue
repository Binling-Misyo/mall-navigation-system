<!--
  AdminCategories.vue - 管理后台·分类管理
  功能：分类分页表格 + 新增 / 编辑对话框（名称、图标标识、排序）+ 删除确认（被商家占用时后端 409）。
  接口：#47–#50（/api/admin/categories）
-->
<template>
  <div class="console-page">
    <!-- 页头 -->
    <header class="ef-head">
      <h1>分类管理<small>Categories</small></h1>
      <p>分类用于前台商家筛选；存在商家的分类不可删除</p>
    </header>

    <section class="ef-panel">
      <h2>
        <span class="ef-pair"><span class="ef-eyebrow">Categories</span><span>分类列表</span></span>
      </h2>

      <div class="console-toolbar">
        <span class="muted">共 {{ total }} 个分类</span>
        <div class="toolbar-spacer"></div>
        <el-button :loading="loading" @click="load">
          <el-icon><Refresh /></el-icon><span>刷新</span>
        </el-button>
        <el-button type="primary" @click="openCreate">
          <el-icon><Plus /></el-icon><span>新增分类</span>
        </el-button>
      </div>

      <el-table v-loading="loading" :data="list" class="console-table" empty-text="暂无分类">
        <el-table-column prop="sort" label="排序" width="80" align="center" />
        <el-table-column prop="name" label="分类名称" min-width="140">
          <template #default="{ row }">
            <span class="category-name">{{ row.name }}</span>
          </template>
        </el-table-column>
        <el-table-column label="图标标识" width="140">
          <template #default="{ row }">
            <code v-if="row.icon" class="icon-code">{{ row.icon }}</code>
            <span v-else class="muted">—</span>
          </template>
        </el-table-column>
        <el-table-column label="商家数" width="110" align="center">
          <template #default="{ row }">
            <span class="ef-field">{{ row.merchant_count ?? 0 }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="创建时间" width="180" />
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
      :title="dialog.isEdit ? '编辑分类' : '新增分类'"
      width="480px"
      :close-on-click-modal="false"
    >
      <el-form ref="dialogFormRef" :model="dialog.form" :rules="dialogRules" label-width="88px">
        <el-form-item label="分类名称" prop="name">
          <el-input v-model="dialog.form.name" maxlength="20" show-word-limit placeholder="如：餐饮美食" />
        </el-form-item>
        <el-form-item label="图标标识" prop="icon">
          <el-input v-model="dialog.form.icon" maxlength="50" placeholder="选填，如 food / drink / clothes" />
          <div class="muted form-hint">图标标识供前台映射图标使用，可留空</div>
        </el-form-item>
        <el-form-item label="排序" prop="sort">
          <el-input-number v-model="dialog.form.sort" :min="0" :max="9999" controls-position="right" />
          <div class="muted form-hint">数字越小越靠前</div>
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
import {
  createCategory,
  deleteCategory,
  getAdminCategories,
  updateCategory
} from '../../api/admin'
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
  form: { name: '', icon: '', sort: 0 }
})

const dialogRules = {
  name: [
    { required: true, message: '请输入分类名称', trigger: 'blur' },
    { max: 20, message: '名称不超过 20 字', trigger: 'blur' }
  ],
  icon: [{ max: 50, message: '图标标识不超过 50 字', trigger: 'blur' }]
}

/* ---------- 列表 ---------- */

async function load() {
  loading.value = true
  try {
    const data = await getAdminCategories({ page: query.page, page_size: query.page_size })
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
  dialog.form.name = ''
  dialog.form.icon = ''
  dialog.form.sort = 0
  dialog.visible = true
  nextTick(() => dialogFormRef.value?.clearValidate())
}

function openEdit(row) {
  dialog.isEdit = true
  dialog.id = row.id
  dialog.form.name = row.name || ''
  dialog.form.icon = row.icon || ''
  dialog.form.sort = row.sort ?? 0
  dialog.visible = true
  nextTick(() => dialogFormRef.value?.clearValidate())
}

async function submitDialog() {
  const valid = await dialogFormRef.value?.validate().catch(() => false)
  if (!valid) return
  dialog.saving = true
  const payload = {
    name: dialog.form.name.trim(),
    icon: dialog.form.icon.trim(),
    sort: dialog.form.sort ?? 0
  }
  try {
    if (dialog.isEdit) {
      await updateCategory(dialog.id, payload)
      ElMessage.success('分类已更新')
    } else {
      await createCategory(payload)
      ElMessage.success('分类已新增')
    }
    dialog.visible = false
    load()
  } catch (error) {
    // 错误提示已由 http.js 统一处理（如名称重复 409）
  } finally {
    dialog.saving = false
  }
}

/* ---------- 删除 ---------- */

async function handleDelete(row) {
  try {
    await ElMessageBox.confirm(
      `确定删除分类「${row.name}」吗？若该分类下仍有商家，删除将被拒绝。`,
      '删除分类',
      { type: 'warning', confirmButtonText: '确认删除', cancelButtonText: '取消' }
    )
  } catch (error) {
    return
  }
  try {
    await deleteCategory(row.id)
    ElMessage.success('分类已删除')
    if (list.value.length === 1 && query.page > 1) query.page -= 1
    load()
  } catch (error) {
    // 分类被占用时后端返回 409，提示已由 http.js 统一处理
  }
}

onMounted(load)
</script>

<style scoped>
.category-name {
  font-weight: 600;
  color: var(--ef-ink);
}

/* 图标标识是代码：等宽字体 + 1px 细框，不上色 */
.icon-code {
  padding: 0.05rem 0.4rem;
  border: 1px solid var(--ef-rule);
  background: var(--ef-paper);
  color: var(--ef-ink-2);
  font-family: var(--ef-font-mono);
  font-size: var(--ef-t-field);
}

.form-hint {
  width: 100%;
  margin-top: 2px;
}
</style>
