<template>
  <div class="page-container list-page">
    <!-- 页头：页名 + 真实计数 -->
    <header class="ef-sheet-head list-head">
      <div class="head-main">
        <p class="ef-eyebrow slash">Merchants</p>
        <h1 class="list-title">逛商家</h1>
      </div>
      <p v-if="badgeText" :key="badgeText" class="ef-field list-count" data-fx-load>{{ badgeText }}</p>
    </header>

    <p class="ef-lede ef-read list-lede">按分类筛选，或搜索商品 / 店名（试试搜「手机」），找到想去的店铺</p>

    <!-- 筛选区：类型（全部 / 商品 / 店铺）+ 关键词 + 分类 + 排序，全部与 URL query 双向同步 -->
    <section class="page-card filter-card">
      <div class="tabs-row">
        <div class="ef-seg" role="radiogroup" aria-label="搜索范围">
          <label>
            <input type="radio" name="merchant-scope" value="all" v-model="tab" @change="onTabChange('all')" />
            <span>全部</span>
          </label>
          <label>
            <input type="radio" name="merchant-scope" value="product" v-model="tab" @change="onTabChange('product')" />
            <span>商品</span>
          </label>
          <label>
            <input type="radio" name="merchant-scope" value="merchant" v-model="tab" @change="onTabChange('merchant')" />
            <span>店铺</span>
          </label>
        </div>
        <p class="ef-field tabs-hint">{{ tabHint }}</p>
      </div>

      <div class="filter-row">
        <div class="ef-search filter-keyword">
          <el-input
            v-model="keyword"
            aria-label="搜索"
            :placeholder="keywordPlaceholder"
            clearable
            @keyup.enter="onSearch"
            @clear="onSearch"
          />
        </div>

        <el-select v-model="categoryId" class="filter-category" placeholder="全部分类" clearable @change="onCategoryChange">
          <el-option v-for="cat in categories" :key="cat.id" :label="cat.name" :value="cat.id" />
        </el-select>

        <el-select v-if="tab !== 'all'" v-model="sort" class="filter-sort" @change="onSortChange">
          <el-option v-for="opt in sortOptions" :key="opt.value" :label="opt.label" :value="opt.value" />
        </el-select>

        <div class="filter-actions">
          <el-button type="primary" @click="onSearch">搜索</el-button>
          <el-button plain @click="resetFilters">重置</el-button>
        </div>
      </div>
    </section>

    <!-- 结果区 -->
    <div v-loading="loading" class="list-body">
      <!-- 全部：店铺 + 商品 双板块（各取前 8 条，可跳转对应标签查看全部） -->
      <template v-if="tab === 'all'">
        <template v-if="merchantList.length || productList.length">
          <section class="result-section">
            <h2 class="sec-head">
              <span class="ef-pair"><span class="ef-eyebrow">Shops</span><span>店铺</span></span>
              <span class="ef-field sec-count">{{ merchantTotal }} 家</span>
              <button v-if="merchantTotal" type="button" class="ef-btn small" @click="setTab('merchant')">查看全部店铺</button>
            </h2>
            <div v-if="merchantList.length" class="merchant-grid">
              <div v-for="(item, index) in merchantList" :key="item.id" class="cell ef-in-come" :style="{ '--i': index }">
                <MerchantCard :merchant="item" />
              </div>
            </div>
            <p v-else class="ef-empty">没有匹配的店铺，可切换到「商品」标签看看</p>
          </section>

          <section class="result-section">
            <h2 class="sec-head">
              <span class="ef-pair"><span class="ef-eyebrow">Products</span><span>商品</span></span>
              <span class="ef-field sec-count">{{ productTotal }} 件</span>
              <button v-if="productTotal" type="button" class="ef-btn small" @click="setTab('product')">查看全部商品</button>
            </h2>
            <div v-if="productList.length" class="product-grid">
              <div v-for="(item, index) in productList" :key="item.id" class="cell ef-in-come" :style="{ '--i': index }">
                <ProductCard :product="item" />
              </div>
            </div>
            <p v-else class="ef-empty">没有匹配的商品，可切换到「店铺」标签看看</p>
          </section>
        </template>
        <el-empty v-else-if="!loading" description="没有找到相关的店铺或商品">
          <el-button type="primary" plain @click="resetFilters">清空筛选条件</el-button>
        </el-empty>
      </template>

      <!-- 店铺：仅商家卡片 -->
      <template v-else-if="tab === 'merchant'">
        <div v-if="merchantList.length" class="merchant-grid">
          <div v-for="(item, index) in merchantList" :key="item.id" class="cell ef-in-come" :style="{ '--i': index }">
            <MerchantCard :merchant="item" />
          </div>
        </div>
        <el-empty v-else-if="!loading" description="没有找到符合条件的商家">
          <el-button type="primary" plain @click="resetFilters">清空筛选条件</el-button>
        </el-empty>
      </template>

      <!-- 商品：仅商品卡片，点击整卡跳转到所属店铺详情 -->
      <template v-else>
        <div v-if="productList.length" class="product-grid">
          <div v-for="(item, index) in productList" :key="item.id" class="cell ef-in-come" :style="{ '--i': index }">
            <ProductCard :product="item" />
          </div>
        </div>
        <el-empty v-else-if="!loading" description="没有找到符合条件的商品">
          <el-button type="primary" plain @click="resetFilters">清空筛选条件</el-button>
        </el-empty>
      </template>
    </div>

    <!-- 分页（商品 / 店铺标签各自分页，page_size=12；全部标签为双板块预览不分页） -->
    <div v-if="tab !== 'all' && pageTotal > 0" class="pager-wrap">
      <p class="ef-field pager-count">第 {{ page }} / {{ Math.ceil(pageTotal / PAGE_SIZE) }} 页</p>
      <el-pagination
        background
        layout="prev, pager, next, jumper"
        :total="pageTotal"
        :page-size="PAGE_SIZE"
        :current-page="page"
        hide-on-single-page
        @current-change="onPageChange"
      />
    </div>
  </div>
</template>

<!--
  搜索 / 列表页
  - 分类器：全部（店铺 + 商品双板块预览）/ 商品（仅商品卡，点击进入所属店铺）/ 店铺（仅商家卡）
  - 筛选条件（type / keyword / category_id / sort / page）全部映射到 URL query，
    刷新、前进后退、分享链接均能还原当前视图
  - 变更筛选或切换标签时重置页码到第 1 页，换页仅更新 page 参数
-->
<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { getCategories, getMerchants, getProducts } from '../../api/public'
import MerchantCard from '../../components/portal/MerchantCard.vue'
import ProductCard from '../../components/portal/ProductCard.vue'

const PAGE_SIZE = 12
/** 「全部」标签下每个板块预览的条数 */
const ALL_LIMIT = 8
const TAB_VALUES = ['all', 'product', 'merchant']
const MERCHANT_SORTS = ['default', 'rating', 'newest']
const PRODUCT_SORTS = ['default', 'price_asc', 'price_desc', 'newest']
const SORT_OPTIONS = {
  merchant: [
    { label: '热度优先', value: 'default' },
    { label: '评分优先', value: 'rating' },
    { label: '最新入驻', value: 'newest' }
  ],
  product: [
    { label: '综合排序', value: 'default' },
    { label: '价格从低到高', value: 'price_asc' },
    { label: '价格从高到低', value: 'price_desc' },
    { label: '最新上架', value: 'newest' }
  ]
}
const TAB_HINTS = {
  all: '同时展示匹配的店铺与商品，点击商品卡可直达所属店铺',
  product: '仅展示商品卡片，点击商品卡进入所属店铺',
  merchant: '仅展示店铺卡片，点击进入店铺详情'
}

const route = useRoute()
const router = useRouter()

const categories = ref([])

const tab = ref('all')
const keyword = ref('')
const categoryId = ref(null)
const sort = ref('default')
const page = ref(1)

const merchantList = ref([])
const merchantTotal = ref(0)
const productList = ref([])
const productTotal = ref(0)
const loading = ref(false)

// 请求序号：快速切换筛选时丢弃过期响应，避免旧数据覆盖新视图
let requestSeq = 0

const sortOptions = computed(() => SORT_OPTIONS[tab.value] || [])
const tabHint = computed(() => TAB_HINTS[tab.value] || '')

const keywordPlaceholder = computed(() => {
  if (tab.value === 'product') return '搜索商品，如「手机」「拿铁」'
  if (tab.value === 'merchant') return '搜索店铺，如「华为」「火锅」'
  return '搜索商品或店铺，如「手机」「奶茶」'
})

const badgeText = computed(() => {
  if (tab.value === 'merchant') return merchantTotal.value ? `共 ${merchantTotal.value} 家商家` : ''
  if (tab.value === 'product') return productTotal.value ? `共 ${productTotal.value} 件商品` : ''
  if (!merchantTotal.value && !productTotal.value) return ''
  return `共 ${merchantTotal.value} 家商家 / ${productTotal.value} 件商品`
})

const pageTotal = computed(() => (tab.value === 'product' ? productTotal.value : merchantTotal.value))

/** 从 URL query 还原筛选状态（非法值直接忽略回退默认） */
function syncFromQuery() {
  const query = route.query
  tab.value = TAB_VALUES.includes(query.type) ? query.type : 'all'
  keyword.value = typeof query.keyword === 'string' ? query.keyword : ''
  const category = Number(query.category_id)
  categoryId.value = Number.isInteger(category) && category > 0 ? category : null
  const allowedSorts = tab.value === 'product' ? PRODUCT_SORTS : MERCHANT_SORTS
  sort.value = tab.value !== 'all' && allowedSorts.includes(query.sort) ? query.sort : 'default'
  const current = Number(query.page)
  page.value = Number.isInteger(current) && current > 0 ? current : 1
}

/** 将筛选状态写回 URL（空值与默认值不携带，保持地址整洁） */
function pushQuery(overrides = {}) {
  const next = {
    type: tab.value,
    keyword: keyword.value.trim(),
    category_id: categoryId.value,
    sort: sort.value,
    page: page.value,
    ...overrides
  }
  const query = {}
  if (next.type && next.type !== 'all') query.type = next.type
  if (next.keyword) query.keyword = next.keyword
  if (next.category_id) query.category_id = next.category_id
  if (next.type !== 'all' && next.sort && next.sort !== 'default') query.sort = next.sort
  if (Number(next.page) > 1) query.page = String(next.page)
  // 重复导航（参数完全一致）时路由不会触发 watch，这里主动刷新一次数据
  router.push({ path: '/merchants', query }).then((failure) => {
    if (failure) fetchData()
  })
}

/** 拉取当前标签对应的数据 */
async function fetchData() {
  const seq = ++requestSeq
  loading.value = true
  const kw = keyword.value.trim()
  const cat = categoryId.value

  try {
    if (tab.value === 'product') {
      const params = { page: page.value, page_size: PAGE_SIZE, sort: sort.value }
      if (kw) params.keyword = kw
      if (cat) params.category_id = cat
      const data = await getProducts(params)
      if (seq !== requestSeq) return
      productList.value = data?.list || []
      productTotal.value = data?.total || 0
      merchantList.value = []
      merchantTotal.value = 0
      // 深链接页码越界（如手动输入 page=99）时回退到最后一页
      if (!productList.value.length && productTotal.value > 0) {
        const maxPage = Math.max(1, Math.ceil(productTotal.value / PAGE_SIZE))
        if (page.value > maxPage) pushQuery({ page: maxPage })
      }
    } else if (tab.value === 'merchant') {
      const params = { page: page.value, page_size: PAGE_SIZE, sort: sort.value }
      if (kw) params.keyword = kw
      if (cat) params.category_id = cat
      const data = await getMerchants(params)
      if (seq !== requestSeq) return
      merchantList.value = data?.list || []
      merchantTotal.value = data?.total || 0
      productList.value = []
      productTotal.value = 0
      if (!merchantList.value.length && merchantTotal.value > 0) {
        const maxPage = Math.max(1, Math.ceil(merchantTotal.value / PAGE_SIZE))
        if (page.value > maxPage) pushQuery({ page: maxPage })
      }
    } else {
      // 全部：同时拉取店铺与商品两个板块（无排序控件，统一按默认排序）
      const base = { page: 1, page_size: ALL_LIMIT }
      if (kw) base.keyword = kw
      if (cat) base.category_id = cat
      const [mData, pData] = await Promise.all([
        getMerchants({ ...base, sort: 'default' }),
        getProducts({ ...base, sort: 'default' })
      ])
      if (seq !== requestSeq) return
      merchantList.value = mData?.list || []
      merchantTotal.value = mData?.total || 0
      productList.value = pData?.list || []
      productTotal.value = pData?.total || 0
    }
  } catch (e) {
    // 统一错误提示由 http.js 处理，此处仅清空展示
    if (seq !== requestSeq) return
    if (tab.value === 'product') {
      productList.value = []
      productTotal.value = 0
    } else if (tab.value === 'merchant') {
      merchantList.value = []
      merchantTotal.value = 0
    } else {
      merchantList.value = []
      merchantTotal.value = 0
      productList.value = []
      productTotal.value = 0
    }
  } finally {
    if (seq === requestSeq) loading.value = false
  }
}

// URL query 变化（含首次进入、前进后退）都触发同步 + 请求
watch(
  () => route.query,
  () => {
    syncFromQuery()
    fetchData()
  },
  { immediate: true }
)

function onSearch() {
  pushQuery({ page: 1 })
}

function onCategoryChange() {
  pushQuery({ page: 1 })
}

function onSortChange() {
  pushQuery({ page: 1 })
}

function onTabChange(next) {
  sort.value = 'default'
  page.value = 1
  pushQuery({ type: next, page: 1, sort: 'default' })
}

/** 「查看全部店铺 / 商品」：切到对应标签并重置排序与页码 */
function setTab(next) {
  if (tab.value === next) return
  tab.value = next
  sort.value = 'default'
  page.value = 1
  pushQuery({ type: next, page: 1, sort: 'default' })
}

function onPageChange(nextPage) {
  pushQuery({ page: nextPage })
}

function resetFilters() {
  keyword.value = ''
  categoryId.value = null
  sort.value = 'default'
  page.value = 1
  tab.value = 'all'
  router.push({ path: '/merchants' })
}

onMounted(async () => {
  try {
    categories.value = (await getCategories()) || []
  } catch (e) {
    categories.value = []
  }
})
</script>

<style scoped>
.list-page {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.head-main {
  min-width: 0;
}

.list-title {
  margin: 0.2rem 0 0;
  font-size: clamp(1.5rem, 4vw, var(--ef-t-title));
  font-weight: 800;
  line-height: 1.25;
}

.list-count {
  margin: 0;
  white-space: nowrap;
}

.list-lede {
  margin: 0;
}

/* ———— 筛选区 ———— */
.filter-card {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.tabs-row {
  display: flex;
  align-items: center;
  gap: 0.5rem 1.25rem;
  flex-wrap: wrap;
}

.ef-seg {
  flex: none;
  min-width: min(100%, 18rem);
}

.tabs-hint {
  margin: 0;
  min-width: 0;
}

.filter-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
  padding-top: 1rem;
  border-top: 1px solid var(--ef-rule);
}

.filter-keyword {
  flex: 1 1 16rem;
  min-width: 0;
}

/* 套在 .ef-search 里的输入框：外框由 .ef-search 负责，这里去掉内层那一圈 */
.filter-keyword :deep(.el-input__wrapper),
.filter-keyword :deep(.el-input__wrapper.is-focus),
.filter-keyword :deep(.el-input.is-focus .el-input__wrapper) {
  box-shadow: none;
  background: none;
  padding: 0;
}

.filter-category {
  flex: 1 1 10rem;
  min-width: 0;
}

.filter-sort {
  flex: 1 1 9rem;
  min-width: 0;
}

.filter-actions {
  display: flex;
  gap: 0.5rem;
  margin-left: auto;
}

/* ———— 结果区 ———— */
.list-body {
  min-height: 15rem;
}

.result-section {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.result-section + .result-section {
  margin-top: 2.5rem;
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
}

.sec-count {
  margin-left: auto;
}

.merchant-grid,
.product-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 16rem), 1fr));
  gap: 1rem;
}

.cell {
  min-width: 0;
}

.result-section .ef-empty {
  margin: 0;
}

.pager-wrap {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-wrap: wrap;
  gap: 0.5rem 1.25rem;
  padding: 0.5rem 0 0.25rem;
}

.pager-count {
  margin: 0;
}

@media (max-width: 640px) {
  .ef-seg {
    width: 100%;
  }

  .filter-actions {
    width: 100%;
    margin-left: 0;
  }

  .filter-actions .el-button {
    flex: 1;
  }
}
</style>
