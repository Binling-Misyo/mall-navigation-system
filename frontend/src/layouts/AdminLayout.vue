<template>
  <div class="console">
    <header class="ef-cmdbar">
      <router-link class="brand" to="/"><span class="seal" aria-hidden="true">星</span>STARLIGHT</router-link>

      <nav aria-label="管理后台">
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
        <span class="who">{{ store.user?.nickname || '管理员' }}</span>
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
  { to: '/admin/dashboard', label: '数据统计', en: 'Stats' },
  { to: '/admin/merchants', label: '商家管理', en: 'Merchants' },
  { to: '/admin/products', label: '商品审核', en: 'Review' },
  { to: '/admin/users', label: '用户管理', en: 'Users' },
  { to: '/admin/categories', label: '分类管理', en: 'Categories' },
  { to: '/admin/comments', label: '评价管理', en: 'Reviews' },
  { to: '/admin/notices', label: '公告管理', en: 'Notices' },
  { to: '/admin/settings', label: '系统设置', en: 'Settings' },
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

/* 八项分区：桌面收一点内边距，别把命令栏挤到第二行 */
@media (min-width: 901px) {
  .ef-cmdbar nav a {
    padding: 0.3rem 0.95rem 0.3rem 0.7rem;
  }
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
