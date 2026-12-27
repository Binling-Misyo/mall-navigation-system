<template>
  <el-alert
    class="audit-alert"
    :data-flag="meta.flag"
    :type="meta.type"
    :title="meta.title"
    :description="meta.description"
    :closable="false"
  />
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  /** 店铺对象（GET /api/merchant/shop 的 data），null 表示尚未创建 */
  shop: { type: Object, default: null }
})

const meta = computed(() => {
  const shop = props.shop
  if (!shop) {
    return {
      type: 'info',
      flag: '待建档',
      title: '尚未创建店铺资料',
      description: '填写下方店铺资料并保存后即进入审核流程，审核通过后店铺可在前台展示。'
    }
  }
  if (shop.audit_status === 0) {
    return {
      type: 'warning',
      flag: '审核中',
      title: '店铺审核中，审核通过后前台可见',
      description: shop.audit_remark
        ? `管理员备注：${shop.audit_remark}`
        : '管理员审核通过前店铺不会出现在前台，期间可继续完善店铺资料。'
    }
  }
  if (shop.audit_status === 2) {
    return {
      type: 'error',
      flag: '未通过',
      title: '店铺审核未通过',
      description: `驳回原因：${shop.audit_remark || '未填写'}。请根据原因修改店铺资料后重新保存提交审核。`
    }
  }
  return {
    type: 'success',
    flag: '已通过',
    title: '店铺已通过审核',
    description: '店铺信息已生效：营业中时顾客可在前台浏览、导航与评价。'
  }
})
</script>

<style scoped>
.audit-alert {
  margin-bottom: 1rem;
}
</style>
