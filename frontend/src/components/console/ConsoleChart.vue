<template>
  <div class="console-chart" :style="{ height }">
    <div v-if="!empty" ref="chartEl" class="chart-canvas"></div>
    <div v-else class="chart-empty">
      <el-empty :description="emptyText" :image-size="80" />
    </div>
  </div>
</template>

<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import * as echarts from 'echarts/core'
import { BarChart, LineChart, PieChart } from 'echarts/charts'
import { GridComponent, LegendComponent, TooltipComponent } from 'echarts/components'
import { CanvasRenderer } from 'echarts/renderers'

echarts.use([BarChart, LineChart, PieChart, GridComponent, LegendComponent, TooltipComponent, CanvasRenderer])

const props = defineProps({
  /** ECharts 配置项 */
  option: { type: Object, default: () => ({}) },
  /** 是否无数据（无数据时展示友好空态） */
  empty: { type: Boolean, default: false },
  /** 空态文案 */
  emptyText: { type: String, default: '暂无数据' },
  /** 容器高度 */
  height: { type: String, default: '320px' }
})

const chartEl = ref(null)
let chart = null
let resizeObserver = null
let themeObserver = null

function readVar(name, fallback) {
  const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim()
  return value || fallback
}

/** 从主题层取色，注册成 ECharts 主题；浅色/深色各取一次 */
function registerTheme() {
  const ink = readVar('--ef-ink', '#161616')
  const ink2 = readVar('--ef-ink-2', '#5c5c5c')
  const rule = readVar('--ef-rule', '#d9d9d6')
  const panel = readVar('--ef-panel', '#ffffff')
  const chip = readVar('--ef-chip', '#e4e4e0')
  const signal = readVar('--ef-signal', '#ffb31f')
  const font = readVar('--ef-font-ui', 'sans-serif')

  echarts.registerTheme('ef', {
    color: [ink, signal, ink2, chip, rule],
    backgroundColor: 'transparent',
    textStyle: { fontFamily: font, color: ink, fontSize: 12 },
    legend: {
      icon: 'rect',
      itemWidth: 10,
      itemHeight: 10,
      itemGap: 14,
      textStyle: { color: ink2, fontFamily: font, fontSize: 12 }
    },
    tooltip: {
      backgroundColor: ink,
      borderColor: ink,
      borderWidth: 0,
      textStyle: { color: panel, fontFamily: font, fontSize: 12 },
      extraCssText: 'border-radius:0;box-shadow:none;padding:6px 8px;'
    },
    grid: { left: 4, right: 8, top: 28, bottom: 4, containLabel: true },
    categoryAxis: {
      axisLine: { show: true, lineStyle: { color: ink, width: 1 } },
      axisTick: { show: false },
      axisLabel: { color: ink2, fontFamily: font, fontSize: 12 },
      splitLine: { show: false }
    },
    valueAxis: {
      axisLine: { show: false },
      axisTick: { show: false },
      axisLabel: { color: ink2, fontFamily: font, fontSize: 12 },
      splitLine: { show: true, lineStyle: { color: rule, width: 1, type: 'solid' } }
    },
    bar: { itemStyle: { borderWidth: 0 } },
    line: { lineStyle: { width: 2 }, symbol: 'rect', symbolSize: 6 },
    pie: { itemStyle: { borderColor: panel, borderWidth: 1 }, label: { color: ink, fontFamily: font } }
  })
}

function render() {
  if (!chartEl.value) return
  if (!chart) {
    registerTheme()
    chart = echarts.init(chartEl.value, 'ef')
    resizeObserver = new ResizeObserver(() => chart && chart.resize())
    resizeObserver.observe(chartEl.value)
  }
  chart.setOption(props.option || {}, true)
}

function destroyChart() {
  resizeObserver?.disconnect()
  resizeObserver = null
  chart?.dispose()
  chart = null
}

function handleWindowResize() {
  chart?.resize()
}

watch(() => props.option, () => nextTick(render), { deep: true })

watch(
  () => props.empty,
  (isEmpty) => {
    if (isEmpty) destroyChart()
    else nextTick(render)
  }
)

onMounted(() => {
  nextTick(render)
  window.addEventListener('resize', handleWindowResize)
  // 深浅主题切换后重绘，保证图表跟着换色
  themeObserver = new MutationObserver(() => {
    destroyChart()
    nextTick(render)
  })
  themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme', 'class'] })
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', handleWindowResize)
  themeObserver?.disconnect()
  themeObserver = null
  destroyChart()
})
</script>

<style scoped>
.console-chart {
  width: 100%;
}

.chart-canvas {
  width: 100%;
  height: 100%;
}

.chart-empty {
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
}
</style>
