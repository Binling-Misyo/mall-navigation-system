<template>
  <div class="portal">
    <div class="ef-tri ef-in-sweep" aria-hidden="true"><i></i><i></i><i></i></div>

    <header class="portal-header">
      <div class="header-inner">
        <router-link to="/" class="brand">
          <span class="seal" aria-hidden="true">星</span>
          <span class="brand-text">
            <span class="ef-eyebrow">Starlight Mall</span>
            <span class="brand-name">星光购物中心</span>
          </span>
        </router-link>

        <nav class="nav" aria-label="主导航">
          <router-link to="/" class="nav-item" :aria-current="$route.path === '/' ? 'page' : undefined">
            <small>Home</small>首页
          </router-link>
          <router-link
            to="/merchants"
            class="nav-item"
            :aria-current="$route.path.startsWith('/merchants') ? 'page' : undefined"
          >
            <small>Merchants</small>逛商家
          </router-link>
        </nav>

        <div class="actions">
          <button type="button" class="ef-chip location-chip" title="选择当前位置" @click="locationPickerVisible = true">
            <el-icon><Location /></el-icon>
            <span class="location-name">{{ locationStore.location.name }}</span>
            <span class="location-city">{{ locationStore.location.city }}</span>
          </button>

          <button type="button" class="ef-btn small theme-toggle" :aria-pressed="isDark" @click="onToggleTheme">
            {{ isDark ? '浅色' : '深色' }}
          </button>

          <template v-if="store.isLoggedIn">
            <el-dropdown @command="onCommand">
              <span class="user-chip">
                <el-avatar :size="30" :src="store.user?.avatar || ''">{{ (store.user?.nickname || 'U').slice(0, 1) }}</el-avatar>
                <span class="nickname">{{ store.user?.nickname }}</span>
                <el-icon><ArrowDown /></el-icon>
              </span>
              <template #dropdown>
                <el-dropdown-menu>
                  <el-dropdown-item command="user">个人中心</el-dropdown-item>
                  <el-dropdown-item v-if="store.isMerchant" command="merchant">商家后台</el-dropdown-item>
                  <el-dropdown-item v-if="store.isAdmin" command="admin">管理后台</el-dropdown-item>
                  <el-dropdown-item divided command="logout">退出登录</el-dropdown-item>
                </el-dropdown-menu>
              </template>
            </el-dropdown>
          </template>
          <template v-else>
            <router-link to="/login" class="ef-btn small">登录</router-link>
            <router-link to="/register" class="ef-btn small go">注册</router-link>
          </template>
        </div>
      </div>
    </header>

    <main class="portal-main">
      <router-view />
    </main>

    <footer class="portal-footer">
      <div class="footer-inner">
        <p class="ef-pair">
          <span class="ef-eyebrow slash">Mall Navigation</span>
          <span>星光购物中心 · 线下购物导航系统</span>
        </p>
        <p class="ef-field">《移动应用服务器编程》课程作业 │ 仅供学习演示</p>
      </div>
    </footer>

    <LocationPicker v-model="locationPickerVisible" />
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useUserStore } from '../stores/user'
import { useLocationStore } from '../stores/location'
import { currentTheme, toggleTheme } from '../lib/ef/runtime'
import LocationPicker from '../components/portal/LocationPicker.vue'

const router = useRouter()
const store = useUserStore()
const locationStore = useLocationStore()
const locationPickerVisible = ref(false)
const isDark = ref(currentTheme() === 'dark')

function onToggleTheme() {
  toggleTheme()
  isDark.value = currentTheme() === 'dark'
}

onMounted(() => {
  isDark.value = currentTheme() === 'dark'
})

async function onCommand(command) {
  if (command === 'user') router.push('/user')
  else if (command === 'merchant') router.push('/merchant-console')
  else if (command === 'admin') router.push('/admin')
  else if (command === 'logout') {
    await store.logout()
    router.push('/login')
  }
}
</script>

<style scoped>
.portal {
  min-height: 100dvh;
  display: flex;
  flex-direction: column;
}

/* 顶栏不填色、不加投影，下面一条细线 */
.portal-header {
  position: sticky;
  top: 0;
  z-index: 100;
  background: var(--ef-paper);
  border-bottom: 1px solid var(--ef-ink);
}

.header-inner {
  max-width: var(--ef-page-max);
  margin: 0 auto;
  padding: 0 var(--ef-pad);
  min-height: 4rem;
  display: flex;
  align-items: stretch;
  gap: 0 1.5rem;
}

.brand {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  padding-block: 0.6rem;
  flex: none;
}

.seal {
  display: grid;
  place-items: center;
  width: 2.25rem;
  height: 2.25rem;
  flex: none;
  background: linear-gradient(-45deg, transparent calc(0.45rem * var(--ef-cut-k)), var(--ef-ink) calc(0.45rem * var(--ef-cut-k) + 0.5px));
  color: var(--ef-panel);
  font-size: 1.05rem;
  font-weight: 800;
  line-height: 1;
}

.brand-text {
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
  line-height: 1.15;
}

.brand-name {
  font-size: 1rem;
  font-weight: 800;
  white-space: nowrap;
}

/* 导航：当前项整格强调色 + 切角 */
.nav {
  display: flex;
  align-items: stretch;
  margin-right: auto;
}

.nav-item {
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 0.3rem 1.15rem 0.3rem 0.8rem;
  min-height: 3.4rem;
  color: var(--ef-ink-2);
  font-weight: 600;
  line-height: 1.3;
  transition: background-color 0.15s;
}

.nav-item small {
  font-family: var(--ef-font-ui);
  font-size: 0.6rem;
  font-stretch: var(--ef-wider);
  font-weight: 600;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  opacity: 0.75;
}

.nav-item:hover {
  color: var(--ef-ink);
  background: var(--ef-chip);
}

.nav-item[aria-current='page'] {
  color: var(--ef-on-signal);
  font-weight: 700;
  background: linear-gradient(-45deg, transparent calc(var(--ef-cut) + 2px), var(--ef-signal) calc(var(--ef-cut) + 2.5px));
}

.nav-item[aria-current='page'] small {
  color: var(--ef-on-signal);
  opacity: 1;
}

.actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex: none;
}

.location-chip {
  max-width: 15rem;
  gap: 0.35rem;
  min-height: 2.25rem;
  cursor: pointer;
  color: var(--ef-ink);
}

.location-chip .el-icon {
  flex: none;
  font-size: 0.9rem;
}

.location-name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.location-city {
  flex: none;
  color: var(--ef-ink-2);
  font-size: 0.72rem;
}

.user-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  min-height: 2.25rem;
  padding: 0 0.5rem;
  cursor: pointer;
  font-size: 0.85rem;
  font-weight: 600;
  border: 1px solid var(--ef-rule);
}

.user-chip:hover {
  background: var(--ef-chip);
}

.nickname {
  max-width: 7.5rem;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.portal-main {
  flex: 1;
  min-width: 0;
}

.portal-footer {
  border-top: 1px solid var(--ef-rule);
  background: var(--ef-paper);
}

.footer-inner {
  max-width: var(--ef-page-max);
  margin: 0 auto;
  padding: 1.5rem var(--ef-pad) 2rem;
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 0.75rem 1.5rem;
}

.footer-inner p {
  margin: 0;
}

.footer-inner .ef-pair > :last-child {
  font-size: 0.95rem;
  font-weight: 800;
}

/* 窄屏：导航另起一行整行排布，避免横向溢出 */
@media (max-width: 860px) {
  .header-inner {
    flex-wrap: wrap;
    gap: 0 0.75rem;
    padding-top: 0.35rem;
  }

  .nav {
    order: 3;
    width: 100%;
    margin-right: 0;
    border-top: 1px solid var(--ef-rule);
  }

  .nav-item {
    flex: 1;
    min-height: 2.75rem;
    padding: 0.25rem 0.6rem;
  }

  .actions {
    margin-left: auto;
  }

  .location-city {
    display: none;
  }

  .location-chip {
    max-width: 8.5rem;
  }
}

@media (max-width: 520px) {
  .header-inner {
    gap: 0 0.5rem;
  }

  .brand {
    padding-block: 0.4rem;
  }

  .brand-text {
    display: none;
  }

  .actions {
    gap: 0.3rem;
  }

  .nickname {
    display: none;
  }

  .location-chip {
    max-width: 5.75rem;
    min-height: 2.5rem;
  }

  .theme-toggle {
    padding-inline: 0.5rem;
  }

  .nav-item {
    min-height: 2.75rem;
  }
}
</style>
