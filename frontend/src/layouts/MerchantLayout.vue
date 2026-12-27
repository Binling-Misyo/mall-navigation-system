<template>
  <div class="console">
    <header class="ef-cmdbar">
      <router-link class="brand" to="/"><span class="seal" aria-hidden="true">星</span>STARLIGHT</router-link>

      <nav aria-label="商家后台">
        <router-link
          v-for="item in nav"
          :key="item.to"
          :to="item.to"
          :aria-current="$route.path === item.to ? 'page' : undefined"
        >
          {{ item.label }}<small>{{ item.en }}</small>
        </router-link>
      </nav>

      <div class="util">
        <span class="who">{{ store.user?.nickname || '商家' }}</span>
        <button class="ef-btn small" type="button" :aria-pressed="isDark" @click="onToggleTheme">
          {{ isDark ? '浅色' : '深色' }}
        </button>
        <router-link to="/">前台首页</router-link>
        <button class="ef-btn small" type="button" @click="logout">退出登录</button>
      </div>
    </header>

    <main class="console-main">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useUserStore } from '../stores/user'
import { currentTheme, toggleTheme } from '../lib/ef/runtime'

const router = useRouter()
const store = useUserStore()
const isDark = ref(currentTheme() === 'dark')

const nav = [
  { to: '/merchant-console/dashboard', label: '店铺概览', en: 'Overview' },
  { to: '/merchant-console/shop', label: '店铺管理', en: 'Shop' },
  { to: '/merchant-console/promotions', label: '优惠管理', en: 'Offers' },
  { to: '/merchant-console/products', label: '商品管理', en: 'Products' },
  { to: '/merchant-console/comments', label: '评价回复', en: 'Reviews' },
]

function onToggleTheme() {
  toggleTheme()
  isDark.value = currentTheme() === 'dark'
}

onMounted(() => {
  isDark.value = currentTheme() === 'dark'
})

async function logout() {
  await store.logout()
  router.push('/login')
}
</script>

<style scoped>
.console {
  min-height: 100dvh;
  display: flex;
  flex-direction: column;
}

.console-main {
  flex: 1;
  min-width: 0;
  width: 100%;
  max-width: 88rem;
  margin-inline: auto;
  padding: clamp(1.25rem, 3vw, 2.25rem) var(--ef-pad) 5rem;
}

.who {
  max-width: 8rem;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: #ededed;
  font-weight: 600;
}

.util a {
  color: #b8b8b8;
}

.util a:hover {
  color: #fff;
}

@media (max-width: 900px) {
  .ef-cmdbar nav {
    order: 3;
    width: 100%;
    margin-right: 0;
    border-top: 1px solid #2e2e2e;
  }

  .ef-cmdbar nav a {
    flex: 1 1 auto;
    min-width: 4.75rem;
    min-height: 2.75rem;
    padding: 0.2rem 0.6rem;
  }

  .ef-cmdbar nav a small {
    display: none;
  }

  .util {
    margin-left: auto;
    gap: 0.6rem;
  }

  .who {
    display: none;
  }
}
</style>
