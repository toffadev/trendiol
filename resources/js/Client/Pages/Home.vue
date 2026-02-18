<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import MainLayout from '@client/Layouts/MainLayout.vue'
import { Link } from '@inertiajs/vue3'

defineOptions({ layout: MainLayout })

const props = defineProps({
  popularProducts:  { type: Array, default: () => [] },
  suggestedProducts:{ type: Array, default: () => [] },
  topCategories:    { type: Array, default: () => [] }
})

const favorites             = ref(new Set())
const carouselRef           = ref(null)
const selectedCategoryIndex = ref(0)
const addingToCart          = ref(new Set())

const selectedCategoryProducts = computed(() => {
  if (props.topCategories.length === 0) return []
  return props.topCategories[selectedCategoryIndex.value]?.products || []
})

const selectedCategoryName = computed(() => {
  if (props.topCategories.length === 0) return ''
  return props.topCategories[selectedCategoryIndex.value]?.category.name || ''
})

const selectCategory = (index) => { selectedCategoryIndex.value = index }

const toggleFavorite = (productId) => {
  if (favorites.value.has(productId)) favorites.value.delete(productId)
  else favorites.value.add(productId)
  favorites.value = new Set(favorites.value)
}

// ── Ajout rapide intelligent ─────────────────────────────────────────────────
const quickAddToCart = (product) => {
  // Produit avec tailles → rediriger vers la fiche produit
  if (product.has_sizes) {
    router.visit(route('product.show', product.slug))
    return
  }

  // Produit sans tailles → ajout direct
  addingToCart.value.add(product.id)
  router.post(route('cart.store'), {
    product_id: product.id,
    quantity: 1,
    size: null,
    color: null,
  }, {
    preserveScroll: true,
    onFinish: () => { addingToCart.value.delete(product.id) }
  })
}
// ────────────────────────────────────────────────────────────────────────────

const scrollCarousel = (direction) => {
  if (!carouselRef.value) return
  carouselRef.value.scrollBy({
    left: direction === 'left' ? -260 : 260,
    behavior: 'smooth'
  })
}

const getStars = (rating) => {
  const stars = []
  for (let i = 1; i <= 5; i++) {
    if (rating >= i) stars.push('full')
    else if (rating >= i - 0.5) stars.push('half')
    else stars.push('empty')
  }
  return stars
}

const formatPrice = (price) => new Intl.NumberFormat('fr-FR', {
  style: 'currency', currency: 'EUR'
}).format(price)

const getProductImage = (product) =>
  product.main_image || 'https://via.placeholder.com/400x533?text=No+Image'
</script>

<template>
  <div class="bg-gray-100 min-h-screen">

    <!-- Section : Produits populaires -->
    <section class="max-w-[1400px] mx-auto px-4 md:px-6 py-6">
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-xl md:text-2xl font-bold text-gray-900">Produits populaires</h2>
        <Link :href="route('shop')"
          class="flex items-center gap-1 text-sm font-medium text-gray-700 hover:text-[#f27a1a] transition-colors">
          Voir tout <i class="fas fa-chevron-right text-xs"></i>
        </Link>
      </div>

      <div class="relative">
        <button @click="scrollCarousel('left')"
          class="hidden md:flex absolute -left-5 top-1/2 -translate-y-1/2 z-10 w-10 h-10 bg-white rounded-full items-center justify-center shadow-md hover:shadow-lg transition-shadow">
          <i class="fas fa-chevron-left text-gray-600"></i>
        </button>
        <button @click="scrollCarousel('right')"
          class="hidden md:flex absolute -right-5 top-1/2 -translate-y-1/2 z-10 w-10 h-10 bg-white rounded-full items-center justify-center shadow-md hover:shadow-lg transition-shadow">
          <i class="fas fa-chevron-right text-gray-600"></i>
        </button>

        
        <div ref="carouselRef"
          class="grid grid-cols-2 gap-3 pb-2 md:flex md:overflow-x-auto md:gap-4 scrollbar-hide">
          <div
            v-for="product in popularProducts"
            :key="product.id"
            class="product-card bg-white rounded-lg overflow-hidden cursor-pointer transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5 md:min-w-[240px] md:flex-shrink-0 group relative"
          >
            <Link :href="`/shop/${product.slug}`" class="block">
              <div class="relative aspect-[3/4] bg-gray-50 overflow-hidden">
                <img
                  :src="getProductImage(product)"
                  :alt="product.name"
                  class="absolute inset-0 w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                />

                <div v-if="product.badge === 'cotton'" class="absolute top-2 left-2 bg-white rounded-full p-2 shadow-md z-10">
                  <svg width="32" height="32" viewBox="0 0 32 32" fill="none">
                    <circle cx="16" cy="16" r="15" fill="white" stroke="#e0e0e0"/>
                    <text x="16" y="12" text-anchor="middle" font-size="7" fill="#666" font-weight="600">100%</text>
                    <text x="16" y="20" text-anchor="middle" font-size="6" fill="#666">COTON</text>
                  </svg>
                </div>

                <button
                  @click.prevent.stop="toggleFavorite(product.id)"
                  class="favorite-btn absolute top-2 right-2 w-8 h-8 bg-white rounded-full flex items-center justify-center shadow-md transition-all duration-200 opacity-0 group-hover:opacity-100 hover:bg-red-50 z-10"
                >
                  <i :class="favorites.has(product.id) ? 'fas fa-heart text-red-500' : 'far fa-heart text-gray-500'"></i>
                </button>

                <!-- ── Bouton ajout rapide intelligent ── -->
                <button
                  @click.prevent.stop="quickAddToCart(product)"
                  :disabled="addingToCart.has(product.id)"
                  class="quick-add-btn absolute bottom-2 left-2 right-2 bg-white text-gray-900 py-2 px-3 rounded-lg font-medium text-sm shadow-md transition-all duration-200 opacity-0 group-hover:opacity-100 hover:bg-[#f27a1a] hover:text-white disabled:opacity-50 z-10 flex items-center justify-center gap-2"
                >
                  <i v-if="addingToCart.has(product.id)" class="fas fa-spinner fa-spin"></i>
                  <i v-else-if="product.has_sizes" class="fas fa-ruler-horizontal"></i>
                  <i v-else class="fas fa-shopping-cart"></i>
                  <span>
                    {{ addingToCart.has(product.id)
                        ? 'Ajout en cours…'
                        : product.has_sizes
                          ? 'Choisir la taille'
                          : 'Ajouter au panier'
                    }}
                  </span>
                </button>
                <!-- ───────────────────────────────────── -->
              </div>

              <div class="p-3">
                <h3 class="text-xs md:text-sm font-medium text-gray-900 line-clamp-2 mb-1">{{ product.name }}</h3>
                <p class="text-[11px] mb-2" style="color: #f27a1a;">
                  <i class="fas fa-fire text-xs"></i>
                  {{ product.cart_info || `${product.cart_count || 0} personnes ont ce produit dans leur panier` }}
                </p>
                <div class="flex items-center gap-2 mb-2">
                  <span class="text-xs font-semibold text-gray-900">{{ product.rating || 0 }}</span>
                  <div class="inline-flex gap-0.5 text-xs">
                    <template v-for="(star, i) in getStars(product.rating || 0)" :key="i">
                      <i v-if="star === 'full'" class="fas fa-star" style="color: #ffa500;"></i>
                      <i v-else-if="star === 'half'" class="fas fa-star-half-alt" style="color: #ffa500;"></i>
                      <i v-else class="far fa-star text-gray-300"></i>
                    </template>
                  </div>
                  <span class="text-xs text-gray-500">({{ product.reviews_count || 0 }} avis)</span>
                </div>
                <p class="text-lg md:text-xl font-bold" style="color: #f27a1a;">{{ formatPrice(product.price) }}</p>
              </div>
            </Link>
          </div>
        </div>
      </div>
    </section>

    <!-- Onglets de catégories -->
    <section class="max-w-[1400px] mx-auto px-4 md:px-6 pb-6">
      <div class="bg-white rounded-lg p-4 flex flex-wrap items-center justify-center gap-6 shadow-sm">
        <button
          v-for="(categoryData, index) in topCategories"
          :key="categoryData.category.id"
          @click="selectCategory(index)"
          :class="[
            'px-4 py-2 rounded font-medium text-sm transition-all',
            selectedCategoryIndex === index
              ? 'bg-gradient-to-r from-purple-100 to-pink-100 text-purple-700'
              : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
          ]"
        >
          {{ categoryData.category.name }}
        </button>
      </div>
    </section>

    <!-- Produits de la catégorie sélectionnée -->
    <section v-if="selectedCategoryProducts.length > 0" class="max-w-[1400px] mx-auto px-4 md:px-6 pb-6">
      <h2 class="text-xl md:text-2xl font-bold text-gray-900 mb-4">{{ selectedCategoryName }}</h2>
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 md:gap-4">
        <div
          v-for="product in selectedCategoryProducts"
          :key="product.id"
          class="product-card bg-white rounded-lg overflow-hidden cursor-pointer transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5 group relative"
        >
          <Link :href="`/shop/${product.slug}`" class="block">
            <div class="relative aspect-[3/4] bg-gray-50 overflow-hidden">
              <img :src="getProductImage(product)" :alt="product.name"
                class="absolute inset-0 w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" />

              <button @click.prevent.stop="toggleFavorite(product.id)"
                class="favorite-btn absolute top-2 right-2 w-8 h-8 bg-white rounded-full flex items-center justify-center shadow-md transition-all duration-200 opacity-0 group-hover:opacity-100 z-10">
                <i :class="favorites.has(product.id) ? 'fas fa-heart text-red-500' : 'far fa-heart text-gray-500'"></i>
              </button>

              <!-- ── Bouton ajout rapide intelligent ── -->
              <button
                @click.prevent.stop="quickAddToCart(product)"
                :disabled="addingToCart.has(product.id)"
                class="quick-add-btn absolute bottom-2 left-2 right-2 bg-white text-gray-900 py-2 px-3 rounded-lg font-medium text-xs shadow-md transition-all duration-200 opacity-0 group-hover:opacity-100 hover:bg-[#f27a1a] hover:text-white disabled:opacity-50 z-10 flex items-center justify-center gap-1"
              >
                <i v-if="addingToCart.has(product.id)" class="fas fa-spinner fa-spin text-xs"></i>
                <i v-else-if="product.has_sizes" class="fas fa-ruler-horizontal text-xs"></i>
                <i v-else class="fas fa-shopping-cart text-xs"></i>
                <span>
                  {{ addingToCart.has(product.id)
                      ? 'Ajout en cours…'
                      : product.has_sizes
                        ? 'Choisir la taille'
                        : 'Ajouter au panier'
                  }}
                </span>
              </button>
              <!-- ───────────────────────────────────── -->
            </div>
            <div class="p-3">
              <h3 class="text-xs md:text-sm font-medium text-gray-900 line-clamp-2 mb-2">{{ product.name }}</h3>
              <p class="text-lg md:text-xl font-bold" style="color: #f27a1a;">{{ formatPrice(product.price) }}</p>
            </div>
          </Link>
        </div>
      </div>
    </section>

    <!-- Section : Suggestions -->
    <section class="max-w-[1400px] mx-auto px-4 md:px-6 pb-12">
      <h2 class="text-xl md:text-2xl font-bold text-gray-900 mb-4">Vous aimerez peut-être aussi</h2>
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 md:gap-4">
        <div
          v-for="product in suggestedProducts"
          :key="product.id"
          class="product-card bg-white rounded-lg overflow-hidden cursor-pointer transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5 group relative"
        >
          <Link :href="`/shop/${product.slug}`" class="block">
            <div class="relative aspect-[3/4] bg-gray-50 overflow-hidden">
              <img :src="getProductImage(product)" :alt="product.name"
                class="absolute inset-0 w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" />

              <button @click.prevent.stop="toggleFavorite(product.id)"
                class="favorite-btn absolute top-2 right-2 w-8 h-8 bg-white rounded-full flex items-center justify-center shadow-md transition-all duration-200 opacity-0 group-hover:opacity-100 z-10">
                <i :class="favorites.has(product.id) ? 'fas fa-heart text-red-500' : 'far fa-heart text-gray-500'"></i>
              </button>

              <!-- ── Bouton ajout rapide intelligent ── -->
              <button
                @click.prevent.stop="quickAddToCart(product)"
                :disabled="addingToCart.has(product.id)"
                class="quick-add-btn absolute bottom-2 left-2 right-2 bg-white text-gray-900 py-2 px-3 rounded-lg font-medium text-xs shadow-md transition-all duration-200 opacity-0 group-hover:opacity-100 hover:bg-[#f27a1a] hover:text-white disabled:opacity-50 z-10 flex items-center justify-center gap-1"
              >
                <i v-if="addingToCart.has(product.id)" class="fas fa-spinner fa-spin text-xs"></i>
                <i v-else-if="product.has_sizes" class="fas fa-ruler-horizontal text-xs"></i>
                <i v-else class="fas fa-shopping-cart text-xs"></i>
                <span>
                  {{ addingToCart.has(product.id)
                      ? 'Ajout en cours…'
                      : product.has_sizes
                        ? 'Choisir la taille'
                        : 'Ajouter au panier'
                  }}
                </span>
              </button>
              <!-- ───────────────────────────────────── -->
            </div>
            <div class="p-3">
              <h3 class="text-xs md:text-sm font-medium text-gray-900 line-clamp-2 mb-2">{{ product.name }}</h3>
              <p class="text-lg md:text-xl font-bold" style="color: #f27a1a;">{{ formatPrice(product.price) }}</p>
            </div>
          </Link>
        </div>
      </div>
    </section>

  </div>
</template>

<style scoped>
.scrollbar-hide::-webkit-scrollbar { display: none; }
.scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
.product-card:hover .favorite-btn,
.product-card:hover .quick-add-btn { opacity: 1; }
.favorite-btn, .quick-add-btn { opacity: 0; transition: opacity 0.2s; }
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>