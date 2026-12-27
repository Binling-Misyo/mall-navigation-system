<!--
  MerchantComments.vue - 商家后台·评价回复
  功能：分页查看本店评价（可按未回复/已回复筛选），弹窗回复评价（≤300 字，可覆盖旧回复）。
  接口：#37 GET /api/merchant/comments、#38 POST /api/merchant/comments/{id}/reply
-->
<template>
  <div class="console-page">
    <!-- 页头 -->
    <header class="ef-head">
      <h1>评价回复<small>Reviews</small></h1>
      <p>及时回复顾客评价，让每一次光临都被认真对待</p>
    </header>

    <!-- 筛选条 -->
    <div class="console-toolbar">
      <el-radio-group v-model="query.replied" @change="handleFilterChange">
        <el-radio-button value="">全部</el-radio-button>
        <el-radio-button :value="0">未回复</el-radio-button>
        <el-radio-button :value="1">已回复</el-radio-button>
      </el-radio-group>
      <div class="toolbar-spacer"></div>
      <el-button :loading="loading" @click="load">
        <el-icon><Refresh /></el-icon><span>刷新</span>
      </el-button>
    </div>

    <section class="ef-panel">
      <h2>
        <span class="ef-pair"><span class="ef-eyebrow">Review List</span><span>评价列表</span></span>
        <small>共 {{ total }} 条评价</small>
      </h2>

      <el-table
        v-loading="loading"
        :data="list"
        class="console-table"
        empty-text="暂无评价，顾客评价后会出现在这里"
      >
        <el-table-column label="用户" width="170">
          <template #default="{ row }">
            <div class="user-cell">
              <el-avatar :size="28" :src="row.user?.avatar || ''">
                <el-icon><UserFilled /></el-icon>
              </el-avatar>
              <span class="user-name">{{ row.user?.nickname || '匿名用户' }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="星级" width="150">
          <template #default="{ row }">
            <el-rate :model-value="row.rating || 0" disabled size="small" />
          </template>
        </el-table-column>
        <el-table-column prop="content" label="评价内容" min-width="260" show-overflow-tooltip />
        <el-table-column prop="created_at" label="评价时间" width="170" />
        <el-table-column label="我的回复" min-width="240" show-overflow-tooltip>
          <template #default="{ row }">
            <template v-if="row.reply">
              <div class="reply-text">{{ row.reply }}</div>
              <div v-if="row.replied_at" class="ef-field">{{ row.replied_at }}</div>
            </template>
            <span v-else class="ef-state is-alert">未回复</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="120" fixed="right">
          <template #default="{ row }">
            <el-button text type="primary" size="small" @click="openReply(row)">
              {{ row.reply ? '修改回复' : '回复' }}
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

    <!-- 回复对话框 -->
    <el-dialog v-model="replyVisible" title="回复评价" width="560px" :close-on-click-modal="false">
      <!-- 原评价信息 -->
      <div v-if="currentComment" class="origin-comment">
        <div class="origin-head">
          <el-avatar :size="26" :src="currentComment.user?.avatar || ''">
            <el-icon><UserFilled /></el-icon>
          </el-avatar>
          <span class="origin-name">{{ currentComment.user?.nickname || '匿名用户' }}</span>
          <el-rate :model-value="currentComment.rating || 0" disabled size="small" />
          <span class="ef-field">{{ currentComment.created_at }}</span>
        </div>
        <div class="origin-content">{{ currentComment.content }}</div>
      </div>

      <el-input
        v-model="replyText"
        type="textarea"
        :rows="4"
        maxlength="300"
        show-word-limit
        placeholder="输入回复内容（300 字以内），例如：谢谢您的支持，欢迎再次光临～"
      />
      <div class="reply-tip muted">可多次回复，新回复会覆盖旧回复。</div>

      <template #footer>
        <el-button :disabled="replySaving" @click="replyVisible = false">取消</el-button>
        <el-button type="primary" :loading="replySaving" :disabled="submitDisabled" @click="submitReply">
          提交回复
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { getMerchantComments, replyComment } from '../../api/merchantConsole'
import '../../components/console/console.css'

const loading = ref(false)
const list = ref([])
const total = ref(0)
/** replied: '' 全部 / 0 未回复 / 1 已回复 */
const query = reactive({ page: 1, page_size: 10, replied: '' })

const replyVisible = ref(false)
const replySaving = ref(false)
const replyText = ref('')
const currentComment = ref(null)

/** 空内容或超长时禁用提交 */
const submitDisabled = computed(() => {
  const text = replyText.value.trim()
  return text.length === 0 || text.length > 300
})

/** 列表加载：仅在选中筛选时传 replied 参数 */
async function load() {
  loading.value = true
  try {
    const params = { page: query.page, page_size: query.page_size }
    if (query.replied !== '') params.replied = query.replied
    const data = await getMerchantComments(params)
    list.value = data.list || []
    total.value = data.total || 0
  } catch (error) {
    list.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}

function handleFilterChange() {
  query.page = 1
  load()
}

function handleSizeChange() {
  query.page = 1
  load()
}

/* ---------- 回复 ---------- */

function openReply(row) {
  currentComment.value = row
  replyText.value = row.reply || ''
  replyVisible.value = true
}

async function submitReply() {
  const text = replyText.value.trim()
  if (!text) {
    ElMessage.warning('请输入回复内容')
    return
  }
  if (text.length > 300) {
    ElMessage.warning('回复内容不能超过 300 字')
    return
  }
  replySaving.value = true
  try {
    await replyComment(currentComment.value.id, text)
    ElMessage.success(currentComment.value.reply ? '回复已更新' : '回复成功')
    replyVisible.value = false
    load()
  } catch (error) {
    // 错误提示已由 http.js 统一处理
  } finally {
    replySaving.value = false
  }
}

onMounted(load)
</script>

<style scoped>
.user-cell {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.user-name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.reply-text {
  color: var(--ef-ink);
  line-height: 1.5;
}

.origin-comment {
  background: var(--ef-paper);
  border: 1px solid var(--ef-rule);
  padding: 0.85rem 1rem;
  margin-bottom: 1rem;
}

.origin-head {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-wrap: wrap;
  margin-bottom: 0.6rem;
  padding-bottom: 0.6rem;
  border-bottom: 1px solid var(--ef-rule);
}

.origin-name {
  font-weight: 600;
  color: var(--ef-ink);
}

.origin-content {
  color: var(--ef-ink);
  line-height: 1.7;
  white-space: pre-wrap;
  word-break: break-word;
}

.reply-tip {
  margin-top: 0.5rem;
}
</style>
