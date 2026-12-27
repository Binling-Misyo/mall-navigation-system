<template>
  <div class="page-container home-page">
    <!-- ① Hero：品牌字标 + 标语 + 搜索 -->
    <section class="hero">
      <div class="ef-tri ef-in-sweep" aria-hidden="true"><i></i><i></i><i></i></div>
      <div class="hero-body">
        <div class="hero-text">
          <p class="ef-eyebrow slash">Starlight Mall · Smart Guide</p>
          <h1 class="hero-title ef-in-drive">逛商场，<span class="ef-marker">不迷路</span></h1>
          <p class="hero-subtitle ef-read">搜店铺、看楼层、找优惠，一键导航到店门口</p>
          <div class="hero-search">
            <div class="ef-search hero-keyword">
              <el-input
                v-model="keyword"
                aria-label="搜索商品或商家"
                placeholder="搜索商品或商家，如「奶茶」「茶百道」"
                clearable
                @keyup.enter="onSearch"
              />
            </div>
            <el-button type="primary" size="large" class="search-btn" @click="onSearch">
              <el-icon><Search /></el-icon>
              搜索
            </el-button>
          </div>
        </div>
        <p class="ef-wordmark hero-mark" aria-hidden="true">
          <span class="solid">Starlight</span>
          <span class="hollow">Mall</span>
        </p>
      </div>
    </section>

    <!-- ② 商场信息条（GET /api/settings/public） -->
    <section class="ef-panel mall-bar">
      <div class="mall-main">
        <p class="ef-eyebrow slash">Mall</p>
        <p class="mall-name">
          <el-icon><Shop /></el-icon>
          <span>{{ settings.mall_name || '星光购物中心' }}</span>
        </p>
        <p class="mall-address ef-field">
          <el-icon><Position /></el-icon>
          <span>{{ settings.mall_address || '地址信息维护中' }}</span>
        </p>
      </div>
      <router-link to="/merchants" class="ef-btn small mall-link">
        全部商家
        <el-icon><ArrowRight /></el-icon>
      </router-link>
    </section>

    <!-- ③ 分类快捷入口（GET /api/categories） -->
    <section v-loading="categoryLoading" class="home-sec">
      <h2 class="sec-head">
        <span class="ef-pair"><span class="ef-eyebrow">Categories</span><span>分类逛店</span></span>
        <span v-if="categories.length" class="ef-field sec-count">{{ categories.length }} 个分类</span>
      </h2>
      <div v-if="categories.length" class="category-grid">
        <button
          v-for="(cat, index) in categories"
          :key="cat.id"
          type="button"
          class="category-item ef-in-come"
          :style="{ '--i': Math.min(index, 10) }"
          @click="goCategory(cat.id)"
        >
          <span class="category-no ef-field">No.{{ String(index + 1).padStart(2, '0') }}</span>
          <el-icon class="category-arrow"><ArrowRight /></el-icon>
          <span class="category-name">{{ cat.name }}</span>
          <span v-if="cat.merchant_count" class="category-count ef-field">{{ cat.merchant_count }} 家</span>
        </button>
      </div>
      <p v-else-if="!categoryLoading" class="ef-empty">分类整理中，敬请期待</p>
    </section>

    <!-- ④ 热门商家（GET /api/merchants?sort=default&page_size=8） -->
    <section v-loading="merchantLoading" class="home-sec">
      <h2 class="sec-head">
        <span class="ef-pair"><span class="ef-eyebrow">Popular</span><span>热门人气商家</span></span>
        <span v-if="hotMerchants.length" class="ef-field sec-count">{{ hotMerchants.length }} 家</span>
        <router-link to="/merchants" class="ef-btn small sec-more">
          查看全部
          <el-icon><ArrowRight /></el-icon>
        </router-link>
      </h2>
      <div v-if="hotMerchants.length" class="merchant-grid">
        <div
          v-for="(item, index) in hotMerchants"
          :key="item.id"
          class="cell ef-in-come"
          :style="{ '--i': Math.min(index, 6) }"
        >
          <MerchantCard :merchant="item" />
        </div>
      </div>
      <p v-else-if="!merchantLoading" class="ef-empty">暂无商家数据</p>
    </section>

    <!-- ⑤ 公告栏（GET /api/notices，点击弹窗看详情） -->
    <section class="ef-panel notice-panel">
      <h2 class="notice-head">
        <span class="ef-pair"><span class="ef-eyebrow">Notices</span><span>商场公告</span></span>
        <span v-if="notices.length" class="ef-field">{{ notices.length }} 条</span>
      </h2>
      <ul v-if="notices.length" class="ef-rows notice-list">
        <li v-for="notice in notices" :key="notice.id">
          <button type="button" class="notice-btn" @click="openNotice(notice.id)">
            <span class="notice-title">
              <span class="notice-text" :title="notice.title">{{ notice.title }}</span>
            </span>
            <span class="notice-date ef-field">{{ formatDateTime(notice.created_at) }}</span>
          </button>
        </li>
      </ul>
      <p v-else class="ef-empty notice-empty">暂无公告</p>
    </section>

    <!-- 公告详情弹窗 -->
    <el-dialog v-model="noticeVisible" :title="noticeDetail?.title || '公告详情'" width="640px" class="notice-dialog">
      <div v-loading="noticeLoading" class="notice-body">
        <p v-if="noticeDetail" class="notice-meta ef-field">
          发布时间：{{ formatDateTime(noticeDetail.created_at, true) }}
        </p>
        <p class="ef-prose notice-content">{{ noticeDetail?.content || '' }}</p>
      </div>
      <template #footer>
        <el-button type="primary" @click="noticeVisible = false">知道了</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<!--
  首页
  模块：Hero 搜索横幅 / 商场信息条 / 分类快捷入口 / 热门商家 / 公告栏
  数据来源均为公开接口；各模块独立加载与降级，单个接口失败不影响其他模块
-->
<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { getCategories, getMerchants, getNoticeDetail, getNotices, getPublicSettings } from '../../api/public'
import MerchantCard from '../../components/portal/MerchantCard.vue'
import { formatDateTime } from '../../components/portal/format'

const router = useRouter()

// ———— Hero 搜索 ————
const keyword = ref('')

function onSearch() {
  const text = keyword.value.trim()
  router.push({ path: '/merchants', query: text ? { keyword: text } : {} })
}

// ———— 商场信息 ————
const settings = ref({})

async function loadSettings() {
  try {
    settings.value = (await getPublicSettings()) || {}
  } catch (e) {
    /* 错误提示由 http.js 统一处理，此处静默降级为默认文案 */
  }
}

// ———— 分类 ————
const categories = ref([])
const categoryLoading = ref(false)

async function loadCategories() {
  categoryLoading.value = true
  try {
    categories.value = (await getCategories()) || []
  } catch (e) {
    categories.value = []
  } finally {
    categoryLoading.value = false
  }
}

function goCategory(categoryId) {
  router.push({ path: '/merchants', query: { category_id: categoryId } })
}

// ———— 热门商家 ————
const hotMerchants = ref([])
const merchantLoading = ref(false)

async function loadHotMerchants() {
  merchantLoading.value = true
  try {
    // sort=default 即按热度（收藏数）排序；首页取 8 家
    const data = await getMerchants({ sort: 'default', page: 1, page_size: 8 })
    hotMerchants.value = data?.list || []
  } catch (e) {
    hotMerchants.value = []
  } finally {
    merchantLoading.value = false
  }
}

// ———— 公告栏 ————
const notices = ref([])
const noticeVisible = ref(false)
const noticeLoading = ref(false)
const noticeDetail = ref(null)

async function loadNotices() {
  try {
    // 首页只展示最近 6 条公告，按时间倒序由后端保证
    const data = await getNotices({ page: 1, page_size: 6 })
    notices.value = data?.list || []
  } catch (e) {
    notices.value = []
  }
}

async function openNotice(id) {
  noticeVisible.value = true
  noticeLoading.value = true
  noticeDetail.value = null
  try {
    noticeDetail.value = await getNoticeDetail(id)
  } catch (e) {
    noticeVisible.value = false
  } finally {
    noticeLoading.value = false
  }
}

onMounted(() => {
  // 各模块并行加载，互不阻塞
  loadSettings()
  loadCategories()
  loadHotMerchants()
  loadNotices()
})
</script>

<style scoped>
.home-page {
  display: flex;
  flex-direction: column;
  gap: 2rem;
}

/* ———— Hero ———— */
.hero {
  position: relative;
  overflow: hidden;
  background: var(--ef-panel);
  border: 1px solid var(--ef-rule);
}

.hero-body {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: end;
  gap: 2rem;
  padding: clamp(1.5rem, 3.5vw, 2.75rem) clamp(1.25rem, 3.5vw, 2.75rem) clamp(1.75rem, 3.5vw, 2.75rem);
}

.hero-text {
  min-width: 0;
}

.hero-title {
  margin: 0.6rem 0 0;
  font-size: clamp(2.1rem, 5vw, 3.6rem);
  font-weight: 800;
  line-height: 1.12;
  letter-spacing: 0.01em;
  color: var(--ef-ink);
}

.hero-title .ef-marker {
  white-space: nowrap;
}

.hero-subtitle {
  margin: 0.9rem 0 0;
  font-size: var(--ef-t-body);
  line-height: 1.7;
  color: var(--ef-ink-2);
}

.hero-search {
  display: flex;
  align-items: stretch;
  gap: 0.6rem;
  max-width: 36rem;
  margin-top: 1.5rem;
}

.hero-keyword {
  flex: 1;
  min-width: 0;
}

/* 外框由 .ef-search 负责，去掉 el-input 内层那一圈 */
.hero-keyword :deep(.el-input__wrapper),
.hero-keyword :deep(.el-input__wrapper.is-focus),
.hero-keyword :deep(.el-input.is-focus .el-input__wrapper) {
  box-shadow: none;
  background: none;
  padding: 0;
}

.search-btn {
  flex: none;
}

.hero-mark {
  --ef-wordmark: clamp(2.5rem, 5.5vw, 4.75rem);
  align-items: flex-end;
  justify-self: end;
  padding-bottom: 0.2rem;
  pointer-events: none;
  user-select: none;
}

/* ———— 商场信息条 ———— */
.mall-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.9rem 1.5rem;
  padding: 1rem 1.15rem;
}

.mall-main {
  min-width: 0;
}

.mall-name {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  margin: 0.3rem 0 0;
  font-size: 1.1rem;
  font-weight: 800;
  color: var(--ef-ink);
}

.mall-name .el-icon {
  flex: none;
  color: var(--ef-ink-2);
}

.mall-address {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  margin: 0.25rem 0 0;
  min-width: 0;
}

.mall-address .el-icon {
  flex: none;
}

.mall-address span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.mall-link {
  flex: none;
}

/* ———— 通用板块头 ———— */
.home-sec {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  min-height: 6rem;
}

.sec-head {
  display: flex;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 0.25rem 1rem;
  margin: 0;
  padding-bottom: 0.5rem;
  border-bottom: 1px solid var(--ef-ink);
  font-size: var(--ef-t-h2);
  font-weight: 700;
}

.sec-head .ef-pair > :last-child {
  font-size: var(--ef-t-h2);
}

.sec-count {
  margin-left: auto;
}

.sec-head > .sec-more {
  margin-left: auto;
}

.sec-head .sec-count + .sec-more {
  margin-left: 0.25rem;
}

/* ———— 分类 ———— */
.category-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 11rem), 1fr));
  gap: 0.75rem;
}

/* 一块板色底，右下切角；悬停左侧落下一条当前位置色条 */
.category-item {
  --cat-cut: calc(0.75rem * var(--ef-cut-k));
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: center;
  gap: 0.3rem 0.5rem;
  padding: 0.8rem 0.9rem 0.85rem 1rem;
  border: 0;
  background: linear-gradient(-45deg, transparent calc(var(--cat-cut) - 0.5px), var(--ef-panel) var(--cat-cut));
  color: var(--ef-ink);
  font-family: var(--ef-font-ui);
  text-align: left;
  cursor: pointer;
  transition: transform 0.1s;
}

.category-item::before {
  content: '';
  position: absolute;
  inset: 0 auto 0 0;
  width: 4px;
  background: var(--ef-trace);
  transform: scaleY(0);
  transform-origin: top;
  transition: transform 0.2s var(--ef-snap);
}

.category-item:hover::before,
.category-item:focus-visible::before {
  transform: none;
}

.category-item:active {
  transform: translateY(1px) scale(0.99);
}

.category-no {
  grid-column: 1;
  color: var(--ef-ink-2);
}

.category-arrow {
  grid-column: 2;
  color: var(--ef-ink-2);
  transition: transform 0.2s var(--ef-snap);
}

.category-item:hover .category-arrow {
  color: var(--ef-ink);
  transform: translateX(3px);
}

.category-name {
  grid-column: 1 / -1;
  font-size: 1.05rem;
  font-weight: 800;
  line-height: 1.35;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.category-count {
  grid-column: 1 / -1;
}

.category-item:hover {
  background: linear-gradient(-45deg, transparent calc(var(--cat-cut) - 0.5px), var(--ef-chip) var(--cat-cut));
}

/* ———— 热门商家 ———— */
.merchant-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 16rem), 1fr));
  gap: 1rem;
}

.cell {
  min-width: 0;
}

/* ———— 公告 ———— */
.notice-panel {
  padding-bottom: 0.25rem;
}

.notice-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
  margin: 0 0 0.75rem;
  padding-bottom: 0.6rem;
  border-bottom: 1px solid var(--ef-rule);
  font-size: var(--ef-t-h2);
  font-weight: 700;
}

.notice-head .ef-pair > :last-child {
  font-size: var(--ef-t-h2);
}

.notice-list {
  margin-bottom: 0;
  border-top: 0;
}

.notice-btn {
  grid-column: 1 / -1;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  width: 100%;
  padding: 0;
  border: 0;
  background: none;
  color: inherit;
  font: inherit;
  text-align: left;
  cursor: pointer;
}

.notice-title {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  min-width: 0;
  font-weight: 600;
}

.notice-title::before {
  content: '';
  flex: none;
  width: 0.45rem;
  height: 0.45rem;
  background: var(--ef-signal);
  border: 1px solid var(--ef-ink);
}

.notice-text {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.notice-date {
  flex: none;
  white-space: nowrap;
}

.notice-empty {
  margin: 0.25rem 0 0.75rem;
}

.notice-body {
  min-height: 5rem;
}

.notice-meta {
  margin: 0 0 0.85rem;
}

.notice-content {
  max-width: none;
  margin: 0;
  white-space: pre-wrap;
  word-break: break-word;
  color: var(--ef-ink);
}

/* ———— 响应式 ———— */
@media (max-width: 960px) {
  .hero-mark {
    display: none;
  }

  .hero-body {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (max-width: 560px) {
  .hero-search {
    flex-direction: column;
  }

  .search-btn {
    width: 100%;
  }

  .sec-head .sec-count {
    margin-left: 0;
  }

  .sec-head .sec-count + .sec-more {
    margin-left: auto;
  }

  .notice-btn {
    align-items: flex-start;
    flex-direction: column;
    gap: 0.25rem;
  }

  .notice-title {
    width: 100%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .category-item,
  .category-arrow {
    transition: none;
  }
}
</style>