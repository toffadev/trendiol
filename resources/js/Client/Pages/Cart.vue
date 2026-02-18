<script setup>
import { ref, computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import MainLayout from '@client/Layouts/MainLayout.vue'
import { Link } from '@inertiajs/vue3'

defineOptions({ layout: MainLayout })

const props = defineProps({
  cartItems: {
    type: Array,
    default: () => []
  },
  summary: {
    type: Object,
    default: () => ({
      subtotal: 0,
      shipping: 0,
      tax: 0,
      total: 0
    })
  },
  recommendedProducts: {
    type: Array,
    default: () => []
  }
})

const updatingItems  = ref(new Set())
const addingToCart   = ref(new Set())
const favorites      = ref(new Set())
const promoCode      = ref('')
const applyingPromo  = ref(false)

// ── Toast ──────────────────────────────────────────────────────────────────
const showNotification    = ref(false)
const notificationMessage = ref('')
const notificationType    = ref('success')

const showToast = (message, type = 'success') => {
  notificationMessage.value = message
  notificationType.value    = type
  showNotification.value    = true
  setTimeout(() => { showNotification.value = false }, 3000)
}

// ── Modal confirmation suppression ────────────────────────────────────────
const showClearModal    = ref(false)
const showRemoveModal   = ref(false)
const itemToRemoveId    = ref(null)

const askClearCart = () => {
  showClearModal.value = true
}

const confirmClearCart = () => {
  showClearModal.value = false
  router.delete(route('cart.clear'), {
    preserveScroll: true,
    onSuccess: () => showToast('Votre panier a été vidé.'),
    onError:   () => showToast('Une erreur est survenue.', 'error'),
  })
}

const askRemoveItem = (cartId) => {
  itemToRemoveId.value  = cartId
  showRemoveModal.value = true
}

const confirmRemoveItem = () => {
  showRemoveModal.value = false
  router.delete(route('cart.destroy', itemToRemoveId.value), {
    preserveScroll: true,
    onSuccess: () => showToast('Article retiré du panier.'),
    onError:   () => showToast('Une erreur est survenue.', 'error'),
  })
  itemToRemoveId.value = null
}
// ──────────────────────────────────────────────────────────────────────────

// ─── Code promo actif (shared prop) ───────────────────────────────────────
const page            = usePage()
const activePromoCode = computed(() => page.props.activePromoCode)

const applyActivePromoCode = () => {
  if (activePromoCode.value) {
    promoCode.value = activePromoCode.value.code
  }
}

const isEmpty = computed(() => props.cartItems.length === 0)

const freeShippingProgress = computed(() => {
  const target = 50
  const percentage = Math.min((props.summary.subtotal / target) * 100, 100)
  return {
    percentage,
    remaining: Math.max(target - props.summary.subtotal, 0)
  }
})

const updateQuantity = (cartId, newQuantity) => {
  if (newQuantity < 1) return
  updatingItems.value.add(cartId)
  router.put(route('cart.update', cartId),
    { quantity: newQuantity },
    {
      preserveScroll: true,
      onSuccess: () => showToast('Panier mis à jour.'),
      onError:   () => showToast('Une erreur est survenue.', 'error'),
      onFinish:  () => { updatingItems.value.delete(cartId) }
    }
  )
}

const applyPromoCode = () => {
  if (!promoCode.value.trim()) return
  applyingPromo.value = true
  setTimeout(() => {
    applyingPromo.value = false
    showToast('La fonctionnalité de code promo sera bientôt disponible !', 'error')
  }, 500)
}

const quickAddToCart = (product) => {
  if (product.has_sizes) {
    router.visit(route('product.show', product.slug))
    return
  }
  addingToCart.value.add(product.id)
  router.post(route('cart.store'), {
    product_id: product.id,
    quantity:   1,
    size:       null,
    color:      null,
  }, {
    preserveScroll: true,
    onSuccess: () => showToast('Article ajouté au panier.'),
    onError:   () => showToast('Une erreur est survenue.', 'error'),
    onFinish:  () => { addingToCart.value.delete(product.id) }
  })
}

const toggleFavorite = (productId) => {
  if (favorites.value.has(productId)) favorites.value.delete(productId)
  else favorites.value.add(productId)
  favorites.value = new Set(favorites.value)
}

const formatPrice = (price) =>
  new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(price)

const getProductImage = (item) =>
  item.image || 'https://via.placeholder.com/400x533?text=No+Image'

const getStars = (rating) => {
  const stars = []
  for (let i = 1; i <= 5; i++) {
    if (rating >= i)            stars.push('full')
    else if (rating >= i - 0.5) stars.push('half')
    else                        stars.push('empty')
  }
  return stars
}
</script>

<template>
  <div class="bg-gray-50 min-h-screen py-8">

    <!-- ── Toast Notification ────────────────────────────────────────────── -->
    <transition name="fade">
      <div
        v-if="showNotification"
        :class="[
          'fixed top-4 right-4 z-50 flex items-center gap-2 px-5 py-3 rounded-lg shadow-lg text-white text-sm font-medium',
          notificationType === 'success' ? 'bg-green-500' : 'bg-red-500'
        ]"
      >
        <i :class="notificationType === 'success' ? 'fas fa-check-circle' : 'fas fa-times-circle'"></i>
        {{ notificationMessage }}
      </div>
    </transition>

    <!-- ── Modal : Vider le panier ───────────────────────────────────────── -->
    <div v-if="showClearModal" class="fixed inset-0 z-50 flex items-center justify-center">
      <div class="absolute inset-0 bg-gray-900 opacity-50" @click="showClearModal = false"></div>
      <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 p-6 z-10">
        <div class="flex items-start gap-4">
          <div class="flex-shrink-0 flex items-center justify-center h-11 w-11 rounded-full bg-red-100">
            <i class="fas fa-trash-alt text-red-600 text-lg"></i>
          </div>
          <div>
            <h3 class="text-base font-semibold text-gray-900">Vider le panier</h3>
            <p class="mt-1 text-sm text-gray-500">
              Êtes-vous sûr de vouloir supprimer tous les articles de votre panier ? Cette action est irréversible.
            </p>
          </div>
        </div>
        <div class="mt-5 flex justify-end gap-3">
          <button @click="showClearModal = false"
            class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">
            Annuler
          </button>
          <button @click="confirmClearCart"
            class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700">
            Vider le panier
          </button>
        </div>
      </div>
    </div>

    <!-- ── Modal : Retirer un article ────────────────────────────────────── -->
    <div v-if="showRemoveModal" class="fixed inset-0 z-50 flex items-center justify-center">
      <div class="absolute inset-0 bg-gray-900 opacity-50" @click="showRemoveModal = false"></div>
      <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 p-6 z-10">
        <div class="flex items-start gap-4">
          <div class="flex-shrink-0 flex items-center justify-center h-11 w-11 rounded-full bg-red-100">
            <i class="fas fa-exclamation-triangle text-red-600 text-lg"></i>
          </div>
          <div>
            <h3 class="text-base font-semibold text-gray-900">Retirer l'article</h3>
            <p class="mt-1 text-sm text-gray-500">
              Voulez-vous vraiment retirer cet article de votre panier ?
            </p>
          </div>
        </div>
        <div class="mt-5 flex justify-end gap-3">
          <button @click="showRemoveModal = false"
            class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">
            Annuler
          </button>
          <button @click="confirmRemoveItem"
            class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700">
            Retirer
          </button>
        </div>
      </div>
    </div>

    <div class="max-w-[1400px] mx-auto px-4 md:px-6">

      <!-- En-tête -->
      <div class="mb-8">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">Mon panier</h1>
        <div class="flex items-center gap-2 text-sm text-gray-600">
          <Link :href="route('home')" class="hover:text-[#f27a1a] transition-colors">Accueil</Link>
          <i class="fas fa-chevron-right text-xs"></i>
          <span class="text-gray-900 font-medium">Panier</span>
        </div>
      </div>

      <!-- Panier vide -->
      <div v-if="isEmpty" class="bg-white rounded-lg p-12 text-center">
        <div class="max-w-md mx-auto">
          <i class="fas fa-shopping-cart text-6xl text-gray-300 mb-4"></i>
          <h2 class="text-2xl font-bold text-gray-900 mb-2">Votre panier est vide</h2>
          <p class="text-gray-600 mb-6">Vous n'avez pas encore ajouté d'articles à votre panier.</p>
          <Link :href="route('shop')"
            class="inline-flex items-center gap-2 bg-[#f27a1a] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[#e06910] transition-colors">
            <i class="fas fa-shopping-bag"></i>
            Commencer mes achats
          </Link>
        </div>
      </div>

      <!-- Contenu du panier -->
      <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Articles du panier -->
        <div class="lg:col-span-2 space-y-4">

          <!-- Barre progression livraison -->
          <div v-if="summary.shipping > 0" class="bg-white rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
              <span class="text-sm font-medium text-gray-700">
                <i class="fas fa-truck text-[#f27a1a] mr-2"></i>
                Plus que {{ formatPrice(freeShippingProgress.remaining) }} pour la livraison offerte !
              </span>
              <span class="text-xs text-gray-500">{{ freeShippingProgress.percentage.toFixed(0) }}%</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2">
              <div class="bg-[#f27a1a] h-2 rounded-full transition-all duration-300"
                :style="{ width: `${freeShippingProgress.percentage}%` }"></div>
            </div>
          </div>
          <div v-else class="bg-gradient-to-r from-green-50 to-green-100 rounded-lg p-4 border border-green-200">
            <div class="flex items-center gap-2 text-green-700">
              <i class="fas fa-check-circle text-lg"></i>
              <span class="font-semibold">Vous bénéficiez de la livraison gratuite ! 🎉</span>
            </div>
          </div>

          <!-- En-tête liste + bouton vider -->
          <div class="flex justify-between items-center">
            <h2 class="text-xl font-bold text-gray-900">Articles ({{ cartItems.length }})</h2>
            <!-- ← askClearCart() au lieu de clearCart() -->
            <button @click="askClearCart"
              class="text-sm text-red-600 hover:text-red-700 transition-colors font-medium">
              <i class="fas fa-trash-alt mr-1"></i>
              Vider le panier
            </button>
          </div>

          <!-- Liste des articles -->
          <div class="space-y-4">
            <div v-for="item in cartItems" :key="item.id"
              class="bg-white rounded-lg p-4 flex gap-4 relative">

              <div v-if="updatingItems.has(item.id)"
                class="absolute inset-0 bg-white/70 rounded-lg flex items-center justify-center z-10">
                <i class="fas fa-spinner fa-spin text-2xl text-[#f27a1a]"></i>
              </div>

              <Link :href="route('product.show', item.slug)" class="flex-shrink-0">
                <img :src="getProductImage(item)" :alt="item.name"
                  class="w-24 h-32 object-cover rounded-lg hover:opacity-80 transition-opacity" />
              </Link>

              <div class="flex-1 flex flex-col">
                <div class="flex justify-between items-start mb-2">
                  <div>
                    <Link :href="route('product.show', item.slug)"
                      class="font-semibold text-gray-900 hover:text-[#f27a1a] transition-colors line-clamp-2">
                      {{ item.name }}
                    </Link>
                    <div class="text-sm text-gray-600 mt-1 space-y-0.5">
                      <p v-if="item.size">Taille : <span class="font-medium">{{ item.size }}</span></p>
                      <p v-if="item.color">Couleur : <span class="font-medium">{{ item.color }}</span></p>
                      <p class="text-xs text-gray-500">Stock : {{ item.stock_quantity }} disponible(s)</p>
                    </div>
                  </div>
                  <!-- ← askRemoveItem() au lieu de removeItem() -->
                  <button @click="askRemoveItem(item.id)"
                    class="text-gray-400 hover:text-red-500 transition-colors p-1">
                    <i class="fas fa-times text-lg"></i>
                  </button>
                </div>

                <div class="mt-auto flex items-center justify-between">
                  <div class="flex items-center border border-gray-300 rounded-lg">
                    <button
                      @click="updateQuantity(item.id, item.quantity - 1)"
                      :disabled="item.quantity <= 1 || updatingItems.has(item.id)"
                      class="px-3 py-1.5 hover:bg-gray-100 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                      <i class="fas fa-minus text-sm"></i>
                    </button>
                    <input
                      :value="item.quantity"
                      type="number"
                      min="1"
                      :max="item.stock_quantity"
                      @change="updateQuantity(item.id, parseInt($event.target.value))"
                      class="w-12 text-center border-x border-gray-300 py-1.5 focus:outline-none"
                      :disabled="updatingItems.has(item.id)"
                    />
                    <button
                      @click="updateQuantity(item.id, item.quantity + 1)"
                      :disabled="item.quantity >= item.stock_quantity || updatingItems.has(item.id)"
                      class="px-3 py-1.5 hover:bg-gray-100 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                      <i class="fas fa-plus text-sm"></i>
                    </button>
                  </div>
                  <div class="text-right">
                    <p class="text-sm text-gray-500">{{ formatPrice(item.price) }} / unité</p>
                    <p class="text-lg font-bold" style="color: #f27a1a;">{{ formatPrice(item.subtotal) }}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Produits recommandés -->
          <section v-if="recommendedProducts.length > 0" class="mt-8">
            <h2 class="text-xl md:text-2xl font-bold text-gray-900 mb-4">Vous aimerez peut-être aussi</h2>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 md:gap-4">
              <div v-for="product in recommendedProducts" :key="product.id"
                class="product-card bg-white rounded-lg overflow-hidden cursor-pointer transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5 group relative">
                <Link :href="route('product.show', product.slug)" class="block">
                  <div class="relative aspect-[3/4] bg-gray-50 overflow-hidden">
                    <img
                      :src="product.main_image || 'https://via.placeholder.com/400x533?text=No+Image'"
                      :alt="product.name"
                      class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                    />
                    <div v-if="product.is_featured"
                      class="absolute top-2 left-2 bg-gradient-to-r from-[#ff4757] to-[#ff6348] text-white px-2 py-1 rounded-full text-[10px] font-bold uppercase flex items-center gap-1 z-10 shadow-md">
                      <i class="fas fa-fire text-[8px]"></i>Top
                    </div>
                    <button @click.prevent.stop="toggleFavorite(product.id)"
                      class="favorite-btn absolute top-2 right-2 w-8 h-8 bg-white rounded-full flex items-center justify-center shadow-md transition-all duration-200 opacity-0 group-hover:opacity-100 hover:bg-red-50 z-10">
                      <i :class="favorites.has(product.id) ? 'fas fa-heart text-red-500' : 'far fa-heart text-gray-500'"></i>
                    </button>
                    <!-- ── Bouton ajout rapide intelligent ── -->
                    <button
                      @click.prevent.stop="quickAddToCart(product)"
                      :disabled="addingToCart.has(product.id)"
                      class="quick-add-btn absolute bottom-2 left-2 right-2 bg-white text-gray-900 py-1.5 px-2 rounded-lg font-medium text-xs shadow-md transition-all duration-200 opacity-0 group-hover:opacity-100 hover:bg-[#f27a1a] hover:text-white disabled:opacity-50 z-10 flex items-center justify-center gap-1"
                    >
                      <i v-if="addingToCart.has(product.id)" class="fas fa-spinner fa-spin text-xs"></i>
                      <i v-else-if="product.has_sizes" class="fas fa-ruler-horizontal text-xs"></i>
                      <i v-else class="fas fa-plus text-xs"></i>
                      <span>
                        {{ addingToCart.has(product.id)
                            ? 'Ajout…'
                            : product.has_sizes
                              ? 'Choisir la taille'
                              : 'Ajouter'
                        }}
                      </span>
                    </button>
                  </div>
                  <div class="p-3">
                    <h3 class="text-xs font-medium text-gray-900 line-clamp-2 mb-1">{{ product.name }}</h3>
                    <div class="flex items-center gap-1 mb-1">
                      <span class="text-xs font-semibold">{{ product.rating }}</span>
                      <div class="inline-flex gap-0.5 text-[10px]">
                        <template v-for="(star, i) in getStars(product.rating)" :key="i">
                          <i v-if="star === 'full'" class="fas fa-star" style="color: #ffa500;"></i>
                          <i v-else-if="star === 'half'" class="fas fa-star-half-alt" style="color: #ffa500;"></i>
                          <i v-else class="far fa-star text-gray-300"></i>
                        </template>
                      </div>
                    </div>
                    <p class="text-base font-bold text-[#f27a1a]">{{ formatPrice(product.price) }}</p>
                  </div>
                </Link>
              </div>
            </div>
          </section>
        </div>

        <!-- Récapitulatif -->
        <div class="lg:col-span-1">
          <div class="bg-white rounded-lg p-6 sticky top-24">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Récapitulatif</h2>

            <!-- Code promo -->
            <div class="mb-4 pb-4 border-b border-gray-200">
              <div v-if="activePromoCode && !promoCode"
                class="mb-3 bg-gradient-to-r from-orange-50 to-amber-50 border border-orange-200 rounded-lg p-3 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                  <span class="text-lg flex-shrink-0">🏷️</span>
                  <div class="min-w-0">
                    <p class="text-xs font-semibold text-orange-800">
                      Code disponible : <span class="font-bold tracking-wide">{{ activePromoCode.code }}</span>
                    </p>
                    <p class="text-[11px] text-orange-600">
                      <template v-if="activePromoCode.type === 'percentage'">-{{ activePromoCode.value }}% de remise</template>
                      <template v-else>-{{ formatPrice(activePromoCode.value) }} de remise</template>
                      <template v-if="activePromoCode.min_purchase"> · dès {{ formatPrice(activePromoCode.min_purchase) }}</template>
                    </p>
                  </div>
                </div>
                <button @click="applyActivePromoCode"
                  class="flex-shrink-0 text-xs font-semibold text-white bg-[#f27a1a] hover:bg-[#e06910] px-3 py-1.5 rounded-lg transition-colors whitespace-nowrap">
                  Utiliser
                </button>
              </div>

              <label class="text-sm font-medium text-gray-700 mb-2 block">Code promo</label>
              <div class="flex gap-2">
                <input v-model="promoCode" type="text" placeholder="Entrer un code"
                  class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-[#f27a1a]"
                  :disabled="applyingPromo" />
                <button @click="applyPromoCode" :disabled="!promoCode.trim() || applyingPromo"
                  class="px-4 py-2 bg-gray-900 text-white rounded-lg text-sm font-medium hover:bg-gray-800 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                  {{ applyingPromo ? 'Application…' : 'Appliquer' }}
                </button>
              </div>
            </div>

            <!-- Montants -->
            <div class="space-y-3 mb-4 pb-4 border-b border-gray-200">
              <div class="flex justify-between text-sm">
                <span class="text-gray-600">Sous-total</span>
                <span class="font-medium text-gray-900">{{ formatPrice(summary.subtotal) }}</span>
              </div>
              <div class="flex justify-between text-sm">
                <span class="text-gray-600">Livraison</span>
                <span class="font-medium" :class="summary.shipping === 0 ? 'text-green-600' : 'text-gray-900'">
                  {{ summary.shipping === 0 ? 'GRATUITE' : formatPrice(summary.shipping) }}
                </span>
              </div>
              <div class="flex justify-between text-sm">
                <span class="text-gray-600">TVA (20%)</span>
                <span class="font-medium text-gray-900">{{ formatPrice(summary.tax) }}</span>
              </div>
            </div>

            <div class="flex justify-between items-center mb-6">
              <span class="text-lg font-bold text-gray-900">Total</span>
              <span class="text-2xl font-bold" style="color: #f27a1a;">{{ formatPrice(summary.total) }}</span>
            </div>

            <Link :href="route('checkout')"
              class="block w-full text-center bg-[#f27a1a] text-white py-3 rounded-lg font-semibold hover:bg-[#e06910] transition-colors mb-3">
              Passer la commande
            </Link>

            <Link :href="route('shop')"
              class="block w-full text-center py-3 border border-gray-300 rounded-lg font-medium text-gray-700 hover:bg-gray-50 transition-colors">
              Continuer mes achats
            </Link>

            <div class="mt-6 pt-6 border-t border-gray-200 space-y-2">
              <div class="flex items-center gap-2 text-sm text-gray-600">
                <i class="fas fa-lock text-green-600"></i><span>Paiement sécurisé</span>
              </div>
              <div class="flex items-center gap-2 text-sm text-gray-600">
                <i class="fas fa-truck text-[#f27a1a]"></i><span>Livraison offerte dès 50€</span>
              </div>
              <div class="flex items-center gap-2 text-sm text-gray-600">
                <i class="fas fa-undo text-blue-600"></i><span>Retour sous 30 jours</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.3s ease; }
.fade-enter-from, .fade-leave-to       { opacity: 0; }

.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.product-card:hover .favorite-btn,
.product-card:hover .quick-add-btn { opacity: 1; }
.favorite-btn, .quick-add-btn { opacity: 0; transition: opacity 0.2s; }

input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
input[type="number"] { -moz-appearance: textfield; }
</style>