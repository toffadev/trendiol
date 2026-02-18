<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import MainLayout from '@client/Layouts/MainLayout.vue'
import { Link } from '@inertiajs/vue3'

defineOptions({ layout: MainLayout })

const props = defineProps({
  product: {
    type: Object,
    required: true
  },
  similarProducts: {
    type: Array,
    default: () => []
  },
  breadcrumb: {
    type: Array,
    default: () => []
  }
})

const selectedImageIndex = ref(0)
const quantity = ref(1)
const selectedSize = ref(null)
const selectedColor = ref(null)
const isFavorite = ref(false)
const addingToCart = ref(false)

const availableSizes = ref(['XS', 'S', 'M', 'L', 'XL', 'XXL'])
const availableColors = ref([
  { name: 'Noir', hex: '#000000' },
  { name: 'Blanc', hex: '#FFFFFF' },
  { name: 'Bleu', hex: '#1e3a8a' },
  { name: 'Rouge', hex: '#dc2626' },
])

const currentImage = computed(() => {
  if (props.product.images.length === 0) {
    return 'https://via.placeholder.com/600x800?text=No+Image'
  }
  return props.product.images[selectedImageIndex.value]?.path || props.product.main_image
})

const isInStock = computed(() => props.product.stock_quantity > 0)

const stockStatus = computed(() => {
  if (props.product.stock_quantity === 0) return { text: 'Rupture de stock', class: 'text-red-600' }
  if (props.product.stock_quantity <= 5) return { text: `Plus que ${props.product.stock_quantity} en stock !`, class: 'text-orange-600' }
  return { text: 'En stock', class: 'text-green-600' }
})

const canAddToCart = computed(() => {
  return isInStock.value && !addingToCart.value
})

const selectImage = (index) => {
  selectedImageIndex.value = index
}

const toggleFavorite = () => {
  isFavorite.value = !isFavorite.value
}

const incrementQuantity = () => {
  if (quantity.value < props.product.stock_quantity) quantity.value++
}

const decrementQuantity = () => {
  if (quantity.value > 1) quantity.value--
}

const addToCart = () => {
  if (!canAddToCart.value) return

  addingToCart.value = true

  router.post(route('cart.store'), {
    product_id: props.product.id,
    quantity: quantity.value,
    size: selectedSize.value,
    color: selectedColor.value?.name || null,
  }, {
    preserveScroll: true,
    onSuccess: () => {
      quantity.value = 1
    },
    onFinish: () => {
      addingToCart.value = false
    }
  })
}

const buyNow = () => {
  if (!canAddToCart.value) return

  addingToCart.value = true

  router.post(route('cart.store'), {
    product_id: props.product.id,
    quantity: quantity.value,
    size: selectedSize.value,
    color: selectedColor.value?.name || null,
  }, {
    onSuccess: () => {
      router.visit(route('cart'))
    },
    onFinish: () => {
      addingToCart.value = false
    }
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

const formatPrice = (price) => {
  return new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'EUR'
  }).format(price)
}

const getProductImage = (product) => {
  return product.main_image || 'https://via.placeholder.com/400x533?text=No+Image'
}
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
          <span v-else class="text-gray-900 font-medium line-clamp-1">{{ item.label }}</span>
          <i v-if="index < breadcrumb.length - 1" class="fas fa-chevron-right text-xs"></i>
        </template>
      </div>

      <!-- Fiche produit -->
      <div class="bg-white rounded-lg p-4 md:p-8 mb-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

          <!-- Galerie d'images -->
          <div class="space-y-4">
            <div class="aspect-[3/4] bg-gray-100 rounded-lg overflow-hidden">
              <img
                :src="currentImage"
                :alt="product.name"
                class="w-full h-full object-cover"
              />
            </div>

            <div v-if="product.images.length > 1" class="grid grid-cols-4 gap-2">
              <button
                v-for="(image, index) in product.images"
                :key="image.id"
                @click="selectImage(index)"
                :class="[
                  'aspect-[3/4] rounded-lg overflow-hidden border-2 transition-all',
                  selectedImageIndex === index
                    ? 'border-[#f27a1a]'
                    : 'border-gray-200 hover:border-gray-400'
                ]"
              >
                <img
                  :src="image.path"
                  :alt="`${product.name} ${index + 1}`"
                  class="w-full h-full object-cover"
                />
              </button>
            </div>
          </div>

          <!-- Informations produit -->
          <div class="space-y-6">

            <!-- Catégorie -->
            <div>
              <Link
                :href="route('shop', { category: product.category.slug })"
                class="inline-block text-sm text-[#f27a1a] hover:underline mb-2"
              >
                {{ product.category.name }}
              </Link>
            </div>

            <!-- Titre & SKU -->
            <div>
              <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">{{ product.name }}</h1>
              <p class="text-sm text-gray-600">Référence : {{ product.sku }}</p>
            </div>

            <!-- Avis / Étoiles -->
            <div class="flex items-center gap-3">
              <div class="flex items-center gap-1">
                <span class="text-lg font-semibold text-gray-900">{{ product.rating }}</span>
                <div class="inline-flex gap-0.5">
                  <template v-for="(star, i) in getStars(product.rating)" :key="i">
                    <i v-if="star === 'full'" class="fas fa-star text-sm" style="color: #ffa500;"></i>
                    <i v-else-if="star === 'half'" class="fas fa-star-half-alt text-sm" style="color: #ffa500;"></i>
                    <i v-else class="far fa-star text-sm text-gray-300"></i>
                  </template>
                </div>
              </div>
              <span class="text-sm text-gray-600">({{ product.reviews_count }} avis)</span>
            </div>

            <!-- Prix -->
            <div class="flex items-center gap-4">
              <p class="text-3xl font-bold" style="color: #f27a1a;">{{ formatPrice(product.price) }}</p>
              <span v-if="product.is_featured" class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-sm font-semibold">
                Meilleure vente
              </span>
            </div>

            <!-- Disponibilité -->
            <div>
              <p :class="['text-sm font-semibold', stockStatus.class]">
                <i class="fas fa-circle text-xs mr-1"></i>
                {{ stockStatus.text }}
              </p>
            </div>

            <!-- Sélecteur de taille -->
            <div>
              <p class="text-sm font-semibold text-gray-900 mb-3">
                Taille : <span v-if="selectedSize" class="font-normal">{{ selectedSize }}</span>
              </p>
              <div class="flex flex-wrap gap-2">
                <button
                  v-for="size in availableSizes"
                  :key="size"
                  @click="selectedSize = size"
                  :class="[
                    'px-4 py-2 border rounded-lg text-sm font-medium transition-all',
                    selectedSize === size
                      ? 'border-[#f27a1a] bg-[#f27a1a] text-white'
                      : 'border-gray-300 text-gray-700 hover:border-[#f27a1a]'
                  ]"
                >
                  {{ size }}
                </button>
              </div>
            </div>

            <!-- Sélecteur de couleur -->
            <div>
              <p class="text-sm font-semibold text-gray-900 mb-3">
                Couleur : <span v-if="selectedColor" class="font-normal">{{ selectedColor.name }}</span>
              </p>
              <div class="flex flex-wrap gap-3">
                <button
                  v-for="color in availableColors"
                  :key="color.name"
                  @click="selectedColor = color"
                  :class="[
                    'w-10 h-10 rounded-full border-2 transition-all',
                    selectedColor?.name === color.name
                      ? 'border-[#f27a1a] scale-110'
                      : 'border-gray-300 hover:border-gray-400'
                  ]"
                  :style="{ backgroundColor: color.hex }"
                  :title="color.name"
                >
                  <span
                    v-if="color.hex === '#FFFFFF'"
                    class="block w-full h-full rounded-full border border-gray-200"
                  ></span>
                </button>
              </div>
            </div>

            <!-- Sélecteur de quantité -->
            <div>
              <p class="text-sm font-semibold text-gray-900 mb-3">Quantité</p>
              <div class="flex items-center gap-3">
                <div class="flex items-center border border-gray-300 rounded-lg">
                  <button
                    @click="decrementQuantity"
                    class="px-4 py-2 hover:bg-gray-100 transition-colors"
                    :disabled="quantity <= 1"
                  >
                    <i class="fas fa-minus text-sm"></i>
                  </button>
                  <input
                    v-model.number="quantity"
                    type="number"
                    min="1"
                    :max="product.stock_quantity"
                    class="w-16 text-center border-x border-gray-300 py-2 focus:outline-none"
                  />
                  <button
                    @click="incrementQuantity"
                    class="px-4 py-2 hover:bg-gray-100 transition-colors"
                    :disabled="quantity >= product.stock_quantity"
                  >
                    <i class="fas fa-plus text-sm"></i>
                  </button>
                </div>
                <span class="text-sm text-gray-600">{{ product.stock_quantity }} disponible(s)</span>
              </div>
            </div>

            <!-- Boutons d'action -->
            <div class="space-y-3">
              <div class="flex gap-3">
                <button
                  @click="addToCart"
                  :disabled="!canAddToCart"
                  :class="[
                    'flex-1 py-3 rounded-lg font-semibold transition-all flex items-center justify-center gap-2',
                    canAddToCart
                      ? 'bg-[#f27a1a] text-white hover:bg-[#e06910]'
                      : 'bg-gray-300 text-gray-500 cursor-not-allowed'
                  ]"
                >
                  <i v-if="addingToCart" class="fas fa-spinner fa-spin"></i>
                  <i v-else class="fas fa-shopping-cart"></i>
                  {{
                    addingToCart
                      ? 'Ajout en cours…'
                      : isInStock
                        ? 'Ajouter au panier'
                        : 'Rupture de stock'
                  }}
                </button>
                <button
                  @click="toggleFavorite"
                  :class="[
                    'px-6 py-3 rounded-lg border-2 transition-all',
                    isFavorite
                      ? 'border-red-500 bg-red-50'
                      : 'border-gray-300 hover:border-[#f27a1a]'
                  ]"
                >
                  <i :class="isFavorite ? 'fas fa-heart text-red-500' : 'far fa-heart text-gray-600'"></i>
                </button>
              </div>

              <button
                @click="buyNow"
                :disabled="!canAddToCart"
                :class="[
                  'w-full py-3 rounded-lg font-semibold border-2 transition-all',
                  canAddToCart
                    ? 'border-[#f27a1a] text-[#f27a1a] hover:bg-[#f27a1a] hover:text-white'
                    : 'border-gray-300 text-gray-500 cursor-not-allowed'
                ]"
              >
                Acheter maintenant
              </button>
            </div>

            <!-- Avantages -->
            <div class="border-t pt-6 space-y-3">
              <div class="flex items-center gap-3 text-sm text-gray-600">
                <i class="fas fa-truck text-[#f27a1a]"></i>
                <span>Livraison offerte dès 50€ d'achat</span>
              </div>
              <div class="flex items-center gap-3 text-sm text-gray-600">
                <i class="fas fa-undo text-[#f27a1a]"></i>
                <span>Retour sous 30 jours</span>
              </div>
              <div class="flex items-center gap-3 text-sm text-gray-600">
                <i class="fas fa-shield-alt text-[#f27a1a]"></i>
                <span>Paiement sécurisé</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Description -->
        <div class="mt-12 border-t pt-8">
          <h2 class="text-xl font-bold text-gray-900 mb-4">Description du produit</h2>
          <div class="prose prose-gray max-w-none">
            <p class="text-gray-600 leading-relaxed whitespace-pre-line">{{ product.description }}</p>
          </div>
        </div>
      </div>

      <!-- Produits similaires -->
      <div v-if="similarProducts.length > 0" class="mb-8">
        <h2 class="text-xl md:text-2xl font-bold text-gray-900 mb-6">Vous aimerez peut-être aussi</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3 md:gap-4">
          <Link
            v-for="similarProduct in similarProducts"
            :key="similarProduct.id"
            :href="route('product.show', similarProduct.slug)"
            class="bg-white rounded-lg overflow-hidden cursor-pointer transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5 group"
          >
            <div class="relative aspect-[3/4] bg-gray-50 overflow-hidden">
              <img
                :src="getProductImage(similarProduct)"
                :alt="similarProduct.name"
                class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
              />
            </div>
            <div class="p-3">
              <h3 class="text-xs md:text-sm font-medium text-gray-900 line-clamp-2 mb-2">
                {{ similarProduct.name }}
              </h3>
              <div class="flex items-center gap-1 mb-2">
                <span class="text-xs font-semibold">{{ similarProduct.rating }}</span>
                <div class="inline-flex gap-0.5 text-[10px]">
                  <template v-for="(star, i) in getStars(similarProduct.rating)" :key="i">
                    <i v-if="star === 'full'" class="fas fa-star" style="color: #ffa500;"></i>
                    <i v-else-if="star === 'half'" class="fas fa-star-half-alt" style="color: #ffa500;"></i>
                    <i v-else class="far fa-star text-gray-300"></i>
                  </template>
                </div>
                <span class="text-xs text-gray-500">({{ similarProduct.reviews_count }})</span>
              </div>
              <p class="text-lg font-bold" style="color: #f27a1a;">{{ formatPrice(similarProduct.price) }}</p>
            </div>
          </Link>
        </div>
      </div>

    </div>
  </div>
</template>

<style scoped>
.line-clamp-1 {
  display: -webkit-box;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

input[type="number"] {
  -moz-appearance: textfield;
}
</style>