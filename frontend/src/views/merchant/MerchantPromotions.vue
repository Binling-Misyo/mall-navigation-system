<!--
  MerchantPromotions.vue - 商家后台·优惠管理
  功能：优惠分页列表 + 新增 / 编辑对话框（标题、内容、起止日期、上架状态）+ 删除确认。
  接口：#33–#36（GET/POST/PUT/DELETE /api/merchant/promotions）
-->
<template>
  <div class="console-page">
    <!-- 页头 -->
    <header class="ef-head">
      <h1>优惠管理<small>Offers</small></h1>
      <p>上架且在有效期内的优惠会展示在前台商家详情页</p>
    </header>

    <!-- 操作条：主操作放最右 -->
    <div class="console-toolbar">
      <el-button :loading="loading" @click="load">
        <el-icon><Refresh /></el-icon><span>刷新</span>
      </el-button>
      <div class="toolbar-spacer"></div>
      <el-button type="primary" @click="openCreate">
        <el-icon><Plus /></el-icon><span>新增优惠</span>
      </el-button>
    </div>

    <section class="ef-panel">
      <h2>
        <span class="ef-pair"><span class="ef-eyebrow">Offer List</span><span>优惠列表</span></span>
        <small>共 {{ total }} 条优惠</small>
      </h2>

      <el-table
        v-loading="loading"
        :data="list"
        class="console-table"
        empty-text="暂无优惠，点击右上角「新增优惠」创建第一条吧"
      >
        <el-table-column prop="title" label="优惠标题" min-width="160" show-overflow-tooltip />
        <el-table-column prop="content" label="优惠内容" min-width="240" show-overflow-tooltip />
        <el-table-column label="有效期" min-width="200">
          <template #default="{ row }">
            <span class="ef-field">{{ validityText(row) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="96" align="center">
          <template #default="{ row }">
            <span class="ef-state" :class="row.status === 1 ? '' : 'is-hidden'">
              {{ row.status === 1 ? '上架' : '下架' }}
            </span>
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="创建时间" width="170" />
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
      :title="dialog.isEdit ? '编辑优惠' : '新增优惠'"
      width="580px"
      :close-on-click-modal="false"
    >
      <el-form ref="dialogFormRef" :model="dialog.form" :rules="dialogRules" label-width="88px">
        <el-form-item label="优惠标题" prop="title">
          <el-input v-model="dialog.form.title" maxlength="50" show-word-limit placeholder="如：第二杯半价" />
        </el-form-item>
        <el-form-item label="优惠内容" prop="content">
          <el-input
            v-model="dialog.form.content"
            type="textarea"
            :rows="3"
            maxlength="300"
            show-word-limit
            placeholder="描述优惠规则、参与方式等（300 字以内）"
          />
        </el-form-item>
        <el-form-item label="开始日期" prop="start_at">
          <el-date-picker
            v-model="dialog.form.start_at"
            type="date"
            value-format="YYYY-MM-DD"
            placeholder="选填，不填视为长期有效"
            style="width: 100%"
          />
        </el-form-item>
        <el-form-item label="结束日期" prop="end_at">
          <el-date-picker
            v-model="dialog.form.end_at"
            type="date"
            value-format="YYYY-MM-DD"
            placeholder="选填，不填视为长期有效"
            style="width: 100%"
          />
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
  createPromotion,
  deletePromotion,
  getPromotions,
  updatePromotion
} from '../../api/merchantConsole'
import '../../components/console/console.css'

const loading = ref(false)
const list = ref([])
const total = ref(0)
const query = reactive({ page: 1, page_size: 10 })

const dialogFormRef = ref(null)

/** 对话框状态：visible 显隐 / isEdit 新增或编辑 / id 编辑目标 */
const dialog = reactive({
  visible: false,
  isEdit: false,
  id: null,
  saving: false,
  form: {
    title: '',
    content: '',
    start_at: '',
    end_at: '',
    status: 1
  }
})

/** 结束日期不得早于开始日期 */
function validateEndDate(rule, value, callback) {
  if (value && dialog.form.start_at && value < dialog.form.start_at) {
    callback(new Error('结束日期不能早于开始日期'))
    return
  }
  callback()
}

const dialogRules = {
  title: [
    { required: true, message: '请输入优惠标题', trigger: 'blur' },
    { max: 50, message: '标题不超过 50 字', trigger: 'blur' }
  ],
  content: [
    { required: true, message: '请输入优惠内容', trigger: 'blur' },
    { max: 300, message: '内容不超过 300 字', trigger: 'blur' }
  ],
  end_at: [{ validator: validateEndDate, trigger: 'change' }]
}

/** 有效期展示文案（未填日期视为长期有效） */
function validityText(row) {
  const start = row.start_at || ''
  const end = row.end_at || ''
  if (!start && !end) return '长期有效'
  if (start && !end) return `${start} 起，长期有效`
  if (!start && end) return `至 ${end}`
  return `${start} 至 ${end}`
}

/* ---------- 列表 ---------- */

async function load() {
  loading.value = true
  try {
    const data = await getPromotions({ page: query.page, page_size: query.page_size })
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
  dialog.form.start_at = ''
  dialog.form.end_at = ''
  dialog.form.status = 1
  dialog.visible = true
  nextTick(() => dialogFormRef.value?.clearValidate())
}

function openEdit(row) {
  dialog.isEdit = true
  dialog.id = row.id
  dialog.form.title = row.title || ''
  dialog.form.content = row.content || ''
  // 接口可能返回带时间的日期字符串，这里统一裁剪为 YYYY-MM-DD
  dialog.form.start_at = row.start_at ? String(row.start_at).slice(0, 10) : ''
  dialog.form.end_at = row.end_at ? String(row.end_at).slice(0, 10) : ''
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
    content: dialog.form.content.trim(),
    start_at: dialog.form.start_at || null,
    end_at: dialog.form.end_at || null,
    status: dialog.form.status
  }
  try {
    if (dialog.isEdit) {
      await updatePromotion(dialog.id, payload)
      ElMessage.success('优惠已更新')
    } else {
      await createPromotion(payload)
      ElMessage.success('优惠已新增')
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
    await ElMessageBox.confirm(`确定删除优惠「${row.title}」吗？删除后不可恢复。`, '删除优惠', {
      type: 'warning',
      confirmButtonText: '确认删除',
      cancelButtonText: '取消'
    })
  } catch (error) {
    return
  }
  try {
    await deletePromotion(row.id)
    ElMessage.success('优惠已删除')
    // 若当前页删空则回退一页
    if (list.value.length === 1 && query.page > 1) query.page -= 1
    load()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  }
}

onMounted(load)
</script>
