<!--
  AdminDashboard.vue - 管理后台·数据统计
  数据来源：GET /api/admin/stats
  展示：五个运营数字（待审核商家可点击跳转）+ 分类分布饼图 + 近 7 天评价趋势折线 + 热门商家 TOP5 横向柱状图
-->
<template>
  <div class="console-page" v-loading="loading">
    <!-- 页头 -->
    <header class="ef-head">
      <h1>数据统计<small>Stats</small></h1>
      <p>商场运营全景：用户、商家、评价与收藏一目了然</p>
    </header>

    <div class="console-toolbar">
      <div class="toolbar-spacer"></div>
      <el-button :loading="loading" @click="load">
        <el-icon><Refresh /></el-icon><span>刷新数据</span>
      </el-button>
    </div>

    <div class="board">
      <!-- 运营数字 -->
      <section class="ef-panel ef-in-power" style="--i: 0">
        <h2>
          <span class="ef-pair"><span class="ef-eyebrow">Overview</span><span>概览</span></span>
        </h2>
        <div class="ef-figs figs-wide">
          <div>
            <b data-fx-load>{{ statValue('user_count') }}</b>
            <span>注册用户</span>
          </div>
          <div>
            <b data-fx-load>{{ statValue('merchant_count') }}</b>
            <span>入驻商家</span>
          </div>
          <!-- 待审核商家：跳转到商家管理并自动筛选待审核 -->
          <router-link class="is-alert" :to="{ path: '/admin/merchants', query: { audit_status: 0 } }">
            <b data-fx-load>{{ statValue('pending_audit_count') }}</b>
            <span>待审核商家</span>
          </router-link>
          <div>
            <b data-fx-load>{{ statValue('comment_count') }}</b>
            <span>评价总数</span>
          </div>
          <div>
            <b data-fx-load>{{ statValue('favorite_count') }}</b>
            <span>收藏总数</span>
          </div>
        </div>
      </section>

      <div class="chart-cols">
        <section class="ef-panel ef-in-power" style="--i: 1">
          <h2>
            <span class="ef-pair"><span class="ef-eyebrow">Category Distribution</span><span>分类分布</span></span>
          </h2>
          <ConsoleChart :option="pieOption" :empty="pieEmpty" height="330px" empty-text="暂无分类数据" />
        </section>

        <section class="ef-panel ef-in-power" style="--i: 1">
          <h2>
            <span class="ef-pair"><span class="ef-eyebrow">Review Trend</span><span>近 7 天评价趋势</span></span>
            <small>按评价创建时间统计</small>
          </h2>
          <ConsoleChart :option="trendOption" :empty="trendEmpty" height="330px" empty-text="近 7 天暂无评价数据" />
        </section>
      </div>

      <!-- 热门商家 TOP5 -->
      <section class="ef-panel ef-in-power" style="--i: 2">
        <h2>
          <span class="ef-pair"><span class="ef-eyebrow">Top Merchants</span><span>热门商家 TOP5</span></span>
          <small>按收藏数排序</small>
        </h2>
        <ConsoleChart :option="barOption" :empty="barEmpty" height="300px" empty-text="暂无商家收藏数据" />
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import ConsoleChart from '../../components/console/ConsoleChart.vue'
import { getAdminStats } from '../../api/admin'
import '../../components/console/console.css'

const loading = ref(false)
const stats = ref(null)

function statValue(key) {
  return stats.value?.[key] ?? '—'
}

/* ---------- 分类分布饼图 ---------- */
const pieOption = computed(() => {
  const dist = stats.value?.category_dist || []
  return {
    tooltip: { trigger: 'item', formatter: '{b}<br/>商家数：{c}（占比 {d}%）' },
    legend: { bottom: 0, type: 'scroll' },
    series: [
      {
        name: '分类分布',
        type: 'pie',
        radius: ['42%', '66%'],
        center: ['50%', '43%'],
        label: { formatter: '{b}\n{c} 家', lineHeight: 18 },
        labelLine: { length: 10, length2: 8 },
        data: dist.map((item) => ({ name: item.name, value: item.count }))
      }
    ]
  }
})

const pieEmpty = computed(() => !(stats.value?.category_dist?.length))

/* ---------- 近 7 天评价趋势 ---------- */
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

const trendEmpty = computed(() => {
  const rows = stats.value?.comment_trend_7d || []
  return rows.length === 0 || rows.every((item) => !Number(item.count))
})

/* ---------- 热门商家 TOP5 横向柱状图 ---------- */
const barOption = computed(() => {
  const rows = [...(stats.value?.top_merchants || [])].slice(0, 5)
  return {
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' }, formatter: '{b}<br/>收藏数：{c}' },
    grid: { left: 10, right: 48, top: 10, bottom: 10, containLabel: true },
    xAxis: {
      type: 'value',
      minInterval: 1
    },
    yAxis: {
      type: 'category',
      inverse: true,
      data: rows.map((item) => item.name),
      axisLabel: { width: 130, overflow: 'truncate' }
    },
    series: [
      {
        name: '收藏数',
        type: 'bar',
        barWidth: 16,
        label: { show: true, position: 'right' },
        data: rows.map((item) => item.favorite_count)
      }
    ]
  }
})

const barEmpty = computed(() => !(stats.value?.top_merchants?.length))

/** 加载统计（失败时保留空态，错误提示由 http.js 处理） */
async function load() {
  loading.value = true
  try {
    stats.value = await getAdminStats()
  } catch (error) {
    stats.value = null
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<style scoped>
.board {
  display: grid;
  gap: 1rem;
}

.chart-cols {
  display: grid;
  grid-template-columns: minmax(0, 10fr) minmax(0, 14fr);
  gap: 1rem;
}

/* 五个数字排成一行，窄屏自动折行 */
.figs-wide {
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 8.5rem), 1fr));
}

@media (max-width: 1023px) {
  .chart-cols {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
