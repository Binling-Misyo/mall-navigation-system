<template>
  <div v-loading="loading" class="page-container detail-page">
    <!-- 面包屑 -->
    <p class="ef-crumb ef-field">
      <router-link to="/">首页</router-link>
      <router-link to="/merchants">逛商家</router-link>
      <span>{{ merchant?.name || '商家详情' }}</span>
    </p>

    <template v-if="merchant">
      <article class="page-card detail-sheet">
        <!-- ① 店铺头部信息 -->
        <header class="head">
          <div class="head-top">
            <div class="head-main">
              <LogoAvatar :src="merchant.logo" :name="merchant.name" :size="88" />
              <div class="head-info">
                <p class="ef-eyebrow slash">No.{{ String(merchant.id).padStart(3, '0') }}</p>
                <div class="name-line">
                  <h1 class="shop-name">{{ merchant.name }}</h1>
                  <el-tag v-if="merchant.category_name" effect="plain" class="category-tag">
                    {{ merchant.category_name }}
                  </el-tag>
                </div>
                <div class="ef-tri ef-in-sweep" aria-hidden="true"><i></i><i></i><i></i></div>
                <div class="rating-line">
                  <el-rate :model-value="Number(merchant.rating) || 0" disabled />
                  <span class="ef-field rating-score">{{ formatRating(merchant.rating) }} 分</span>
                </div>
                <ul class="ef-facts ef-field">
                  <li>{{ merchant.comment_count || 0 }} 条评价</li>
                  <li>{{ merchant.favorite_count || 0 }} 人收藏</li>
                </ul>
              </div>
            </div>

            <div class="head-actions">
              <el-button
                class="fav-btn"
                :class="{ 'is-fav': merchant.favorited }"
                :loading="favoriteBusy"
                @click="toggleFavorite"
              >
                <el-icon><StarFilled v-if="merchant.favorited" /><Star v-else /></el-icon>
                {{ merchant.favorited ? '已收藏' : '收藏' }}
              </el-button>
              <el-button type="primary" class="nav-btn" @click="goNavigation">
                <el-icon><Guide /></el-icon>
                路线导航
              </el-button>
            </div>
          </div>

          <dl class="meta-grid">
            <div class="meta-item">
              <dt class="ef-field">位置</dt>
              <dd>{{ floorText }}</dd>
            </div>
            <div class="meta-item">
              <dt class="ef-field">营业时间</dt>
              <dd>{{ merchant.opening_hours || '营业时间待完善' }}</dd>
            </div>
            <div class="meta-item">
              <dt class="ef-field">电话</dt>
              <dd>{{ merchant.phone || '暂无联系电话' }}</dd>
            </div>
            <div class="meta-item">
              <dt class="ef-field">地址</dt>
              <dd>{{ merchant.address || '地址待完善' }}</dd>
            </div>
          </dl>
        </header>

        <!-- ② 在售商品（仅审核通过且上架）：详情页优先展示 -->
        <section id="products" class="sec">
          <h2 class="sec-head">
            <span class="ef-pair"><span class="ef-eyebrow">Products</span><span>在售商品</span></span>
            <span v-if="products.length" class="ef-field sec-count">{{ products.length }} 件</span>
          </h2>
          <div v-if="products.length" class="product-grid">
            <div
              v-for="(item, index) in products"
              :key="item.id"
              class="product-item ef-in-come"
              :style="{ '--i': Math.min(index, 6) }"
            >
              <el-image v-if="item.image" :src="item.image" :alt="item.name" fit="cover" class="product-img">
                <template #error>
                  <div class="img-fallback product-fallback"><el-icon><Goods /></el-icon></div>
                </template>
              </el-image>
              <div v-else class="img-fallback product-fallback"><el-icon><Goods /></el-icon></div>
              <div class="product-info">
                <div class="product-name" :title="item.name">{{ item.name }}</div>
                <div class="price-tag product-price">¥{{ Number(item.price || 0).toFixed(2) }}</div>
                <div v-if="item.description" class="product-desc text-muted">{{ item.description }}</div>
              </div>
            </div>
          </div>
          <p v-else class="ef-empty">商家暂无在售商品，敬请期待</p>
        </section>

        <!-- ③ 实景图（无图片时 logo 兜底，再无则首字占位） -->
        <section class="sec">
          <h2 class="sec-head">
            <span class="ef-pair"><span class="ef-eyebrow">Photos</span><span>实景图</span></span>
            <span v-if="carouselImages.length" class="ef-field sec-count">{{ carouselImages.length }} 张</span>
          </h2>
          <el-carousel v-if="carouselImages.length" :height="'340px'" indicator-position="outside">
            <el-carousel-item v-for="(img, index) in carouselImages" :key="index">
              <img :src="img" :alt="`${merchant.name} 实景图 ${index + 1}`" class="carousel-img" />
            </el-carousel-item>
          </el-carousel>
          <div v-else class="img-fallback carousel-placeholder">
            <span class="placeholder-char">{{ firstChar(merchant.name) }}</span>
            <span class="placeholder-text">暂无店铺实景图</span>
          </div>
        </section>

        <!-- ④ 优惠活动 -->
        <section class="sec">
          <h2 class="sec-head">
            <span class="ef-pair"><span class="ef-eyebrow">Offers</span><span>优惠活动</span></span>
            <span v-if="merchant.promotions?.length" class="ef-field sec-count">{{ merchant.promotions.length }} 条</span>
          </h2>
          <ul v-if="merchant.promotions?.length" class="promo-list">
            <li v-for="promo in merchant.promotions" :key="promo.id" class="promo-item">
              <div class="promo-head">
                <span class="ef-state is-alert">优惠</span>
                <span class="promo-title">{{ promo.title }}</span>
                <span v-if="promo.start_at || promo.end_at" class="ef-field promo-period">
                  {{ promo.start_at ? formatDate(promo.start_at) : '即日起' }} ~
                  {{ promo.end_at ? formatDate(promo.end_at) : '长期有效' }}
                </span>
              </div>
              <p class="promo-content">{{ promo.content }}</p>
            </li>
          </ul>
          <p v-else class="ef-empty">商家暂无优惠活动，敬请期待</p>
        </section>

        <!-- ⑤ 店铺简介 -->
        <section class="sec">
          <h2 class="sec-head">
            <span class="ef-pair"><span class="ef-eyebrow">About</span><span>店铺简介</span></span>
          </h2>
          <p v-if="merchant.description" class="ef-prose intro-content">{{ merchant.description }}</p>
          <p v-else class="ef-empty">商家还没有填写简介</p>
        </section>

        <!-- ⑥ 地图位置 -->
        <section class="sec">
          <h2 class="sec-head">
            <span class="ef-pair"><span class="ef-eyebrow">Location</span><span>地图位置</span></span>
          </h2>
          <AmapView
            v-if="merchant.lng && merchant.lat"
            :lng="merchant.lng"
            :lat="merchant.lat"
            :name="merchant.name"
            :address="merchant.address"
            height="280px"
          />
          <p v-else class="ef-empty">商家暂未标注地图坐标</p>
          <div class="map-foot">
            <ul class="ef-facts ef-field">
              <li>{{ floorText }}</li>
              <li v-if="distanceText">{{ distanceText }}</li>
            </ul>
            <button type="button" class="ef-btn small" @click="goNavigation">查看路线</button>
          </div>
        </section>

        <!-- ⑦ 评价区 -->
        <section id="comment-form" class="sec">
          <h2 class="sec-head">
            <span class="ef-pair"><span class="ef-eyebrow">Reviews</span><span>用户评价</span></span>
            <span :key="commentTotal" class="ef-field sec-count" data-fx-load>评价共 {{ commentTotal }} 条</span>
          </h2>

          <!-- 评分汇总 -->
          <div class="score-bar">
            <div class="score-main">
              <span :key="formatRating(merchant.rating)" class="score-number" data-fx-load>
                {{ formatRating(merchant.rating) }}
              </span>
              <div class="score-side">
                <span class="ef-field score-label">综合评分</span>
                <el-rate :model-value="Number(merchant.rating) || 0" disabled />
                <span class="text-muted">基于 {{ merchant.comment_count || 0 }} 条评价</span>
              </div>
            </div>
            <el-button type="primary" plain class="write-btn" @click="scrollToCommentForm">
              <el-icon><EditPen /></el-icon>
              写评价
            </el-button>
          </div>

          <!-- 发表评价：仅登录用户，且同一商家仅一条 -->
          <div v-if="store.isLoggedIn" class="comment-form">
            <template v-if="!alreadyCommented">
              <div class="form-rate-line">
                <span class="ef-field form-label">评分</span>
                <el-rate v-model="ratingForm.rating" />
              </div>
              <el-input
                v-model="ratingForm.content"
                type="textarea"
                :rows="3"
                maxlength="500"
                show-word-limit
                placeholder="说说你的到店体验（至少 5 个字，如位置好不好找、服务如何…）"
              />
              <div class="form-actions">
                <el-button type="primary" :loading="submitting" @click="submitComment">发表评价</el-button>
              </div>
            </template>
            <el-alert
              v-else
              type="info"
              :closable="false"
              show-icon
              title="你已评价过该商家"
              description="同一商家仅支持一条评价。如需修改，可先在「个人中心 · 我的评价」删除旧评价，再回到本页重新发表。"
            />
          </div>
          <el-alert v-else type="info" :closable="false" show-icon title="登录后可发表评价">
            <template #default>
              <el-button link type="primary" @click="goLogin">立即登录</el-button>
            </template>
          </el-alert>

          <!-- 评价列表 -->
          <div v-loading="commentLoading" class="comment-list">
            <div
              v-for="(comment, index) in comments"
              :key="comment.id"
              class="comment-item ef-in-come"
              :style="{ '--i': Math.min(index, 6) }"
            >
              <el-avatar :size="42" :src="comment.user?.avatar || ''" class="comment-avatar">
                {{ (comment.user?.nickname || '客').slice(0, 1) }}
              </el-avatar>
              <div class="comment-body">
                <div class="comment-top">
                  <span class="comment-user">{{ comment.user?.nickname || '匿名用户' }}</span>
                  <el-rate :model-value="Number(comment.rating) || 0" disabled size="small" />
                  <span class="comment-time text-muted">{{ formatDateTime(comment.created_at) }}</span>
                  <el-button
                    v-if="isMyComment(comment)"
                    link
                    type="danger"
                    size="small"
                    class="delete-btn"
                    @click="removeMyComment(comment)"
                  >
                    删除
                  </el-button>
                </div>
                <p class="comment-content">{{ comment.content }}</p>
                <div v-if="comment.reply" class="comment-reply">
                  <span class="reply-label">商家回复：</span>{{ comment.reply }}
                  <span class="reply-time text-muted">{{ formatDateTime(comment.replied_at) }}</span>
                </div>
              </div>
            </div>

            <el-empty v-if="!comments.length && !commentLoading" description="暂无评价，快来抢沙发" :image-size="80" />
          </div>

          <div v-if="commentTotal > COMMENT_PAGE_SIZE" class="comment-pager">
            <el-pagination
              background
              layout="prev, pager, next"
              :total="commentTotal"
              :page-size="COMMENT_PAGE_SIZE"
              :current-page="commentPage"
              @current-change="onCommentPageChange"
            />
          </div>
        </section>
      </article>
    </template>

    <!-- 商家不存在 / 不可见 -->
    <el-empty v-else-if="!loading" description="商家不存在或暂未营业">
      <el-button type="primary" plain @click="$router.push('/merchants')">返回商家列表</el-button>
    </el-empty>
  </div>
</template>

<!--
  商家详情页
  - 头部信息卡：Logo、名称、分类、评分、楼层铺位、营业时间、电话、地址、收藏、路线导航
  - 图片轮播（images 优先，logo 兜底，无图用首字占位）
  - 优惠活动 / 在售商品（仅审核通过且上架）/ 店铺简介 / 地图位置（AmapView 无 Key 自动降级占位）
  - 评价区：评分汇总 + 分页列表（含商家回复）+ 登录用户发表/删除自己的评价
  - 进入页面时：登录用户静默上报浏览记录（POST /api/user/history/{id}）
-->
<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { getMerchantComments, getMerchantDetail, getMerchantProducts } from '../../api/public'
import { addFavorite, createComment, deleteComment, getMyComments, recordHistory, removeFavorite } from '../../api/userCenter'
import { useUserStore } from '../../stores/user'
import { useLocationStore } from '../../stores/location'
import { distanceMeters } from '../../utils/geo'
import AmapView from '../../components/portal/AmapView.vue'
import LogoAvatar from '../../components/portal/LogoAvatar.vue'
import { firstChar, formatDate, formatDateTime, formatDistance, formatRating } from '../../components/portal/format'

const COMMENT_PAGE_SIZE = 5

const route = useRoute()
const router = useRouter()
const store = useUserStore()
const locationStore = useLocationStore()

/** 当前路由中的商家 id（数字） */
const merchantId = computed(() => Number(route.params.id))

const merchant = ref(null)
const loading = ref(false)
const favoriteBusy = ref(false)

// ———— 在售商品 ————
const products = ref([])

// ———— 评价状态 ————
const comments = ref([])
const commentTotal = ref(0)
const commentPage = ref(1)
const commentLoading = ref(false)
const submitting = ref(false)
const alreadyCommented = ref(false)
const myCommentId = ref(null)
const ratingForm = ref({ rating: 5, content: '' })

/** 展示用：楼层 · 铺位 */
const floorText = computed(() => {
  if (!merchant.value) return ''
  const parts = [merchant.value.floor_no, merchant.value.shop_no].filter(Boolean)
  return parts.length ? parts.join(' · ') : '位置待完善'
})

/** 距当前位置的直线距离文案 */
const distanceText = computed(() => {
  const target = merchant.value
  if (!target?.lng || !target?.lat) return ''
  const meters = distanceMeters(
    locationStore.location.lng,
    locationStore.location.lat,
    Number(target.lng),
    Number(target.lat)
  )
  return Number.isFinite(meters) ? `距我 ${formatDistance(meters)}` : ''
})

/** 轮播图：商家实景图优先，无图则用 Logo 兜底 */
const carouselImages = computed(() => {
  const data = merchant.value
  if (!data) return []
  if (Array.isArray(data.images) && data.images.length) return data.images
  return data.logo ? [data.logo] : []
})

// ———— 数据加载 ————
async function loadMerchant() {
  loading.value = true
  try {
    merchant.value = await getMerchantDetail(merchantId.value)
    // 浏览记录上报：仅登录用户，失败静默（不影响页面）
    if (store.isLoggedIn) {
      recordHistory(merchantId.value)
    }
  } catch (e) {
    merchant.value = null
  } finally {
    loading.value = false
  }
}

async function loadProducts() {
  try {
    products.value = (await getMerchantProducts(merchantId.value)) || []
  } catch (e) {
    products.value = []
  }
}

async function loadComments() {
  commentLoading.value = true
  try {
    const data = await getMerchantComments(merchantId.value, {
      page: commentPage.value,
      page_size: COMMENT_PAGE_SIZE
    })
    comments.value = data?.list || []
    commentTotal.value = data?.total || 0
  } catch (e) {
    comments.value = []
    commentTotal.value = 0
  } finally {
    commentLoading.value = false
  }
}

/**
 * 检查当前用户是否已评价过本店
 * 接口未直接提供「是否已评价」标记，这里通过「我的评价」首页（最多 50 条）反查，
 * 用于提前展示提示并记录评论 id（支持在详情页直接删除自己的评价）
 */
async function loadMyCommentState() {
  if (!store.isLoggedIn) return
  try {
    const data = await getMyComments({ page: 1, page_size: 50 })
    const mine = (data?.list || []).find((item) => Number(item.merchant_id) === merchantId.value)
    alreadyCommented.value = Boolean(mine)
    myCommentId.value = mine ? mine.id : null
  } catch (e) {
    // 反查失败不影响浏览评价
  }
}

/** 静默刷新商家评分信息（发表/删除评价后同步星级与数量） */
async function refreshMerchantQuietly() {
  try {
    const fresh = await getMerchantDetail(merchantId.value)
    merchant.value = { ...merchant.value, ...fresh }
  } catch (e) {
    /* 忽略 */
  }
}

// ———— 收藏 ————
async function toggleFavorite() {
  if (!store.isLoggedIn) {
    goLogin()
    return
  }
  if (favoriteBusy.value) return
  favoriteBusy.value = true
  try {
    if (merchant.value.favorited) {
      await removeFavorite(merchantId.value)
      merchant.value.favorited = false
      merchant.value.favorite_count = Math.max((merchant.value.favorite_count || 1) - 1, 0)
      ElMessage.success('已取消收藏')
    } else {
      await addFavorite(merchantId.value)
      merchant.value.favorited = true
      merchant.value.favorite_count = (merchant.value.favorite_count || 0) + 1
      ElMessage.success('收藏成功')
    }
  } catch (e) {
    // 409 = 已收藏（多端状态不同步），以服务端为准修正按钮状态
    if (e.response?.status === 409) merchant.value.favorited = true
  } finally {
    favoriteBusy.value = false
  }
}

// ———— 评价操作 ————
function isMyComment(comment) {
  return Boolean(store.user && Number(comment.user?.id) === Number(store.user.id))
}

async function submitComment() {
  if (!store.isLoggedIn) {
    goLogin()
    return
  }
  const content = ratingForm.value.content.trim()
  if (!ratingForm.value.rating) {
    ElMessage.warning('请先选择评分')
    return
  }
  if (content.length < 5) {
    ElMessage.warning('评价内容至少 5 个字')
    return
  }

  submitting.value = true
  try {
    await createComment({ merchant_id: merchantId.value, rating: ratingForm.value.rating, content })
    ElMessage.success('评价发表成功')
    ratingForm.value = { rating: 5, content: '' }
    alreadyCommented.value = true
    commentPage.value = 1
    await Promise.all([loadComments(), loadMyCommentState(), refreshMerchantQuietly()])
  } catch (e) {
    // 409：同一商家仅一条评价（错误提示已由 http.js 弹出），切换为提示态
    if (e.response?.status === 409) {
      alreadyCommented.value = true
      loadMyCommentState()
    }
  } finally {
    submitting.value = false
  }
}

async function removeMyComment(comment) {
  try {
    await ElMessageBox.confirm('确定删除这条评价吗？删除后不可恢复。', '删除评价', {
      type: 'warning',
      confirmButtonText: '删除',
      cancelButtonText: '取消'
    })
  } catch (e) {
    return // 用户取消
  }
  try {
    await deleteComment(comment.id)
    ElMessage.success('评价已删除')
    myCommentId.value = null
    alreadyCommented.value = false
    // 删除当前页最后一条时回退一页
    if (comments.value.length === 1 && commentPage.value > 1) {
      commentPage.value -= 1
    }
    await Promise.all([loadComments(), refreshMerchantQuietly()])
  } catch (e) {
    /* 错误提示由 http.js 统一处理 */
  }
}

function onCommentPageChange(nextPage) {
  commentPage.value = nextPage
  loadComments()
}

// ———— 跳转辅助 ————
function goLogin() {
  router.push({ path: '/login', query: { redirect: route.fullPath } })
}

/** 路线导航仅登录用户可用：游客点击时提示需要登录，确认后跳转登录页 */
function goNavigation() {
  if (!store.isLoggedIn) {
    ElMessageBox.confirm('登录后才能使用路线导航功能，是否前往登录？', '需要登录', {
      confirmButtonText: '去登录',
      cancelButtonText: '再逛逛',
      type: 'info'
    })
      .then(() => goLogin())
      .catch(() => {})
    return
  }
  router.push(`/navigate/${merchantId.value}`)
}

function scrollToCommentForm() {
  document.getElementById('comment-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

// 路由参数变化（从详情跳另一详情）时重载全部数据
watch(
  () => route.params.id,
  () => {
    if (!route.params.id) return
    commentPage.value = 1
    alreadyCommented.value = false
    myCommentId.value = null
    loadMerchant()
    loadProducts()
    loadComments()
    loadMyCommentState()
  }
)

onMounted(() => {
  loadMerchant()
  loadProducts()
  loadComments()
  loadMyCommentState()
})
</script>

<style scoped>
.detail-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.detail-sheet {
  padding: clamp(1.25rem, 3vw, 2rem);
}

/* ———— ① 店铺头部信息 ———— */
.head {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.head-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1.5rem;
  flex-wrap: wrap;
}

.head-main {
  display: flex;
  gap: 1.25rem;
  min-width: 0;
  flex: 1 1 22rem;
}

.head-info {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  min-width: 0;
  flex: 1;
}

.name-line {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.shop-name {
  margin: 0;
  font-size: clamp(1.5rem, 4vw, var(--ef-t-title));
  font-weight: 800;
  line-height: 1.2;
}

.head-info .ef-tri {
  max-width: 20rem;
}

.rating-line {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.rating-score {
  color: var(--ef-ink);
  font-weight: 700;
}

.head-actions {
  display: flex;
  gap: 0.5rem;
  flex: none;
  flex-wrap: wrap;
}

/* 已收藏 = 选中态：墨色实心 */
.fav-btn.is-fav {
  background: var(--ef-ink);
  color: var(--ef-panel);
}

.fav-btn.is-fav:hover,
.fav-btn.is-fav:focus-visible {
  background: var(--ef-ink);
  color: var(--ef-on-signal);
}

.meta-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 14rem), 1fr));
  gap: 0.75rem 1.5rem;
  margin: 0;
  padding-top: 1.25rem;
  border-top: 1px solid var(--ef-rule);
}

.meta-item {
  display: grid;
  gap: 0.1rem;
  min-width: 0;
}

.meta-item dt,
.meta-item dd {
  margin: 0;
}

.meta-item dd {
  word-break: break-word;
}

/* ———— 通用分区 ———— */
.sec {
  margin-top: 2.5rem;
}

.sec-head {
  display: flex;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 0.25rem 1rem;
  margin: 0 0 1rem;
  padding-bottom: 0.5rem;
  border-bottom: 1px solid var(--ef-ink);
  font-size: var(--ef-t-h2);
}

.sec-count {
  margin-left: auto;
}

.sec .ef-empty {
  margin: 0;
}

/* 触控目标不低于 40px */
.sec .ef-btn.small {
  min-height: 2.5rem;
}

.detail-sheet :deep(.el-button.is-link) {
  min-height: 2.5rem;
}

/* ———— ② 在售商品 ———— */
.product-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 13rem), 1fr));
  gap: 1px;
  background: var(--ef-rule);
  border: 1px solid var(--ef-rule);
}

.product-item {
  display: flex;
  flex-direction: column;
  min-width: 0;
  background: var(--ef-panel);
}

.product-img {
  display: block;
  width: 100%;
  height: 8rem;
}

.product-fallback {
  width: 100%;
  height: 8rem;
  font-size: 1.6rem;
}

.product-info {
  display: grid;
  gap: 0.25rem;
  padding: 0.75rem 0.85rem 0.9rem;
}

.product-name {
  font-weight: 700;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.product-price {
  font-size: 1rem;
}

.product-desc {
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  overflow: hidden;
}

/* ———— ③ 实景图 ———— */
.carousel-img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.carousel-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  height: 18rem;
}

.placeholder-char {
  font-size: 3.5rem;
  font-weight: 800;
  line-height: 1;
  color: var(--ef-ink);
}

.placeholder-text {
  color: var(--ef-ink-2);
  font-size: var(--ef-t-field);
}

/* ———— ④ 优惠活动 ———— */
.promo-list {
  list-style: none;
  margin: 0;
  padding: 0;
  border-top: 1px solid var(--ef-rule);
}

.promo-item {
  padding: 0.9rem 0;
  border-bottom: 1px solid var(--ef-rule);
}

.promo-head {
  display: flex;
  align-items: baseline;
  gap: 0.5rem 0.75rem;
  flex-wrap: wrap;
}

.promo-title {
  font-weight: 700;
}

.promo-period {
  margin-left: auto;
}

.promo-content {
  margin: 0.4rem 0 0;
  line-height: 1.75;
  color: var(--ef-ink-2);
  white-space: pre-wrap;
  word-break: break-word;
}

/* ———— ⑤ 店铺简介 ———— */
.intro-content {
  margin: 0;
  white-space: pre-wrap;
  word-break: break-word;
}

/* ———— ⑥ 地图位置 ———— */
.map-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
  margin-top: 1rem;
}

/* ———— ⑦ 评价区 ———— */
#comment-form {
  scroll-margin-top: 5.5rem;
}

.score-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
  padding-bottom: 1rem;
  border-bottom: 1px solid var(--ef-rule);
}

.score-main {
  display: flex;
  align-items: center;
  gap: 1.25rem;
  min-width: 0;
}

.score-number {
  font-size: 2.75rem;
  font-stretch: var(--ef-wide);
  font-weight: 800;
  line-height: 1;
  font-variant-numeric: tabular-nums;
}

.score-side {
  display: grid;
  gap: 0.2rem;
}

.score-label {
  color: var(--ef-ink);
  font-weight: 600;
}

.comment-form {
  margin: 1rem 0 1.5rem;
  padding: 1rem;
  border: 1px solid var(--ef-rule);
  background: var(--ef-paper);
}

.form-rate-line {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 0.75rem;
}

.form-label {
  color: var(--ef-ink);
  font-weight: 600;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  margin-top: 0.75rem;
}

.comment-list {
  display: flex;
  flex-direction: column;
  min-height: 7.5rem;
  margin-top: 1rem;
}

.comment-item {
  display: flex;
  gap: 0.9rem;
  padding: 1rem 0;
  border-bottom: 1px solid var(--ef-rule);
}

.comment-item:last-child {
  border-bottom: 0;
}

.comment-avatar {
  flex: none;
}

.comment-body {
  flex: 1;
  min-width: 0;
}

.comment-top {
  display: flex;
  align-items: center;
  gap: 0.5rem 0.75rem;
  flex-wrap: wrap;
}

.comment-user {
  font-weight: 700;
}

.comment-time {
  font-size: var(--ef-t-field);
}

.delete-btn {
  margin-left: auto;
}

.comment-content {
  margin: 0.5rem 0 0;
  line-height: 1.8;
  white-space: pre-wrap;
  word-break: break-word;
}

.comment-reply {
  margin-top: 0.75rem;
  padding: 0.6rem 0.8rem;
  border-left: 3px solid var(--ef-ink);
  background: var(--ef-paper);
  font-size: var(--ef-t-field);
  line-height: 1.75;
}

.reply-label {
  font-weight: 700;
}

.reply-time {
  margin-left: 0.5rem;
}

.comment-pager {
  display: flex;
  justify-content: center;
  margin-top: 1rem;
}

/* ———— 响应式 ———— */
@media (max-width: 640px) {
  .head-main {
    flex-direction: column;
  }

  .head-actions {
    width: 100%;
  }

  .head-actions .el-button {
    flex: 1;
  }

  .write-btn {
    width: 100%;
  }
}
</style>
