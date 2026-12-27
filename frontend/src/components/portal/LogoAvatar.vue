<template>
  <div class="logo-avatar" :style="{ width: `${size}px`, height: `${size}px` }">
    <img v-if="src && !broken" :src="src" :alt="name" @error="broken = true" />
    <span v-else class="logo-fallback" :style="{ fontSize: `${Math.round(size * 0.42)}px` }">
      {{ firstChar(name) }}
    </span>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import { firstChar } from './format'

const props = defineProps({
  /** 图片相对路径（/uploads/...），可为空 */
  src: { type: String, default: '' },
  /** 名称（占位文字） */
  name: { type: String, default: '' },
  /** 尺寸（像素） */
  size: { type: Number, default: 56 },
  /** 保留给旧调用方，圆角一律不生效 */
  radius: { type: Number, default: 0 }
})

const broken = ref(false)
watch(
  () => props.src,
  () => {
    broken.value = false
  }
)
</script>

<style scoped>
.logo-avatar {
  flex: none;
  overflow: hidden;
  background: var(--ef-chip);
  border: 1px solid var(--ef-rule);
}

.logo-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.logo-fallback {
  width: 100%;
  height: 100%;
  display: grid;
  place-items: center;
  background: var(--ef-ink);
  color: var(--ef-panel);
  font-weight: 800;
  line-height: 1;
  user-select: none;
}
</style>
