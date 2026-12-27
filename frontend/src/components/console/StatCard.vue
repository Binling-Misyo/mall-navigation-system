<template>
  <div
    class="stat-card"
    :class="{ clickable }"
    :role="clickable ? 'button' : undefined"
    :tabindex="clickable ? 0 : undefined"
    @click="onClick"
    @keydown.enter.prevent="onClick"
    @keydown.space.prevent="onClick"
  >
    <div class="stat-top">
      <span class="stat-label">{{ label }}</span>
      <el-icon class="stat-icon" :size="16"><component :is="icon" /></el-icon>
    </div>
    <div class="stat-value" data-fx-load>{{ displayValue }}</div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  /** 指标名称 */
  label: { type: String, required: true },
  /** 指标值（数字或占位字符串） */
  value: { type: [Number, String], default: 0 },
  /** 图标组件名（全局注册的 Element Plus 图标） */
  icon: { type: String, default: 'DataLine' },
  /** 保留给旧调用方，配色统一由主题层决定 */
  color: { type: String, default: '' },
  /** 是否可点击（如"待审核"卡片跳转商家管理） */
  clickable: { type: Boolean, default: false }
})

const emit = defineEmits(['click'])

const displayValue = computed(() => {
  if (typeof props.value === 'number' && Number.isFinite(props.value)) {
    return props.value.toLocaleString('zh-CN')
  }
  return props.value ?? '—'
})

function onClick() {
  if (props.clickable) emit('click')
}
</script>

<style scoped>
.stat-card {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  padding: 0.9rem 1rem 1rem;
  background: var(--ef-panel);
  border: 1px solid var(--ef-rule);
}

.stat-card::before {
  content: '';
  position: absolute;
  top: -1px;
  left: -1px;
  width: 2.25rem;
  height: 3px;
  background: var(--ef-ink);
  transition: width 0.22s var(--ef-mech);
}

.stat-card:hover::before,
.stat-card:focus-visible::before {
  width: calc(100% + 2px);
}

.stat-card.clickable {
  cursor: pointer;
  border-color: var(--ef-ink);
  mask: linear-gradient(-45deg, transparent var(--ef-cut), #000 calc(var(--ef-cut) + 0.5px));
}

.stat-card.clickable:hover,
.stat-card.clickable:focus-visible {
  background: var(--ef-chip);
}

.stat-card:focus-visible {
  outline: 2px solid var(--ef-ink);
  outline-offset: 2px;
}

.stat-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}

.stat-label {
  color: var(--ef-ink-2);
  font-size: var(--ef-t-field);
  font-weight: 600;
  line-height: 1.4;
}

.stat-icon {
  flex: none;
  color: var(--ef-ink-2);
}

.stat-value {
  color: var(--ef-ink);
  font-family: var(--ef-font-ui);
  font-size: clamp(1.6rem, 2.6vw, 2.1rem);
  font-stretch: var(--ef-wide);
  font-weight: 800;
  font-variant-numeric: tabular-nums;
  line-height: 1.1;
}
</style>
