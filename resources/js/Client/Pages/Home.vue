<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import MainLayout from '@client/Layouts/MainLayout.vue'
import { Link } from '@inertiajs/vue3'

defineOptions({ layout: MainLayout })

const props = defineProps({
  rootCategories:      { type: Array, default: () => [] },
  popularProducts:     { type: Array, default: () => [] },
  suggestedProducts:   { type: Array, default: () => [] },
  topCategories:       { type: Array, default: () => [] },
  rectangleCategories: { type: Array, default: () => [] },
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

const quickAddToCart = (product) => {
  if (product.has_sizes) {
    router.visit(route('product.show', product.slug))
    return
  }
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

// Couleurs de fond pour les catégories circulaires (cycle)
const circleColors = [
  'bg-orange-100',
  'bg-purple-100',
  'bg-pink-100',
  'bg-blue-100',
  'bg-green-100',
  'bg-yellow-100',
  'bg-red-100',
  'bg-indigo-100',
  'bg-teal-100',
  'bg-rose-100',
]

// Couleurs de fond pour les catégories rectangulaires
const rectBgColors = [
  'bg-purple-50',
  'bg-pink-50',
  'bg-blue-50',
  'bg-orange-50',
  'bg-green-50',
  'bg-yellow-50',
  'bg-red-50',
  'bg-indigo-50',
]

// Pourcentages de remise (statiques)
const discountBanners = [
  { percent: '5',  label: 've üzeri indirim', bg: 'bg-orange-50',  text: 'text-orange-500' },
  { percent: '10', label: 've üzeri indirim', bg: 'bg-green-50',   text: 'text-green-500'  },
  { percent: '30', label: 've üzeri indirim', bg: 'bg-blue-50',    text: 'text-blue-500'   },
  { percent: '50', label: 've üzeri indirim', bg: 'bg-pink-50',    text: 'text-pink-500'   },
]

// Grille 3 colonnes (statique - à remplir manuellement)
const promoBanners = [
  { id: 1, image: null, alt: 'Bannière promo 1' },
  { id: 2, image: null, alt: 'Bannière promo 2' },
  { id: 3, image: null, alt: 'Bannière promo 3' },
]
</script>

<template>
  <div class="bg-gray-100 min-h-screen">

    <!-- ══════════════════════════════════════════════════════════════════════
         1️⃣  SECTION CATÉGORIES CIRCULAIRES (sans parent)
    ══════════════════════════════════════════════════════════════════════ -->
    <section v-if="rootCategories.length > 0" class="max-w-[1400px] mx-auto px-4 md:px-6 py-6">
      <div class="bg-white rounded-xl p-4 shadow-sm">
        <div class="flex items-center gap-4 overflow-x-auto scrollbar-hide pb-1">
          <Link
            v-for="(cat, index) in rootCategories"
            :key="cat.id"
            :href="route('shop', { category: cat.slug })"
            class="flex flex-col items-center gap-2 min-w-[80px] group"
          >
            <!-- Cercle -->
            <div
              :class="[
                'w-16 h-16 md:w-20 md:h-20 rounded-full flex items-center justify-center overflow-hidden transition-transform duration-200 group-hover:scale-105 shadow-sm',
                circleColors[index % circleColors.length]
              ]"
            >
              <img
                v-if="cat.image"
                :src="cat.image"
                :alt="cat.name"
                class="w-full h-full object-cover"
              />
              <span v-else class="text-2xl font-bold text-gray-500 uppercase">
                {{ cat.name.charAt(0) }}
              </span>
            </div>
            <!-- Nom -->
            <span class="text-xs text-center text-gray-700 font-medium leading-tight line-clamp-2 max-w-[80px]">
              {{ cat.name }}
            </span>
          </Link>
        </div>
      </div>
    </section>

    <!-- SECTION : Produits populaires -->
    <section class="max-w-[1400px] mx-auto px-4 md:px-6 py-6">
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-xl md:text-2xl font-bold text-gray-900">Produits populaires</h2>
        <Link :href="route('shop')"
          class="flex items-center gap-1 text-sm font-medium text-gray-700 hover:text-[#f27a1a] transition-colors">
          Afficher tout <i class="fas fa-chevron-right text-xs"></i>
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

        <div ref="carouselRef" class="flex overflow-x-auto gap-3 scrollbar-hide pb-2">
          <div
            v-for="product in popularProducts"
            :key="product.id"
            class="product-card bg-white rounded-lg overflow-hidden cursor-pointer transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5 group relative flex-shrink-0"
            style="width: calc((100% - 5 * 0.75rem) / 6);"
          >
            <Link :href="`/shop/${product.slug}`" class="block">

              <!-- Zone image -->
              <div class="relative bg-gray-50 overflow-hidden" style="aspect-ratio: 3/4;">
                <img
                  :src="getProductImage(product)"
                  :alt="product.name"
                  class="absolute inset-0 w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                />

                <!-- Badge "EN ÇOK SATAN" haut gauche -->
                <div class="absolute top-2 left-2 z-10">
                  <div class="bg-[#f27a1a] text-white rounded-lg px-2 py-1 text-center leading-tight shadow">
                    <div class="text-[9px] font-semibold tracking-wide">EN ÇOK</div>
                    <div class="text-[10px] font-black tracking-wide">SATAN</div>
                  </div>
                </div>

                <!-- Badge réduction haut droite (si applicable) -->
                <div v-if="product.discount_percent" class="absolute top-2 right-2 z-10">
                  <div class="bg-red-500 text-white rounded-lg px-2 py-1 text-center leading-tight shadow">
                    <div class="text-[9px] font-semibold">-%{{ product.discount_percent }}</div>
                  </div>
                </div>

                <!-- Bouton favori (hover) -->
                <button
                  v-if="!product.discount_percent"
                  @click.prevent.stop="toggleFavorite(product.id)"
                  class="favorite-btn absolute top-2 right-2 w-8 h-8 bg-white rounded-full flex items-center justify-center shadow-md z-10"
                >
                  <i :class="favorites.has(product.id) ? 'fas fa-heart text-red-500' : 'far fa-heart text-gray-500'"></i>
                </button>

                <!-- Barre "Produit le plus vendu" bas de l'image -->
                <div class="absolute bottom-0 left-0 right-0 bg-[#f27a1a] text-white text-[10px] font-semibold py-1 px-2 flex items-center gap-1 z-10">
                  <i class="fas fa-circle-check text-[9px]"></i>
                  Produit le plus vendu
                </div>
              </div>

              <!-- Infos produit -->
              <div class="p-2.5">
                <h3 class="text-xs font-medium text-gray-900 line-clamp-2 mb-1.5 leading-snug">{{ product.name }}</h3>

                <!-- Étoiles + avis -->
                <div class="flex items-center gap-1 mb-1">
                  <span class="text-[11px] font-semibold text-gray-800">{{ product.rating }}</span>
                  <div class="inline-flex gap-0.5">
                    <template v-for="(star, i) in getStars(product.rating)" :key="i">
                      <i v-if="star === 'full'"      class="fas fa-star text-[10px]"          style="color:#ffa500;"></i>
                      <i v-else-if="star === 'half'" class="fas fa-star-half-alt text-[10px]" style="color:#ffa500;"></i>
                      <i v-else                      class="far fa-star text-[10px] text-gray-300"></i>
                    </template>
                  </div>
                  <span class="text-[10px] text-gray-500">({{ product.reviews_count.toLocaleString('fr-FR') }})</span>
                </div>

                <!-- Personnes l'ont dans le panier -->
                <p class="text-[10px] mb-1.5 flex items-center gap-1" style="color:#f27a1a;">
                  <i class="fas fa-heart text-[9px]"></i>
                  <span>{{ product.cart_count.toLocaleString('fr-FR') }} personnes l'ont…</span>
                </p>

                <!-- Livraison -->
                <div class="mb-1.5">
                  <span v-if="product.shipping_type === 'free'"
                    class="inline-flex items-center gap-1 text-[10px] text-gray-600 bg-gray-100 rounded px-1.5 py-0.5">
                    <i class="fas fa-truck text-[9px]"></i> Livraison gratuite
                  </span>
                  <span v-else-if="product.shipping_type === 'opportunity'"
                    class="inline-flex items-center gap-1 text-[10px] text-purple-600 bg-purple-50 rounded px-1.5 py-0.5">
                    <i class="fas fa-tag text-[9px]"></i> Opportunité de coupon
                  </span>
                  <span v-else
                    class="inline-flex items-center gap-1 text-[10px] text-gray-500 bg-gray-50 rounded px-1.5 py-0.5">
                    <i class="fas fa-box text-[9px]"></i> Cargo offert
                  </span>
                </div>

                <!-- Achetez-en 3, payez-en 2 -->
                <p v-if="product.buy3pay2" class="text-[10px] text-[#f27a1a] mb-1.5 font-medium">
                  <i class="fas fa-gift text-[9px]"></i> Achetez-en 3, payez-en 2
                </p>

                <!-- Prix -->
                <div class="flex items-baseline gap-1.5 flex-wrap">
                  <p class="text-base font-bold" style="color:#f27a1a;">{{ formatPrice(product.price) }}</p>
                  <p v-if="product.original_price" class="text-xs text-gray-400 line-through">
                    {{ formatPrice(product.original_price) }}
                  </p>
                </div>
              </div>
            </Link>
          </div>
        </div>
      </div>
    </section>
    <!-- ══════════════════════════════════════════════════════════════════════
         2️⃣  SECTION BANNIÈRES DE REMISE (statique)
    ══════════════════════════════════════════════════════════════════════ -->
    <section class="max-w-[1400px] mx-auto px-4 md:px-6 pb-6">
      <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4">
        <div
          v-for="banner in discountBanners"
          :key="banner.percent"
          :class="[
            'rounded-xl p-6 flex flex-col items-center justify-center cursor-pointer hover:shadow-md transition-shadow',
            banner.bg
          ]"
        >
          <span :class="['text-4xl md:text-5xl font-black', banner.text]">
            %{{ banner.percent }}
          </span>
          <span class="text-sm md:text-base text-gray-600 font-medium mt-1">
            {{ banner.label }}
          </span>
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
            </div>
            <div class="p-3">
              <h3 class="text-xs md:text-sm font-medium text-gray-900 line-clamp-2 mb-2">{{ product.name }}</h3>
              <p class="text-lg md:text-xl font-bold" style="color: #f27a1a;">{{ formatPrice(product.price) }}</p>
            </div>
          </Link>
        </div>
      </div>
    </section>

    <!-- ══════════════════════════════════════════════════════════════════════
         3️⃣  SECTION CATÉGORIES RECTANGULAIRES
    ══════════════════════════════════════════════════════════════════════ -->
    <section v-if="rectangleCategories.length > 0" class="max-w-[1400px] mx-auto px-4 md:px-6 pb-6">
      <h2 class="text-xl md:text-2xl font-bold text-gray-900 mb-4">Découvrez toutes les catégories</h2>
      <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-8 gap-3">
        <Link
          v-for="(cat, index) in rectangleCategories"
          :key="cat.id"
          :href="route('shop', { category: cat.slug })"
          :class="[
            'group rounded-xl overflow-hidden relative flex flex-col items-center justify-end cursor-pointer transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5',
            rectBgColors[index % rectBgColors.length]
          ]"
          style="aspect-ratio: 3/4;"
        >
          <!-- Badge % déco -->
          <span class="absolute top-2 right-2 bg-red-500 text-white text-[10px] font-bold w-6 h-6 rounded-full flex items-center justify-center z-10">
            %
          </span>

          <!-- Image ou placeholder -->
          <div class="absolute inset-0 flex items-center justify-center p-4">
            <img
              v-if="cat.image"
              :src="cat.image"
              :alt="cat.name"
              class="w-full h-full object-contain transition-transform duration-300 group-hover:scale-105 drop-shadow-md"
            />
            <div v-else class="w-3/4 h-3/4 rounded-xl bg-white/50 flex items-center justify-center">
              <span class="text-3xl font-black text-gray-400 uppercase">{{ cat.name.charAt(0) }}</span>
            </div>
          </div>

          <!-- Nom en bas -->
          <div class="relative z-10 w-full bg-white/80 backdrop-blur-sm px-2 py-2 text-center">
            <span class="text-xs font-semibold text-gray-800 line-clamp-1">{{ cat.name }}</span>
          </div>
        </Link>
      </div>
    </section>

    <section class="max-w-[1400px] mx-auto px-4 md:px-6 pb-6">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

        <!-- Bannière 1 -->
        <a href="#" class="block rounded-xl overflow-hidden group hover:shadow-lg transition-shadow bg-white">
          <img src="/banniere/image1.webp" alt="image"
            class="w-full h-auto block transition-transform duration-300 group-hover:scale-105" />
        </a>

        <!-- Bannière 2 -->
        <a href="#" class="block rounded-xl overflow-hidden group hover:shadow-lg transition-shadow bg-white">
          <img src="/banniere/image2.webp" alt="image"
            class="w-full h-auto block transition-transform duration-300 group-hover:scale-105" />
        </a>

        <!-- Bannière 3 -->
        <a href="#" class="block rounded-xl overflow-hidden group hover:shadow-lg transition-shadow bg-white">
          <img src="/banniere/image3.webp" alt="image"
            class="w-full h-auto block transition-transform duration-300 group-hover:scale-105" />
        </a>

      </div>
    </section>

    <section class="max-w-[1400px] mx-auto px-4 md:px-6 pb-6">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

        <!-- Bannière 1 -->
        <a href="#" class="block rounded-xl overflow-hidden group hover:shadow-lg transition-shadow bg-white">
          <img src="/banniere/image4.webp" alt="image"
            class="w-full h-auto block transition-transform duration-300 group-hover:scale-105" />
        </a>

        <!-- Bannière 2 -->
        <a href="#" class="block rounded-xl overflow-hidden group hover:shadow-lg transition-shadow bg-white">
          <img src="/banniere/image5.webp" alt="image"
            class="w-full h-auto block transition-transform duration-300 group-hover:scale-105" />
        </a>

        <!-- Bannière 3 -->
        <a href="#" class="block rounded-xl overflow-hidden group hover:shadow-lg transition-shadow bg-white">
          <img src="/banniere/image6.webp" alt="image"
            class="w-full h-auto block transition-transform duration-300 group-hover:scale-105" />
        </a>

      </div>
    </section>

    <section class="max-w-[1400px] mx-auto px-4 md:px-6 pb-6">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

        <!-- Bannière 1 -->
        <a href="#" class="block rounded-xl overflow-hidden group hover:shadow-lg transition-shadow bg-white">
          <img src="/banniere/image7.webp" alt="image"
            class="w-full h-auto block transition-transform duration-300 group-hover:scale-105" />
        </a>

        <!-- Bannière 2 -->
        <a href="#" class="block rounded-xl overflow-hidden group hover:shadow-lg transition-shadow bg-white">
          <img src="/banniere/image8.webp" alt="image"
            class="w-full h-auto block transition-transform duration-300 group-hover:scale-105" />
        </a>

        <!-- Bannière 3 -->
        <a href="#" class="block rounded-xl overflow-hidden group hover:shadow-lg transition-shadow bg-white">
          <img src="/banniere/image9.webp" alt="image"
            class="w-full h-auto block transition-transform duration-300 group-hover:scale-105" />
        </a>

      </div>
    </section>

    <section class="max-w-[1400px] mx-auto px-4 md:px-6 pb-6">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

        <!-- Bannière 1 -->
        <a href="#" class="block rounded-xl overflow-hidden group hover:shadow-lg transition-shadow bg-white">
          <img src="/banniere/image10.webp" alt="image"
            class="w-full h-auto block transition-transform duration-300 group-hover:scale-105" />
        </a>

        <!-- Bannière 2 -->
        <a href="#" class="block rounded-xl overflow-hidden group hover:shadow-lg transition-shadow bg-white">
          <img src="/banniere/image4.webp" alt="image"
            class="w-full h-auto block transition-transform duration-300 group-hover:scale-105" />
        </a>

        <!-- Bannière 3 -->
        <a href="#" class="block rounded-xl overflow-hidden group hover:shadow-lg transition-shadow bg-white">
          <img src="/banniere/image2.webp" alt="image"
            class="w-full h-auto block transition-transform duration-300 group-hover:scale-105" />
        </a>

      </div>
    </section>

    <!-- ══════════════════════════════════════════════════════════════════════
         SECTION : Suggestions
    ══════════════════════════════════════════════════════════════════════ -->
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
.line-clamp-1 {
  display: -webkit-box;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>