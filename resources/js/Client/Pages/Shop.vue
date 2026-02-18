<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import MainLayout from '@client/Layouts/MainLayout.vue'
import { Link } from '@inertiajs/vue3'

defineOptions({ layout: MainLayout })

const props = defineProps({
  products: {
    type: Object,
    required: true
  },
  currentCategory: {
    type: Object,
    default: null
  },
  breadcrumb: {
    type: Array,
    default: () => []
  },
  filterCategories: {
    type: Array,
    default: () => []
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const favorites = ref(new Set())
const addingToCart = ref(new Set())
const filterSections = ref({
  category: true,
  brand: false,
  color: false,
  size: false,
  price: false,
})

const selectedCategories = ref([])
const minPrice = ref(props.filters.min_price || '')
const maxPrice = ref(props.filters.max_price || '')
const sortBy = ref(props.filters.sort || 'bestsellers')

const toggleFilterSection = (section) => {
  filterSections.value[section] = !filterSections.value[section]
}

const toggleFavorite = (productId) => {
  if (favorites.value.has(productId)) {
    favorites.value.delete(productId)
  } else {
    favorites.value.add(productId)
  }
  favorites.value = new Set(favorites.value)
}

const quickAddToCart = (productId) => {
  addingToCart.value.add(productId)

  router.post(route('cart.store'), {
    product_id: productId,
    quantity: 1,
    size: null,
    color: null,
  }, {
    preserveScroll: true,
    onFinish: () => {
      addingToCart.value.delete(productId)
    }
  })
}

const applyFilters = () => {
  const params = {}

  if (props.filters.search) params.search = props.filters.search
  if (minPrice.value) params.min_price = minPrice.value
  if (maxPrice.value) params.max_price = maxPrice.value
  if (sortBy.value) params.sort = sortBy.value
  if (props.currentCategory) params.category = props.currentCategory.slug

  router.get(route('shop'), params, {
    preserveState: true,
    preserveScroll: true
  })
}

const handleSortChange = () => {
  applyFilters()
}

const goToCategory = (categorySlug) => {
  router.get(route('shop', { category: categorySlug }))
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

const formatPrice = (price) => {
  return new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'EUR'
  }).format(price)
}

const getProductImage = (product) => {
  return product.main_image || 'https://via.placeholder.com/400x533?text=No+Image'
}

const goToPage = (page) => {
  if (page < 1 || page > props.products.last_page) return

  const params = { page, ...props.filters }
  router.get(route('shop'), params, {
    preserveState: true,
    preserveScroll: false
  })
}

const pageTitle = computed(() => {
  if (props.currentCategory) return props.currentCategory.name
  if (props.filters.search) return `Résultats pour "${props.filters.search}"`
  return 'Tous les produits'
})
</script>

<template>
  <div class="bg-gray-50 min-h-screen">
    <div class="max-w-[1400px] mx-auto px-4 md:px-6 py-4 md:py-6">

      <!-- Fil d'Ariane -->
      <div class="flex items-center gap-2 text-sm text-gray-600 mb-6">
        <template v-for="(item, index) in breadcrumb" :key="index">
          <Link v-if="item.url" :href="item.url" class="hover:text-[#f27a1a] transition-colors">
            {{ item.label }}
          </Link>
          <span v-else class="text-gray-900 font-medium">{{ item.label }}</span>
          <i v-if="index < breadcrumb.length - 1" class="fas fa-chevron-right text-xs"></i>
        </template>
      </div>

      <div class="flex gap-6">

        <!-- Sidebar Filtres -->
        <aside class="hidden lg:block w-64 flex-shrink-0 bg-white rounded-lg p-5" style="height: fit-content;">

          <!-- Filtre Catégorie -->
          <div class="border-b border-gray-200 pb-4 mb-4">
            <div class="flex justify-between items-center cursor-pointer mb-3" @click="toggleFilterSection('category')">
              <h3 class="text-base font-bold text-gray-900">Catégorie</h3>
              <i :class="filterSections.category ? 'fas fa-chevron-up' : 'fas fa-chevron-down'" class="text-xs text-gray-500"></i>
            </div>
            <div v-if="filterSections.category" class="space-y-1">
              <button
                v-for="category in filterCategories"
                :key="category.id"
                @click="goToCategory(category.slug)"
                :class="[
                  'w-full text-left flex items-center gap-2 py-1.5 cursor-pointer text-sm transition-colors',
                  currentCategory && currentCategory.id === category.id
                    ? 'text-[#f27a1a] font-semibold'
                    : 'text-gray-700 hover:text-[#f27a1a]'
                ]"
              >
                <i v-if="currentCategory && currentCategory.id === category.id" class="fas fa-check text-xs"></i>
                <span class="flex-1">{{ category.name }}</span>
              </button>
            </div>
          </div>

          <!-- Filtre Prix -->
          <div class="pb-4 border-b border-gray-200 mb-4">
            <div class="flex justify-between items-center cursor-pointer mb-3" @click="toggleFilterSection('price')">
              <h3 class="text-base font-bold text-gray-900">Prix</h3>
              <i :class="filterSections.price ? 'fas fa-chevron-up' : 'fas fa-chevron-down'" class="text-xs text-gray-500"></i>
            </div>
            <div v-if="filterSections.price" class="space-y-3">
              <div class="flex gap-2 items-center">
                <input
                  v-model="minPrice"
                  type="number"
                  placeholder="Min"
                  class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:border-[#f27a1a]"
                />
                <span class="text-gray-400">–</span>
                <input
                  v-model="maxPrice"
                  type="number"
                  placeholder="Max"
                  class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:border-[#f27a1a]"
                />
              </div>
              <button
                @click="applyFilters"
                class="w-full bg-[#f27a1a] text-white py-2 rounded text-sm font-medium hover:bg-[#e06910] transition-colors"
              >
                Appliquer
              </button>
            </div>
          </div>

          <!-- Filtre Marque (désactivé) -->
          <div class="border-b border-gray-200 pb-4 mb-4 opacity-50">
            <div class="flex justify-between items-center mb-3">
              <h3 class="text-base font-bold text-gray-900">Marque</h3>
              <i class="fas fa-chevron-down text-xs text-gray-500"></i>
            </div>
            <p class="text-xs text-gray-500">Bientôt disponible…</p>
          </div>

          <!-- Filtre Couleur (désactivé) -->
          <div class="border-b border-gray-200 pb-4 mb-4 opacity-50">
            <div class="flex justify-between items-center mb-3">
              <h3 class="text-base font-bold text-gray-900">Couleur</h3>
              <i class="fas fa-chevron-down text-xs text-gray-500"></i>
            </div>
            <p class="text-xs text-gray-500">Bientôt disponible…</p>
          </div>

          <!-- Filtre Taille (désactivé) -->
          <div class="pb-4 opacity-50">
            <div class="flex justify-between items-center mb-3">
              <h3 class="text-base font-bold text-gray-900">Taille</h3>
              <i class="fas fa-chevron-down text-xs text-gray-500"></i>
            </div>
            <p class="text-xs text-gray-500">Bientôt disponible…</p>
          </div>
        </aside>

        <!-- Section Produits -->
        <div class="flex-1">

          <!-- En-tête -->
          <div class="flex items-center justify-between mb-6">
            <div>
              <h1 class="text-2xl font-bold text-gray-900 mb-1">
                {{ pageTitle }}
                <span class="text-gray-500 font-normal text-lg">{{ products.total }}+ article(s)</span>
              </h1>
              <div class="flex items-center gap-2">
                <i class="fas fa-star text-[#f27a1a] text-sm"></i>
                <span class="text-sm font-medium text-gray-700">Produits les mieux notés</span>
              </div>
            </div>
            <div class="flex items-center gap-3">
              <span class="text-sm text-gray-600">Trier par</span>
              <select
                v-model="sortBy"
                @change="handleSortChange"
                class="border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:border-[#f27a1a]"
              >
                <option value="bestsellers">Meilleures ventes</option>
                <option value="price_asc">Prix croissant</option>
                <option value="price_desc">Prix décroissant</option>
                <option value="newest">Nouveautés</option>
              </select>
            </div>
          </div>

          <!-- Grille de produits -->
          <div v-if="products.data.length > 0" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 md:gap-4">
            <div
              v-for="product in products.data"
              :key="product.id"
              class="product-card bg-white rounded-lg overflow-hidden cursor-pointer transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5 group relative"
            >
              <Link :href="`/shop/${product.slug}`" class="block">
                <div class="relative aspect-[3/4] bg-gray-50 overflow-hidden">
                  <img
                    :src="getProductImage(product)"
                    :alt="product.name"
                    class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                  />

                  <!-- Badge Meilleures ventes -->
                  <div
                    v-if="product.is_featured"
                    class="absolute top-2 left-2 bg-gradient-to-r from-[#ff4757] to-[#ff6348] text-white px-2.5 py-1.5 rounded-full text-[10px] font-bold uppercase flex items-center gap-1 z-10 shadow-md"
                  >
                    <span class="text-[8px]">⭐⭐⭐</span>
                    Meilleure vente
                  </div>

                  <!-- Bouton favori -->
                  <button
                    @click.prevent.stop="toggleFavorite(product.id)"
                    class="favorite-btn absolute top-2 right-2 w-8 h-8 bg-white rounded-full flex items-center justify-center shadow-md transition-all duration-200 opacity-0 group-hover:opacity-100 hover:bg-red-50 z-10"
                  >
                    <i :class="favorites.has(product.id) ? 'fas fa-heart text-red-500' : 'far fa-heart text-gray-500'"></i>
                  </button>

                  <!-- Ajout rapide au panier -->
                  <button
                    @click.prevent.stop="quickAddToCart(product.id)"
                    :disabled="addingToCart.has(product.id)"
                    class="quick-add-btn absolute bottom-2 left-2 right-2 bg-white text-gray-900 py-2 px-3 rounded-lg font-medium text-sm shadow-md transition-all duration-200 opacity-0 group-hover:opacity-100 hover:bg-[#f27a1a] hover:text-white disabled:opacity-50 z-10 flex items-center justify-center gap-2"
                  >
                    <i v-if="addingToCart.has(product.id)" class="fas fa-spinner fa-spin"></i>
                    <i v-else class="fas fa-shopping-cart"></i>
                    <span>{{ addingToCart.has(product.id) ? 'Ajout en cours…' : 'Ajouter au panier' }}</span>
                  </button>
                </div>

                <div class="p-3">
                  <p class="text-xs font-semibold text-gray-900 mb-1">{{ product.category.name }}</p>
                  <h3 class="text-xs text-gray-600 line-clamp-2 mb-2">{{ product.name }}</h3>

                  <div class="flex items-center gap-1 mb-2">
                    <i class="fas fa-fire text-xs" style="color: #f27a1a;"></i>
                    <span class="text-[10px] text-gray-500">
                      {{ product.cart_count }} personne{{ product.cart_count > 1 ? 's ont' : ' a' }} ce produit dans son panier
                    </span>
                  </div>

                  <!-- Étoiles -->
                  <div class="flex items-center gap-2 mb-2">
                    <span class="text-xs font-semibold">{{ product.rating }}</span>
                    <div class="inline-flex gap-0.5 text-xs">
                      <template v-for="(star, i) in getStars(product.rating)" :key="i">
                        <i v-if="star === 'full'" class="fas fa-star" style="color: #ffa500;"></i>
                        <i v-else-if="star === 'half'" class="fas fa-star-half-alt" style="color: #ffa500;"></i>
                        <i v-else class="far fa-star text-gray-300"></i>
                      </template>
                    </div>
                    <span class="text-xs text-gray-500">({{ product.reviews_count }} avis)</span>
                  </div>

                  <p class="text-lg font-bold" style="color: #f27a1a;">{{ formatPrice(product.price) }}</p>
                </div>
              </Link>
            </div>
          </div>

          <!-- État vide -->
          <div v-else class="text-center py-12">
            <i class="fas fa-box-open text-6xl text-gray-300 mb-4"></i>
            <h3 class="text-xl font-semibold text-gray-700 mb-2">Aucun produit trouvé</h3>
            <p class="text-gray-500">Essayez de modifier vos filtres ou votre recherche</p>
          </div>

          <!-- Pagination -->
          <div v-if="products.last_page > 1" class="flex justify-center items-center gap-2 mt-8 mb-8">
            <button
              @click="goToPage(products.current_page - 1)"
              :disabled="products.current_page === 1"
              :class="[
                'px-3 py-2 border rounded transition-colors',
                products.current_page === 1
                  ? 'border-gray-200 text-gray-400 cursor-not-allowed'
                  : 'border-gray-300 hover:border-[#f27a1a]'
              ]"
            >
              <i class="fas fa-chevron-left text-sm"></i>
            </button>

            <button
              v-if="products.current_page > 3"
              @click="goToPage(1)"
              class="px-4 py-2 border border-gray-300 rounded hover:border-[#f27a1a] transition-colors"
            >
              1
            </button>
            <span v-if="products.current_page > 4" class="px-2">…</span>

            <button
              v-for="page in [products.current_page - 2, products.current_page - 1, products.current_page, products.current_page + 1, products.current_page + 2]"
              :key="page"
              v-show="page > 0 && page <= products.last_page"
              @click="goToPage(page)"
              :class="[
                'px-4 py-2 rounded font-medium transition-colors',
                page === products.current_page
                  ? 'bg-[#f27a1a] text-white'
                  : 'border border-gray-300 hover:border-[#f27a1a]'
              ]"
            >
              {{ page }}
            </button>

            <span v-if="products.current_page < products.last_page - 3" class="px-2">…</span>
            <button
              v-if="products.current_page < products.last_page - 2"
              @click="goToPage(products.last_page)"
              class="px-4 py-2 border border-gray-300 rounded hover:border-[#f27a1a] transition-colors"
            >
              {{ products.last_page }}
            </button>

            <button
              @click="goToPage(products.current_page + 1)"
              :disabled="products.current_page === products.last_page"
              :class="[
                'px-3 py-2 border rounded transition-colors',
                products.current_page === products.last_page
                  ? 'border-gray-200 text-gray-400 cursor-not-allowed'
                  : 'border-gray-300 hover:border-[#f27a1a]'
              ]"
            >
              <i class="fas fa-chevron-right text-sm"></i>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.product-card:hover .favorite-btn,
.product-card:hover .quick-add-btn {
  opacity: 1;
}

.favorite-btn,
.quick-add-btn {
  opacity: 0;
  transition: opacity 0.2s;
}

.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>