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
const quantity           = ref(1)
const selectedSize       = ref(null)
const selectedColor      = ref(null)
const isFavorite         = ref(false)
const addingToCart       = ref(false)
const sizeError          = ref(false)   // ← affiche l'alerte si on oublie la taille

// Les couleurs restent statiques pour l'instant
const availableColors = ref([
  { name: 'Noir',  hex: '#000000' },
  { name: 'Blanc', hex: '#FFFFFF' },
  { name: 'Bleu',  hex: '#1e3a8a' },
  { name: 'Rouge', hex: '#dc2626' },
])

// ── Image courante ───────────────────────────────────────────────────────────
const currentImage = computed(() => {
  if (props.product.images.length === 0) {
    return 'https://via.placeholder.com/600x800?text=No+Image'
  }
  return props.product.images[selectedImageIndex.value]?.path
      ?? props.product.main_image
})

// ── Stock global affiché ─────────────────────────────────────────────────────
// Si le produit a des tailles et qu'une est sélectionnée → stock de cette taille
// Sinon → stock global du produit
const displayedStock = computed(() => {
  if (props.product.has_sizes && selectedSize.value) {
    return props.product.sizes.find(s => s.size === selectedSize.value)?.stock_quantity ?? 0
  }
  return props.product.stock_quantity
})

const isInStock = computed(() => displayedStock.value > 0)

const stockStatus = computed(() => {
  if (displayedStock.value === 0) return { text: 'Rupture de stock',                           class: 'text-red-600'    }
  if (displayedStock.value <= 5)  return { text: `Plus que ${displayedStock.value} en stock !`, class: 'text-orange-600' }
  return                                  { text: 'En stock',                                   class: 'text-green-600'  }
})

// ── Peut-on ajouter au panier ? ──────────────────────────────────────────────
const canAddToCart = computed(() => {
  if (!isInStock.value || addingToCart.value) return false
  // Si le produit a des tailles, une taille doit être sélectionnée
  if (props.product.has_sizes && !selectedSize.value) return false
  return true
})

// ── Quantité max autorisée ───────────────────────────────────────────────────
const maxQuantity = computed(() => displayedStock.value)

const selectImage = (index) => { selectedImageIndex.value = index }

const toggleFavorite = () => { isFavorite.value = !isFavorite.value }

const incrementQuantity = () => {
  if (quantity.value < maxQuantity.value) quantity.value++
}

const decrementQuantity = () => {
  if (quantity.value > 1) quantity.value--
}

const selectSize = (sizeOption) => {
  if (!sizeOption.in_stock) return
  selectedSize.value = sizeOption.size
  sizeError.value    = false  // reset l'erreur si l'utilisateur choisit une taille
  // Remet la quantité à 1 si elle dépasse le stock de la nouvelle taille
  if (quantity.value > sizeOption.stock_quantity) quantity.value = 1
}

// ── Ajout au panier ──────────────────────────────────────────────────────────
const addToCart = () => {
  // Si taille obligatoire et non sélectionnée → afficher l'erreur
  if (props.product.has_sizes && !selectedSize.value) {
    sizeError.value = true
    return
  }

  addingToCart.value = true

  router.post(route('cart.store'), {
    product_id: props.product.id,
    quantity:   quantity.value,
    size:       selectedSize.value,
    color:      selectedColor.value?.name || null,
  }, {
    preserveScroll: true,
    onSuccess: () => { quantity.value = 1 },
    onFinish:  () => { addingToCart.value = false },
  })
}

// ── Acheter maintenant ───────────────────────────────────────────────────────
const buyNow = () => {
  if (props.product.has_sizes && !selectedSize.value) {
    sizeError.value = true
    return
  }

  addingToCart.value = true

  router.post(route('cart.store'), {
    product_id: props.product.id,
    quantity:   quantity.value,
    size:       selectedSize.value,
    color:      selectedColor.value?.name || null,
  }, {
    onSuccess: () => { router.visit(route('cart')) },
    onFinish:  () => { addingToCart.value = false },
  })
}

const getStars = (rating) => {
  const stars = []
  for (let i = 1; i <= 5; i++) {
    if (rating >= i)           stars.push('full')
    else if (rating >= i - 0.5) stars.push('half')
    else                        stars.push('empty')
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
              <img :src="currentImage" :alt="product.name" class="w-full h-full object-cover" />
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
                <img :src="image.path" :alt="`${product.name} ${index + 1}`" class="w-full h-full object-cover" />
              </button>
            </div>
          </div>

          <!-- Informations produit -->
          <div class="space-y-6">

            <!-- Catégorie -->
            <Link
              :href="route('shop', { category: product.category.slug })"
              class="inline-block text-sm text-[#f27a1a] hover:underline"
            >
              {{ product.category.name }}
            </Link>

            <!-- Titre & SKU -->
            <div>
              <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">{{ product.name }}</h1>
              <p class="text-sm text-gray-500">Référence : {{ product.sku }}</p>
            </div>

            <!-- Étoiles -->
            <div class="flex items-center gap-3">
              <span class="text-lg font-semibold text-gray-900">{{ product.rating }}</span>
              <div class="inline-flex gap-0.5">
                <template v-for="(star, i) in getStars(product.rating)" :key="i">
                  <i v-if="star === 'full'"  class="fas fa-star text-sm"          style="color: #ffa500;"></i>
                  <i v-else-if="star === 'half'" class="fas fa-star-half-alt text-sm" style="color: #ffa500;"></i>
                  <i v-else                  class="far fa-star text-sm text-gray-300"></i>
                </template>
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
            <p :class="['text-sm font-semibold', stockStatus.class]">
              <i class="fas fa-circle text-xs mr-1"></i>
              {{ stockStatus.text }}
            </p>

            <!-- ── Sélecteur de taille (dynamique depuis la BDD) ──────────── -->
            <div v-if="product.has_sizes && product.sizes.length > 0">
              <div class="flex items-center justify-between mb-3">
                <p class="text-sm font-semibold text-gray-900">
                  Taille
                  <span v-if="selectedSize" class="font-normal text-gray-600 ml-1">— {{ selectedSize }}</span>
                </p>
                <!-- Optionnel : lien vers un guide des tailles -->
                <!-- <a href="#" class="text-xs text-[#f27a1a] underline">Guide des tailles</a> -->
              </div>

              <div class="flex flex-wrap gap-2">
                <button
                  v-for="sizeOption in product.sizes"
                  :key="sizeOption.size"
                  @click="selectSize(sizeOption)"
                  :disabled="!sizeOption.in_stock"
                  :title="!sizeOption.in_stock ? 'Taille épuisée' : sizeOption.size_label"
                  :class="[
                    'px-3 py-2 border rounded-lg text-sm font-medium transition-all relative',
                    !sizeOption.in_stock
                      ? 'border-gray-200 text-gray-300 cursor-not-allowed line-through bg-gray-50'
                      : selectedSize === sizeOption.size
                        ? 'border-[#f27a1a] bg-[#f27a1a] text-white shadow-sm'
                        : 'border-gray-300 text-gray-700 hover:border-[#f27a1a] hover:text-[#f27a1a]'
                  ]"
                >
                  {{ sizeOption.size }}
                  <!-- Petite barre diagonale pour les tailles épuisées -->
                  <span
                    v-if="!sizeOption.in_stock"
                    class="absolute inset-0 flex items-center justify-center pointer-events-none"
                    aria-hidden="true"
                  >
                    <svg class="w-full h-full text-gray-300" viewBox="0 0 40 40" preserveAspectRatio="none">
                      <line x1="0" y1="40" x2="40" y2="0" stroke="currentColor" stroke-width="1.5"/>
                    </svg>
                  </span>
                </button>
              </div>

              <!-- Message d'erreur si on tente d'ajouter sans taille -->
              <p v-if="sizeError" class="mt-2 text-red-500 text-xs flex items-center gap-1">
                <i class="fas fa-exclamation-circle"></i>
                Veuillez sélectionner une taille avant d'ajouter au panier.
              </p>
            </div>
            <!-- ─────────────────────────────────────────────────────────────── -->

            <!-- Sélecteur de couleur -->
            <div>
              <p class="text-sm font-semibold text-gray-900 mb-3">
                Couleur
                <span v-if="selectedColor" class="font-normal text-gray-600 ml-1">— {{ selectedColor.name }}</span>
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
                  <span v-if="color.hex === '#FFFFFF'" class="block w-full h-full rounded-full border border-gray-200"></span>
                </button>
              </div>
            </div>

            <!-- Quantité -->
            <div>
              <p class="text-sm font-semibold text-gray-900 mb-3">Quantité</p>
              <div class="flex items-center gap-3">
                <div class="flex items-center border border-gray-300 rounded-lg">
                  <button
                    @click="decrementQuantity"
                    :disabled="quantity <= 1"
                    class="px-4 py-2 hover:bg-gray-100 transition-colors disabled:opacity-40"
                  >
                    <i class="fas fa-minus text-sm"></i>
                  </button>
                  <input
                    v-model.number="quantity"
                    type="number"
                    min="1"
                    :max="maxQuantity"
                    class="w-16 text-center border-x border-gray-300 py-2 focus:outline-none"
                  />
                  <button
                    @click="incrementQuantity"
                    :disabled="quantity >= maxQuantity"
                    class="px-4 py-2 hover:bg-gray-100 transition-colors disabled:opacity-40"
                  >
                    <i class="fas fa-plus text-sm"></i>
                  </button>
                </div>
                <span class="text-sm text-gray-600">{{ displayedStock }} disponible(s)</span>
              </div>
            </div>

            <!-- Boutons d'action -->
            <div class="space-y-3">
              <div class="flex gap-3">
                <button
                  @click="addToCart"
                  :disabled="addingToCart || displayedStock === 0"
                  :class="[
                    'flex-1 py-3 rounded-lg font-semibold transition-all flex items-center justify-center gap-2',
                    displayedStock > 0 && !addingToCart
                      ? 'bg-[#f27a1a] text-white hover:bg-[#e06910]'
                      : 'bg-gray-300 text-gray-500 cursor-not-allowed'
                  ]"
                >
                  <i v-if="addingToCart" class="fas fa-spinner fa-spin"></i>
                  <i v-else class="fas fa-shopping-cart"></i>
                  {{ addingToCart ? 'Ajout en cours…' : displayedStock > 0 ? 'Ajouter au panier' : 'Rupture de stock' }}
                </button>

                <button
                  @click="toggleFavorite"
                  :class="[
                    'px-6 py-3 rounded-lg border-2 transition-all',
                    isFavorite ? 'border-red-500 bg-red-50' : 'border-gray-300 hover:border-[#f27a1a]'
                  ]"
                >
                  <i :class="isFavorite ? 'fas fa-heart text-red-500' : 'far fa-heart text-gray-600'"></i>
                </button>
              </div>

              <button
                @click="buyNow"
                :disabled="addingToCart || displayedStock === 0"
                :class="[
                  'w-full py-3 rounded-lg font-semibold border-2 transition-all',
                  displayedStock > 0 && !addingToCart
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
                <span>Livraison offerte dès 50€</span>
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
          <p class="text-gray-600 leading-relaxed whitespace-pre-line">{{ product.description }}</p>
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
            class="bg-white rounded-lg overflow-hidden transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5 group"
          >
            <div class="relative aspect-[3/4] bg-gray-50 overflow-hidden">
              <img
                :src="getProductImage(similarProduct)"
                :alt="similarProduct.name"
                class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
              />
            </div>
            <div class="p-3">
              <h3 class="text-xs md:text-sm font-medium text-gray-900 line-clamp-2 mb-2">{{ similarProduct.name }}</h3>
              <div class="flex items-center gap-1 mb-2">
                <span class="text-xs font-semibold">{{ similarProduct.rating }}</span>
                <div class="inline-flex gap-0.5 text-[10px]">
                  <template v-for="(star, i) in getStars(similarProduct.rating)" :key="i">
                    <i v-if="star === 'full'"  class="fas fa-star"          style="color: #ffa500;"></i>
                    <i v-else-if="star === 'half'" class="fas fa-star-half-alt" style="color: #ffa500;"></i>
                    <i v-else                  class="far fa-star text-gray-300"></i>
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
input[type="number"]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
input[type="number"] { -moz-appearance: textfield; }
</style>