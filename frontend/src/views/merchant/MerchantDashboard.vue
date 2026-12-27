<!--
  MerchantDashboard.vue - 商家后台·店铺概览
  数据来源：
  - GET /api/merchant/shop  → 店铺信息与审核状态
  - GET /api/merchant/stats → 收藏/评价/未回复/评分/优惠/图片统计 + 近 7 天评价趋势
-->
<template>
  <div class="console-page" v-loading="loading">
    <!-- 页头 -->
    <header class="ef-head">
      <h1>店铺概览<small>Overview</small></h1>
      <p>
        {{ shop ? `欢迎回来，「${shop.name}」经营数据一目了然` : '先把店铺资料补齐，顾客才能在前台找到你' }}
      </p>
    </header>

    <!-- 操作条：次要操作在左，主操作在最右 -->
    <div class="console-toolbar">
      <el-button @click="load">
        <el-icon><Refresh /></el-icon><span>刷新数据</span>
      </el-button>
      <div class="toolbar-spacer"></div>
      <el-button type="primary" plain @click="router.push('/merchant-console/shop')">
        <el-icon><Shop /></el-icon><span>店铺管理</span>
      </el-button>
    </div>

    <!-- 审核状态提醒条 -->
    <AuditStatusAlert :shop="shop" />

    <!-- 统计：两块看板并排，各三个真实大数字 -->
    <div class="fig-panels">
      <section class="ef-panel ef-in-power" style="--i: 0">
        <h2>
          <span class="ef-pair"><span class="ef-eyebrow">Stats</span><span>统计</span></span>
        </h2>
        <div class="ef-figs">
          <div v-for="fig in countFigures" :key="fig.label" :class="{ 'is-alert': fig.alert }">
            <b data-fx-load>{{ fig.value }}</b>
            <span>{{ fig.label }}</span>
          </div>
        </div>
      </section>

      <section class="ef-panel ef-in-power" style="--i: 1">
        <h2>
          <span class="ef-pair"><span class="ef-eyebrow">Shop</span><span>店铺</span></span>
        </h2>
        <div class="ef-figs">
          <div v-for="fig in shopFigures" :key="fig.label">
            <b data-fx-load>{{ fig.value }}</b>
            <span>{{ fig.label }}</span>
          </div>
        </div>
      </section>
    </div>

    <!-- 近 7 天评价趋势 -->
    <section class="ef-panel ef-in-power" style="--i: 2">
      <h2>
        <span class="ef-pair"><span class="ef-eyebrow">Reviews Trend</span><span>评价趋势</span></span>
        <small>近 7 天 {{ trendTotal }} 条，按评价创建时间统计</small>
      </h2>
      <ConsoleChart
        :option="trendOption"
        :empty="trendEmpty"
        height="330px"
        empty-text="近 7 天还没有收到评价，顾客逛到店时可引导在前台留下评价～"
      />
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import AuditStatusAlert from '../../components/console/AuditStatusAlert.vue'
import ConsoleChart from '../../components/console/ConsoleChart.vue'
import { getMerchantStats, getShop } from '../../api/merchantConsole'
import '../../components/console/console.css'

const router = useRouter()

const loading = ref(false)
const shop = ref(null)
const stats = ref(null)

/** 计数类统计：接口未返回时以占位符展示，避免误导 */
const countFigures = computed(() => [
  { label: '收藏总数', value: stats.value?.favorite_count ?? '—' },
  { label: '评价总数', value: stats.value?.comment_count ?? '—' },
  {
    label: '未回复评价',
    value: stats.value?.unreplied_count ?? '—',
    // 有待回复的评价才需要看一眼
    alert: Number(stats.value?.unreplied_count) > 0
  }
])

/** 店铺自身的内容与评分 */
const shopFigures = computed(() => [
  {
    label: '平均评分',
    value: stats.value?.avg_rating != null ? Number(stats.value.avg_rating).toFixed(1) : '—'
  },
  { label: '优惠活动', value: stats.value?.promotion_count ?? '—' },
  { label: '店铺图片', value: stats.value?.image_count ?? '—' }
])

/** 近 7 天评价总数（面板标题上的真实读数） */
const trendTotal = computed(() =>
  (stats.value?.comment_trend_7d || []).reduce((sum, item) => sum + (Number(item.count) || 0), 0)
)

/** 近 7 天评价趋势折线图配置（配色由 ConsoleChart 注入的主题决定） */
const trendOption = computed(() => {
  const rows = [...(stats.value?.comment_trend_7d || [])].sort((a, b) =>
    String(a.date).localeCompare(String(b.date))
  )
  return {
    tooltip: { trigger: 'axis' },
    grid: { left: 10, right: 24, top: 36, bottom: 10, containLabel: true },
    xAxis: {
      type: 'category',
      boundaryGap: false,
      data: rows.map((item) => String(item.date).slice(5))
    },
    yAxis: {
      type: 'value',
      minInterval: 1
    },
    series: [
      {
        name: '评价数',
        type: 'line',
        data: rows.map((item) => Number(item.count) || 0)
      }
    ]
  }
})

/** 趋势为空（无记录或全部为 0）时展示友好空态 */
const trendEmpty = computed(() => {
  const rows = stats.value?.comment_trend_7d || []
  return rows.length === 0 || rows.every((item) => !Number(item.count))
})

/** 加载概览数据：先取店铺（判定审核状态），有店铺再取统计 */
async function load() {
  loading.value = true
  try {
    shop.value = await getShop()
    stats.value = shop.value ? await getMerchantStats() : null
  } catch (error) {
    // 错误提示已由 http.js 统一处理，这里兜底页面展示状态
    stats.value = null
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<style scoped>
.fig-panels {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 20rem), 1fr));
  gap: 1rem;
  margin-bottom: 1rem;
}

/* 窄屏下三个大数字排不下，改成两列 */
@media (max-width: 560px) {
  .ef-figs {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
