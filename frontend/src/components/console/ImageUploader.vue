<template>
  <div class="image-uploader">
    <el-upload
      class="upload-trigger"
      :show-file-list="false"
      :http-request="handleUpload"
      :disabled="disabled || uploading"
      accept="image/jpeg,image/png,image/webp"
    >
      <div class="upload-box" :class="{ 'is-empty': !modelValue, 'is-disabled': disabled }">
        <el-image v-if="modelValue" :src="modelValue" fit="cover" class="upload-img" />
        <div v-else class="upload-placeholder">
          <el-icon :size="22"><Plus /></el-icon>
          <span>上传图片</span>
        </div>
        <div v-if="uploading" class="upload-mask">
          <span class="upload-bar"><i></i><i></i><i></i><i></i></span>
        </div>
      </div>
    </el-upload>
    <div class="upload-tip">{{ tip || `支持 jpg / png / webp，不超过 ${maxSize}MB` }}</div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { ElMessage } from 'element-plus'

const props = defineProps({
  /** 图片相对路径（如 /uploads/merchants/...） */
  modelValue: { type: String, default: '' },
  /** 上传函数：file => Promise<string>，resolve 最终图片路径 */
  upload: { type: Function, required: true },
  /** 是否禁用 */
  disabled: { type: Boolean, default: false },
  /** 大小上限（MB） */
  maxSize: { type: Number, default: 2 },
  /** 自定义提示文案 */
  tip: { type: String, default: '' }
})

const emit = defineEmits(['update:modelValue'])

const uploading = ref(false)

const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp']

/** el-upload 自定义上传入口 */
async function handleUpload(options) {
  const file = options.file
  if (!ALLOWED_TYPES.includes(file.type)) {
    ElMessage.warning('仅支持 jpg / png / webp 格式的图片')
    options.onError?.(new Error('invalid type'))
    return
  }
  if (file.size > props.maxSize * 1024 * 1024) {
    ElMessage.warning(`图片大小不能超过 ${props.maxSize}MB`)
    options.onError?.(new Error('invalid size'))
    return
  }
  uploading.value = true
  try {
    const path = await props.upload(file)
    if (path) emit('update:modelValue', path)
    ElMessage.success('上传成功')
    options.onSuccess?.(path)
  } catch (error) {
    // 具体错误提示由 http.js 统一处理
    options.onError?.(error)
  } finally {
    uploading.value = false
  }
}
</script>

<style scoped>
.image-uploader {
  display: inline-flex;
  flex-direction: column;
  gap: 0.4rem;
}

.upload-box {
  position: relative;
  width: 8.25rem;
  height: 8.25rem;
  overflow: hidden;
  background: var(--ef-panel);
  border: 1px solid var(--ef-ink);
  mask: linear-gradient(-45deg, transparent var(--ef-cut), #000 calc(var(--ef-cut) + 0.5px));
  cursor: pointer;
}

.upload-box.is-empty {
  background: var(--ef-hatch), var(--ef-paper);
}

.upload-box:hover {
  background: var(--ef-chip);
}

.upload-box.is-disabled {
  cursor: not-allowed;
  opacity: 0.55;
}

.upload-img {
  width: 100%;
  height: 100%;
  display: block;
}

.upload-placeholder {
  width: 100%;
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  color: var(--ef-ink);
  font-size: var(--ef-t-field);
  font-weight: 600;
}

.upload-mask {
  position: absolute;
  inset: 0;
  display: grid;
  place-items: center;
  background: color-mix(in srgb, var(--ef-ink) 70%, transparent);
}

.upload-bar {
  display: flex;
  gap: 3px;
}

.upload-bar i {
  width: 5px;
  height: 14px;
  background: var(--ef-signal);
  animation: upload-run 0.9s var(--ef-mech) infinite;
}

.upload-bar i:nth-child(2) {
  animation-delay: 0.15s;
}

.upload-bar i:nth-child(3) {
  animation-delay: 0.3s;
}

.upload-bar i:nth-child(4) {
  animation-delay: 0.45s;
}

@keyframes upload-run {
  0%,
  100% {
    opacity: 0.2;
  }

  40% {
    opacity: 1;
  }
}

@media (prefers-reduced-motion: reduce) {
  .upload-bar i {
    animation: none;
  }
}

.upload-tip {
  max-width: 10rem;
  color: var(--ef-ink-2);
  font-size: var(--ef-t-field);
  line-height: 1.5;
}
</style>
