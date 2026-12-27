<template>
  <div class="page-container err-page">
    <div class="err ef-host" data-fx-host>
      <span class="ef-hollow-no" aria-hidden="true" data-fx data-fx-load>403</span>
      <p class="ef-eyebrow slash">No access</p>
      <h1 class="err-title">抱歉，你没有访问权限</h1>
      <p class="ef-empty">当前账号无权访问该页面，可能是身份不符或账号状态受限。</p>
      <p class="ef-actions">
        <button type="button" class="ef-btn go" @click="$router.push('/')">返回首页</button>
        <button type="button" class="ef-btn" @click="$router.back()">返回上一页</button>
      </p>
    </div>
  </div>
</template>

<!--
  403 无权限页
  套在 PortalLayout 里：空心大编号 + 一句说明 + 返回入口。
-->
<script setup>
</script>

<style scoped>
.err-page {
  display: flex;
  align-items: center;
  min-height: 60vh;
}

.err {
  max-width: 34rem;
}

.err .ef-hollow-no {
  display: block;
  margin-bottom: 1.5rem;
}

.err-title {
  margin: 0.35rem 0 0;
  font-size: var(--ef-t-title);
  font-weight: 800;
  line-height: 1.25;
}

.err .ef-empty {
  margin-top: 0.75rem;
}

.err .ef-actions {
  margin-top: 1.5rem;
}
</style>
