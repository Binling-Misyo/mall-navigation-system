<template>
  <router-link :to="`/merchants/${merchant.id}`" class="merchant-card">
    <div class="card-top">
      <LogoAvatar :src="merchant.logo" :name="merchant.name" :size="56" />
      <div class="title-area">
        <div class="name-row">
          <span class="name" :title="merchant.name">{{ merchant.name }}</span>
          <el-tag v-if="merchant.category_name" size="small" effect="plain" class="category-tag">
            {{ merchant.category_name }}
          </el-tag>
        </div>
        <div class="rating-row">
          <el-rate :model-value="Number(merchant.rating) || 0" disabled size="small" />
          <span class="rating-value">{{ formatRating(merchant.rating) }}</span>
        </div>
      </div>
    </div>

    <div class="meta-row ef-field">
      <span class="meta-item">
        <el-icon><Location /></el-icon>
        {{ locationText }}
      </span>
      <span v-if="distanceText" class="meta-item">
        <el-icon><Position /></el-icon>
        距我 {{ distanceText }}
      </span>
      <span class="meta-item">
        <el-icon><Star /></el-icon>
        {{ merchant.favorite_count || 0 }} 收藏
      </span>
    </div>

    <div v-if="topProducts.length" class="products-row">
      <div
        ref="stripRef"
        class="product-strip"
        @wheel.prevent="onWheel"
        @pointerdown="onPointerDown"
        @pointermove="onPointerMove"
        @pointerup="onPointerUp"
        @pointercancel="onPointerUp"
        @click.capture="onStripClick"
      >
        <div v-for="item in topProducts" :key="item.id" class="mini-product" :title="item.name">
          <img :src="item.image" :alt="item.name" draggable="false" />
          <span class="mini-info">
            <span class="mini-name">{{ item.name }}</span>
            <span class="mini-price price-tag">¥{{ formatPrice(item.price) }}</span>
          </span>
        </div>
      </div>
    </div>

    <div v-if="merchant.matched_products?.length" class="match-row">
      <span class="match-label ef-eyebrow">在售</span>
      <el-tag
        v-for="name in merchant.matched_products"
        :key="name"
        size="small"
        effect="plain"
        class="match-tag"
      >
        {{ name }}
      </el-tag>
    </div>

    <div class="footer-row">
      <span class="comment-count ef-field">{{ merchant.comment_count || 0 }} 条评价</span>
      <span class="ef-btn small">查看详情</span>
    </div>
  </router-link>
</template>

<!--
  MerchantCard 商家卡片
  用于首页「热门商家」与商家列表页的栅格展示：
  包含 Logo（无图用首字墨块占位）、名称、分类、评分、楼层铺位、距当前位置的距离、收藏数，
  以及可横向滚动的在售商品带（支持滚轮、拖拽与触屏滑动）。
  点击整卡跳转商家详情。
-->
<script setup>
import { computed, ref } from 'vue'
import LogoAvatar from './LogoAvatar.vue'
import { useLocationStore } from '../../stores/location'
import { distanceMeters } from '../../utils/geo'
import { formatDistance, formatRating } from './format'

const props = defineProps({
  /** 商家列表项（字段见《接口文档.md》GET /api/merchants） */
  merchant: { type: Object, required: true }
})

const locationStore = useLocationStore()

/** 位置文案：优先「楼层 · 铺位」，缺失时回退地址 */
const locationText = computed(() => {
  const { floor_no: floor, shop_no: shop, address } = props.merchant
  if (floor || shop) return [floor, shop].filter(Boolean).join(' · ')
  return address || '位置待完善'
})

/** 距当前位置的直线距离（列表接口已下发 lng/lat） */
const distanceText = computed(() => {
  const lng = Number(props.merchant.lng)
  const lat = Number(props.merchant.lat)
  if (!Number.isFinite(lng) || !Number.isFinite(lat)) return ''
  const meters = distanceMeters(locationStore.location.lng, locationStore.location.lat, lng, lat)
  return Number.isFinite(meters) ? formatDistance(meters) : ''
})

/** 在售商品缩略列表（后端每家最多下发 6 个） */
const topProducts = computed(() => props.merchant.top_products || [])

const stripRef = ref(null)
const drag = { active: false, moved: false, startX: 0, startLeft: 0 }

function formatPrice(value) {
  const n = Number(value)
  return Number.isFinite(n) ? n.toFixed(2) : '0.00'
}

/** 竖直滚轮映射为横向滚动，悬停商品带即可左右浏览 */
function onWheel(e) {
  if (!stripRef.value) return
  const delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY
  stripRef.value.scrollLeft += delta
}

function onPointerDown(e) {
  if (e.pointerType !== 'mouse' || !stripRef.value) return
  drag.active = true
  drag.moved = false
  drag.startX = e.clientX
  drag.startLeft = stripRef.value.scrollLeft
  try {
    stripRef.value.setPointerCapture(e.pointerId)
  } catch {
    /* 合成事件等场景下指针可能未激活，忽略即可 */
  }
}

function onPointerMove(e) {
  if (!drag.active || !stripRef.value) return
  const dx = e.clientX - drag.startX
  if (Math.abs(dx) > 5) drag.moved = true
  if (drag.moved) stripRef.value.scrollLeft = drag.startLeft - dx
}

function onPointerUp() {
  drag.active = false
}

/** 拖拽后抑制卡片跳转，避免“想滚动却进了详情页” */
function onStripClick(e) {
  if (drag.moved) {
    e.preventDefault()
    e.stopPropagation()
    drag.moved = false
  }
}
</script>

<style scoped>
/* 整卡可点：一块板色底，右下切掉一个角；没有圆角、投影和外框线 */
.merchant-card {
  --card-cut: calc(0.8rem * var(--ef-cut-k));
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  min-width: 0;
  padding: 1rem 1.1rem;
  color: var(--ef-ink);
  background: linear-gradient(-45deg, transparent calc(var(--card-cut) - 0.5px), var(--ef-panel) var(--card-cut));
}

/* 指过去：左边落下一条当前位置色条 */
.merchant-card::before {
  content: '';
  position: absolute;
  inset: 0 auto 0 0;
  width: 4px;
  background: var(--ef-trace);
  transform: scaleY(0);
  transform-origin: top;
  transition: transform 0.2s var(--ef-snap);
}

.merchant-card:is(:hover, :focus-visible)::before {
  transform: none;
}

.card-top {
  display: flex;
  gap: 0.75rem;
  align-items: center;
}

.title-area {
  flex: 1;
  min-width: 0;
}

.name-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.name {
  min-width: 0;
  font-size: 1.05rem;
  font-weight: 800;
  color: var(--ef-ink);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.category-tag {
  flex: none;
}

.rating-row {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  margin-top: 0.35rem;
}

.rating-row :deep(.el-rate) {
  height: auto;
}

.rating-value {
  font-family: var(--ef-font-ui);
  font-stretch: var(--ef-wide);
  font-size: var(--ef-t-field);
  font-weight: 800;
  font-variant-numeric: tabular-nums;
  color: var(--ef-ink);
}

.meta-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.25rem 0.9rem;
  padding-top: 0.6rem;
  border-top: 1px solid var(--ef-rule);
}

.meta-item {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.meta-item .el-icon {
  flex: none;
}

/* 在售商品缩略带（横向滚动，滚轮 / 拖拽 / 触屏均可浏览） */
.product-strip {
  display: flex;
  gap: 0.5rem;
  overflow-x: auto;
  padding-bottom: 0.4rem;
  cursor: grab;
  user-select: none;
  scrollbar-width: thin;
  scrollbar-color: var(--ef-rule) transparent;
}

.product-strip:active {
  cursor: grabbing;
}

.product-strip::-webkit-scrollbar {
  height: 5px;
}

.product-strip::-webkit-scrollbar-thumb {
  background: var(--ef-rule);
  border-radius: 0;
}

.product-strip::-webkit-scrollbar-track {
  background: transparent;
}

.mini-product {
  flex: none;
  width: 9.75rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.35rem;
  border: 1px solid var(--ef-rule);
}

.mini-product img {
  width: 3.25rem;
  height: 3.25rem;
  flex: none;
  display: block;
  object-fit: cover;
  background: var(--ef-hatch), var(--ef-paper);
  -webkit-user-drag: none;
}

.mini-info {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
}

.mini-name {
  font-size: 0.78rem;
  line-height: 1.3;
  color: var(--ef-ink-2);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.mini-price {
  font-size: 0.85rem;
  line-height: 1.2;
}

/* 搜索命中商品标签（仅关键词搜索时后端下发） */
.match-row {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  flex-wrap: wrap;
}

.match-label {
  flex: none;
}

.match-tag {
  max-width: 100%;
}

.footer-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  margin-top: auto;
  padding-top: 0.7rem;
  border-top: 1px solid var(--ef-rule);
}
</style>
