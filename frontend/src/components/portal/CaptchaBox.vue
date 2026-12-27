<template>
  <div class="captcha-box" :style="{ height: `${height}px` }" title="看不清？点击刷新验证码" @click="refresh">
    <img v-if="src" :src="src" alt="图形验证码" />
    <div v-else class="captcha-loading">···</div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { captchaUrl } from '../../api/auth'

defineProps({
  /** 组件高度（像素），宽度按 3:1 自适应 */
  height: { type: Number, default: 40 }
})

const src = ref('')

/** 重新拉取一张新验证码 */
function refresh() {
  src.value = captchaUrl()
}

// 暴露给父组件：表单校验失败 / 验证码错误后需强制刷新
defineExpose({ refresh })

onMounted(refresh)
</script>

<style scoped>
.captcha-box {
  width: 7.5rem;
  flex: none;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--ef-hatch), var(--ef-paper);
  border: 1px solid var(--ef-ink);
  cursor: pointer;
}

.captcha-box:hover {
  background: var(--ef-chip);
}

.captcha-box img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.captcha-loading {
  color: var(--ef-ink-2);
  font-size: 0.9rem;
  font-weight: 800;
  letter-spacing: 0.2em;
}
</style>
