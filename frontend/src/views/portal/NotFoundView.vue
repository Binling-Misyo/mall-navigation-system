<template>
  <div class="nf">
    <div class="err ef-host" data-fx-host>
      <span class="ef-hollow-no" aria-hidden="true" data-fx data-fx-load>404</span>
      <p class="ef-eyebrow slash">Not found</p>
      <h1 class="err-title">页面不存在</h1>
      <p class="ef-empty">你访问的页面可能已被移除，或者地址输入有误。</p>
      <p class="ef-actions">
        <button type="button" class="ef-btn go" @click="$router.push('/')">返回首页</button>
        <button type="button" class="ef-btn" @click="$router.push('/merchants')">去逛逛商家</button>
      </p>
    </div>
  </div>
</template>

<!--
  404 页面不存在
  顶层路由（不套 PortalLayout），自带页面骨架：空心大编号 + 一句说明 + 返回入口。
-->
<script setup>
</script>

<style scoped>
.nf {
  display: flex;
  align-items: center;
  min-height: 100dvh;
  max-width: var(--ef-page-max);
  margin: 0 auto;
  padding: 3rem var(--ef-pad) 4rem;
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
