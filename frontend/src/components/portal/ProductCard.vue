<template>
  <router-link :to="`/merchants/${product.merchant_id}`" class="product-card">
    <div class="cover-wrap">
      <el-image v-if="product.image" :src="product.image" :alt="product.name" fit="cover" class="cover">
        <template #error>
          <div class="cover-fallback img-fallback">
            <el-icon><Goods /></el-icon>
          </div>
        </template>
      </el-image>
      <div v-else class="cover-fallback img-fallback">
        <el-icon><Goods /></el-icon>
      </div>
      <el-tag v-if="product.category_name" size="small" effect="dark" class="category-tag">
        {{ product.category_name }}
      </el-tag>
    </div>

    <div class="card-body">
      <div class="name-row">
        <span class="product-name" :title="product.name">{{ product.name }}</span>
        <span class="price price-tag">
          <span class="price-symbol">¥</span>{{ formatPrice(product.price) }}
        </span>
      </div>
      <p v-if="product.description" class="product-desc">{{ product.description }}</p>

      <div class="shop-row">
        <LogoAvatar :src="product.merchant_logo" :name="product.merchant_name" :size="30" :radius="8" />
        <div class="shop-info">
          <span class="shop-name" :title="product.merchant_name">{{ product.merchant_name }}</span>
          <span class="shop-meta ef-field">
            <el-icon><Location /></el-icon>
            {{ locationText }}
            <template v-if="distanceText"> · 距我 {{ distanceText }}</template>
          </span>
        </div>
        <span class="ef-btn small">去店铺</span>
      </div>
    </div>
  </router-link>
</template>

<!--
  ProductCard 商品卡片（商品搜索结果 / 列表页「商品」与「全部」标签使用）
  - 展示商品图、名称、价格、简介、分类标签
  - 底部展示所属商家摘要；整卡点击跳转该商家的详情页
-->
<script setup>
import { computed } from 'vue'
import LogoAvatar from './LogoAvatar.vue'
import { useLocationStore } from '../../stores/location'
import { distanceMeters } from '../../utils/geo'
import { formatDistance } from './format'

const props = defineProps({
  /** 商品列表项（字段见《接口文档.md》GET /api/products） */
  product: { type: Object, required: true }
})

const locationStore = useLocationStore()

const locationText = computed(() => {
  const { floor_no: floor, shop_no: shop } = props.product
  return [floor, shop].filter(Boolean).join(' · ') || '位置待完善'
})

const distanceText = computed(() => {
  const lng = Number(props.product.lng)
  const lat = Number(props.product.lat)
  if (!Number.isFinite(lng) || !Number.isFinite(lat)) return ''
  const meters = distanceMeters(locationStore.location.lng, locationStore.location.lat, lng, lat)
  return Number.isFinite(meters) ? formatDistance(meters) : ''
})

function formatPrice(value) {
  const n = Number(value)
  return Number.isFinite(n) ? n.toFixed(2) : '0.00'
}
</script>

<style scoped>
/* 整卡可点：一块板色底，右下切掉一个角；没有圆角、投影和外框线 */
.product-card {
  --card-cut: calc(0.8rem * var(--ef-cut-k));
  position: relative;
  display: flex;
  flex-direction: column;
  min-width: 0;
  color: var(--ef-ink);
  background: linear-gradient(-45deg, transparent calc(var(--card-cut) - 0.5px), var(--ef-panel) var(--card-cut));
}

/* 指过去：左边落下一条当前位置色条 */
.product-card::before {
  content: '';
  position: absolute;
  inset: 0 auto 0 0;
  width: 4px;
  background: var(--ef-trace);
  transform: scaleY(0);
  transform-origin: top;
  transition: transform 0.2s var(--ef-snap);
  z-index: 1;
}

.product-card:is(:hover, :focus-visible)::before {
  transform: none;
}

.cover-wrap {
  position: relative;
  aspect-ratio: 1 / 1;
  overflow: hidden;
  background: var(--ef-hatch), var(--ef-paper);
}

.cover {
  width: 100%;
  height: 100%;
  display: block;
}

.cover-fallback {
  width: 100%;
  height: 100%;
  font-size: 2rem;
}

.category-tag {
  position: absolute;
  top: 0.6rem;
  left: 0.6rem;
}

.card-body {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  padding: 0.75rem 1.1rem 1.1rem;
  flex: 1;
  min-width: 0;
}

.name-row {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.5rem;
}

.product-name {
  min-width: 0;
  font-size: var(--ef-t-ui);
  font-weight: 800;
  color: var(--ef-ink);
  line-height: 1.4;
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  overflow: hidden;
  word-break: break-word;
}

.price {
  flex: none;
  font-size: 1.15rem;
  line-height: 1.2;
  white-space: nowrap;
}

.price-symbol {
  font-size: 0.75rem;
  margin-right: 1px;
}

.product-desc {
  margin: 0;
  font-size: var(--ef-t-field);
  line-height: 1.6;
  color: var(--ef-ink-2);
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  overflow: hidden;
}

.shop-row {
  margin-top: auto;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding-top: 0.7rem;
  border-top: 1px solid var(--ef-rule);
}

.shop-info {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
}

.shop-name {
  font-size: var(--ef-t-field);
  font-weight: 800;
  color: var(--ef-ink);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.shop-meta {
  display: inline-flex;
  align-items: center;
  gap: 0.2rem;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.shop-meta .el-icon {
  flex: none;
}
</style>
