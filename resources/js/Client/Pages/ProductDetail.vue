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
const isFavorite         = ref(false)
const addingToCart       = ref(false)
const sizeError          = ref(false)

// Labels statiques aléatoires pour les produits similaires
const similarLabels = [
  'Le produit le plus commenté.',
  '2. Remise de 30 % sur le produit',
  'Le 5e produit le plus commenté.',
  'Le deuxième produit le plus ap…',
  'Le 6e produit le plus consulté.',
  'Le 4e produit le plus vendu.',
]

const currentImage = computed(() => {
  if (props.product.images.length === 0) {
    return 'https://via.placeholder.com/600x800?text=No+Image'
  }
  return props.product.images[selectedImageIndex.value]?.path
      ?? props.product.main_image
})

const displayedStock = computed(() => {
  if (props.product.has_sizes && selectedSize.value) {
    return props.product.sizes.find(s => s.size === selectedSize.value)?.stock_quantity ?? 0
  }
  return props.product.stock_quantity
})

const isInStock    = computed(() => displayedStock.value > 0)
const maxQuantity  = computed(() => displayedStock.value)

const stockStatus = computed(() => {
  if (displayedStock.value === 0) return { text: 'Rupture de stock',                            class: 'text-red-600'    }
  if (displayedStock.value <= 5)  return { text: `Plus que ${displayedStock.value} en stock !`, class: 'text-orange-600' }
  return                                  { text: 'En stock',                                    class: 'text-green-600'  }
})

const canAddToCart = computed(() => {
  if (!isInStock.value || addingToCart.value) return false
  if (props.product.has_sizes && !selectedSize.value) return false
  return true
})

const selectImage = (index) => { selectedImageIndex.value = index }

const prevImage = () => {
  if (selectedImageIndex.value > 0) selectedImageIndex.value--
  else selectedImageIndex.value = props.product.images.length - 1
}

const nextImage = () => {
  if (selectedImageIndex.value < props.product.images.length - 1) selectedImageIndex.value++
  else selectedImageIndex.value = 0
}

const toggleFavorite = () => { isFavorite.value = !isFavorite.value }

const incrementQuantity = () => { if (quantity.value < maxQuantity.value) quantity.value++ }
const decrementQuantity = () => { if (quantity.value > 1) quantity.value-- }

const selectSize = (sizeOption) => {
  if (!sizeOption.in_stock) return
  selectedSize.value = sizeOption.size
  sizeError.value    = false
  if (quantity.value > sizeOption.stock_quantity) quantity.value = 1
}

const addToCart = () => {
  if (props.product.has_sizes && !selectedSize.value) { sizeError.value = true; return }
  addingToCart.value = true
  router.post(route('cart.store'), {
    product_id: props.product.id,
    quantity:   quantity.value,
    size:       selectedSize.value,
    color:      null,
  }, {
    preserveScroll: true,
    onSuccess: () => { quantity.value = 1 },
    onFinish:  () => { addingToCart.value = false },
  })
}

const buyNow = () => {
  if (props.product.has_sizes && !selectedSize.value) { sizeError.value = true; return }
  addingToCart.value = true
  router.post(route('cart.store'), {
    product_id: props.product.id,
    quantity:   quantity.value,
    size:       selectedSize.value,
    color:      null,
  }, {
    onSuccess: () => { router.visit(route('cart')) },
    onFinish:  () => { addingToCart.value = false },
  })
}

const getStars = (rating) => {
  const stars = []
  for (let i = 1; i <= 5; i++) {
    if (rating >= i)            stars.push('full')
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

// Nombre de personnes statique (aléatoire entre 1000 et 300 000)
const cartPeopleCount = Math.floor(Math.random() * 299000 + 1000).toLocaleString('fr-FR')
</script>

<template>
  <div class="bg-gray-100 min-h-screen">

    <!-- ── Fil d'Ariane ──────────────────────────────────────────────────── -->
    <div class="max-w-[1400px] mx-auto px-4 md:px-6 pt-4">
      <div class="flex items-center gap-1.5 text-sm text-gray-500 flex-wrap">
        <template v-for="(item, index) in breadcrumb" :key="index">
          <Link v-if="item.url" :href="item.url" class="hover:text-[#f27a1a] transition-colors">
            {{ item.label }}
          </Link>
          <span v-else class="text-gray-800 font-medium line-clamp-1">{{ item.label }}</span>
          <i v-if="index < breadcrumb.length - 1" class="fas fa-chevron-right text-[10px] text-gray-400"></i>
        </template>
      </div>
    </div>

    <!-- ── Fiche produit principale ──────────────────────────────────────── -->
    <div class="max-w-[1400px] mx-auto px-4 md:px-6 py-4">
      <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-0">

          <!-- ══ Colonne gauche : Galerie ══════════════════════════════════ -->
          <div class="relative bg-white p-4 md:p-6 border-r border-gray-100">

            <!-- Badge EN ÇOK SATAN -->
            <div class="absolute top-6 left-6 z-20">
              <div class="bg-[#f27a1a] text-white rounded-xl px-3 py-2 text-center leading-tight shadow-lg">
                <div class="text-[10px] font-semibold tracking-wider">EN ÇOK</div>
                <div class="text-sm font-black tracking-wider">SATAN</div>
              </div>
            </div>

            <!-- Image principale avec flèches -->
            <div class="relative aspect-[3/4] bg-gray-50 rounded-xl overflow-hidden group">
              <img :src="currentImage" :alt="product.name"
                class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" />

              <!-- Flèche gauche -->
              <button
                v-if="product.images.length > 1"
                @click="prevImage"
                class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 bg-white/90 rounded-full flex items-center justify-center shadow hover:bg-white transition-all z-10"
              >
                <i class="fas fa-chevron-left text-gray-700 text-sm"></i>
              </button>

              <!-- Flèche droite -->
              <button
                v-if="product.images.length > 1"
                @click="nextImage"
                class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 bg-white/90 rounded-full flex items-center justify-center shadow hover:bg-white transition-all z-10"
              >
                <i class="fas fa-chevron-right text-gray-700 text-sm"></i>
              </button>

              <!-- Indicateur de position -->
              <div v-if="product.images.length > 1"
                class="absolute bottom-3 left-1/2 -translate-x-1/2 flex gap-1.5 z-10">
                <span
                  v-for="(_, i) in product.images" :key="i"
                  :class="['w-1.5 h-1.5 rounded-full transition-all', selectedImageIndex === i ? 'bg-[#f27a1a] w-3' : 'bg-white/70']"
                ></span>
              </div>
            </div>

            <!-- Vignettes -->
            <div v-if="product.images.length > 1" class="flex gap-2 mt-3 overflow-x-auto scrollbar-hide pb-1">
              <button
                v-for="(image, index) in product.images"
                :key="image.id"
                @click="selectImage(index)"
                :class="[
                  'flex-shrink-0 w-16 h-16 rounded-lg overflow-hidden border-2 transition-all',
                  selectedImageIndex === index
                    ? 'border-[#f27a1a] shadow-sm'
                    : 'border-gray-200 hover:border-gray-400'
                ]"
              >
                <img :src="image.path" :alt="`${product.name} ${index + 1}`" class="w-full h-full object-cover" />
              </button>
            </div>
          </div>

          <!-- ══ Colonne droite : Informations ═════════════════════════════ -->
          <div class="p-4 md:p-8 flex flex-col gap-4">

            <!-- Badge catégorie + N°1 des ventes -->
            <div class="flex items-center gap-2 flex-wrap">
              <div class="flex items-center gap-1.5 text-sm text-gray-500">
                <i class="fas fa-star text-yellow-400 text-xs"></i>
                <Link
                  :href="route('shop', { category: product.category.slug })"
                  class="hover:text-[#f27a1a] transition-colors"
                >
                  {{ product.category.name }}
                </Link>
              </div>
              <span v-if="product.is_featured"
                class="inline-flex items-center gap-1 bg-orange-50 border border-orange-200 text-[#f27a1a] text-xs font-semibold px-2.5 py-1 rounded-full">
                <i class="fas fa-trophy text-[10px]"></i>
                N° 1 des ventes
                <i class="fas fa-chevron-right text-[10px]"></i>
              </span>
            </div>

            <!-- Titre -->
            <h1 class="text-xl md:text-2xl font-bold text-gray-900 leading-snug">
              {{ product.name }}
              <span class="text-gray-400 font-normal text-base ml-1">— Réf. {{ product.sku }}</span>
            </h1>

            <!-- Étoiles + avis + questions -->
            <div class="flex items-center gap-3 flex-wrap text-sm">
              <span class="font-bold text-gray-900">{{ product.rating }}</span>
              <div class="inline-flex gap-0.5">
                <template v-for="(star, i) in getStars(product.rating)" :key="i">
                  <i v-if="star === 'full'"      class="fas fa-star text-sm"          style="color:#ffa500;"></i>
                  <i v-else-if="star === 'half'" class="fas fa-star-half-alt text-sm" style="color:#ffa500;"></i>
                  <i v-else                      class="far fa-star text-sm text-gray-300"></i>
                </template>
              </div>
              <span class="text-gray-500">{{ product.reviews_count }} avis</span>
              <span class="text-gray-300">•</span>
              <!-- Statique -->
              <span class="text-gray-500">{{ Math.floor(Math.random() * 5000 + 100) }} questions et réponses</span>
            </div>

            <!-- Personnes dans le panier (statique) -->
            <div class="flex items-center gap-2 bg-orange-50 rounded-lg px-3 py-2.5 text-sm">
              <i class="fas fa-shopping-cart text-[#f27a1a]"></i>
              <span>
                <strong class="text-[#f27a1a]">{{ cartPeopleCount }} personnes</strong>
                <span class="text-gray-600"> l'ont dans leur panier, dépêchez-vous avant qu'il…</span>
              </span>
            </div>

            <!-- Prix -->
            <div class="flex items-baseline gap-3">
              <p class="text-3xl font-black" style="color:#f27a1a;">{{ formatPrice(product.price) }}</p>
              <span :class="['text-sm font-semibold', stockStatus.class]">
                <i class="fas fa-circle text-[8px] mr-1"></i>{{ stockStatus.text }}
              </span>
            </div>

            <!-- ── Tailles ────────────────────────────────────────────────── -->
            <div>
              <div class="flex items-center justify-between mb-3">
                <p class="text-sm font-semibold text-gray-900">
                  Taille :
                  <span v-if="selectedSize" class="font-bold text-gray-900 ml-0.5">{{ selectedSize }}</span>
                </p>
                <button class="flex items-center gap-1 text-xs text-gray-500 hover:text-[#f27a1a] transition-colors border border-gray-300 rounded-md px-2 py-1">
                  <i class="fas fa-ruler-horizontal text-[10px]"></i>
                  Guide des tailles
                </button>
              </div>

              <!-- ── CAS 1 : Produit avec tailles en base (dynamique + fonctionnel) -->
              <template v-if="product.has_sizes && product.sizes.length > 0">
                <div class="flex flex-wrap gap-2">
                  <button
                    v-for="sizeOption in product.sizes"
                    :key="sizeOption.size"
                    @click="selectSize(sizeOption)"
                    :disabled="!sizeOption.in_stock"
                    :class="[
                      'relative min-w-[52px] h-12 px-4 border-2 rounded-xl text-sm font-semibold transition-all',
                      !sizeOption.in_stock
                        ? 'border-gray-200 text-gray-300 cursor-not-allowed bg-gray-50'
                        : selectedSize === sizeOption.size
                          ? 'border-[#f27a1a] text-[#f27a1a] bg-orange-50 shadow-sm'
                          : 'border-gray-300 text-gray-700 bg-white hover:border-[#f27a1a] hover:text-[#f27a1a] hover:bg-orange-50'
                    ]"
                  >
                    {{ sizeOption.size }}
                    <span v-if="!sizeOption.in_stock"
                      class="absolute inset-0 pointer-events-none rounded-xl overflow-hidden" aria-hidden="true">
                      <svg class="absolute inset-0 w-full h-full text-gray-200" viewBox="0 0 52 48" preserveAspectRatio="none">
                        <line x1="0" y1="48" x2="52" y2="0" stroke="currentColor" stroke-width="1.5"/>
                      </svg>
                    </span>
                  </button>
                </div>

                <!-- Erreur taille non sélectionnée -->
                <div v-if="sizeError" class="mt-3 flex items-center gap-2 bg-red-50 border border-red-200 rounded-lg px-3 py-2">
                  <i class="fas fa-exclamation-circle text-red-500 text-sm flex-shrink-0"></i>
                  <p class="text-red-600 text-xs font-medium">Veuillez sélectionner une taille avant d'ajouter au panier.</p>
                </div>

                <!-- Alerte stock faible -->
                <p v-if="selectedSize && displayedStock > 0 && displayedStock <= 10"
                  class="mt-2 text-xs font-semibold text-orange-600 flex items-center gap-1">
                  <i class="fas fa-fire text-[10px]"></i>
                  Plus que {{ displayedStock }} en stock pour cette taille !
                </p>
              </template>

              <!-- ── CAS 2 : Produit SANS tailles en base → affichage visuel statique (non fonctionnel) -->
              <template v-else>
                <div class="flex flex-wrap gap-2">
                  <button
                    v-for="size in ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', '34', '36', '38', '40', '42', '44', '46']"
                    :key="size"
                    @click="selectedSize = (selectedSize === size ? null : size)"
                    :class="[
                      'min-w-[52px] h-12 px-4 border-2 rounded-xl text-sm font-semibold transition-all',
                      selectedSize === size
                        ? 'border-[#f27a1a] text-[#f27a1a] bg-orange-50 shadow-sm'
                        : 'border-gray-300 text-gray-700 bg-white hover:border-[#f27a1a] hover:text-[#f27a1a] hover:bg-orange-50'
                    ]"
                  >
                    {{ size }}
                  </button>
                </div>
                <!-- Note informative -->
                <p class="mt-2 text-xs text-gray-400 flex items-center gap-1">
                  <i class="fas fa-info-circle text-[10px]"></i>
                  Sélectionnez votre taille habituelle. Taille unique disponible.
                </p>
              </template>
            </div>

            <!-- ── Quantité ───────────────────────────────────────────────── -->
            <div class="flex items-center gap-4">
              <div class="flex items-center border border-gray-300 rounded-lg overflow-hidden">
                <button @click="decrementQuantity" :disabled="quantity <= 1"
                  class="w-10 h-10 flex items-center justify-center hover:bg-gray-100 transition-colors disabled:opacity-40">
                  <i class="fas fa-minus text-sm text-gray-600"></i>
                </button>
                <input v-model.number="quantity" type="number" min="1" :max="maxQuantity"
                  class="w-12 h-10 text-center border-x border-gray-300 focus:outline-none text-sm font-semibold" />
                <button @click="incrementQuantity" :disabled="quantity >= maxQuantity"
                  class="w-10 h-10 flex items-center justify-center hover:bg-gray-100 transition-colors disabled:opacity-40">
                  <i class="fas fa-plus text-sm text-gray-600"></i>
                </button>
              </div>
              <span class="text-sm text-gray-500">{{ displayedStock }} disponible(s)</span>
            </div>

            <!-- ── Boutons d'action ───────────────────────────────────────── -->
            <div class="flex gap-3">
              <!-- Acheter maintenant -->
              <button
                @click="buyNow"
                :disabled="addingToCart || displayedStock === 0"
                :class="[
                  'flex-1 py-3.5 rounded-xl font-bold text-base transition-all border-2',
                  displayedStock > 0 && !addingToCart
                    ? 'border-[#f27a1a] text-[#f27a1a] hover:bg-[#f27a1a] hover:text-white'
                    : 'border-gray-300 text-gray-400 cursor-not-allowed'
                ]"
              >
                Achetez maintenant
              </button>

              <!-- Ajouter au panier -->
              <button
                @click="addToCart"
                :disabled="addingToCart || displayedStock === 0"
                :class="[
                  'flex-1 py-3.5 rounded-xl font-bold text-base transition-all flex items-center justify-center gap-2',
                  displayedStock > 0 && !addingToCart
                    ? 'bg-[#f27a1a] text-white hover:bg-[#e06910] shadow-md'
                    : 'bg-gray-300 text-gray-500 cursor-not-allowed'
                ]"
              >
                <i v-if="addingToCart" class="fas fa-spinner fa-spin"></i>
                <i v-else class="fas fa-shopping-cart"></i>
                {{ addingToCart ? 'Ajout…' : displayedStock > 0 ? 'Ajouter au panier' : 'Rupture de stock' }}
              </button>

              <!-- Favori -->
              <button
                @click="toggleFavorite"
                :class="[
                  'w-14 h-14 rounded-xl border-2 flex items-center justify-center transition-all flex-shrink-0',
                  isFavorite ? 'border-red-400 bg-red-50' : 'border-gray-300 hover:border-[#f27a1a]'
                ]"
              >
                <i :class="isFavorite ? 'fas fa-heart text-red-500 text-lg' : 'far fa-heart text-gray-500 text-lg'"></i>
              </button>
            </div>

            <!-- ── Infos livraison (statiques) ────────────────────────────── -->
            <div class="border border-gray-200 rounded-xl overflow-hidden divide-y divide-gray-100">
              <div class="flex items-center gap-3 px-4 py-3 text-sm text-gray-700">
                <i class="fas fa-truck text-[#f27a1a] w-4 text-center"></i>
                <div>
                  <span class="font-semibold">Livraison estimée :</span>
                  <span class="text-gray-500 ml-1">Expédié sous 3 jours.</span>
                </div>
              </div>
              <div class="flex items-center gap-3 px-4 py-3 text-sm text-gray-700">
                <i class="fas fa-map-marker-alt text-[#f27a1a] w-4 text-center"></i>
                <div class="flex-1">
                  <span class="font-semibold">Livraison estimée :</span>
                  <span class="text-gray-500 ml-1">Choisissez votre adresse…</span>
                </div>
                <span class="text-[#f27a1a] font-semibold text-xs cursor-pointer hover:underline">
                  Sélectionner l'emplacement <i class="fas fa-chevron-right text-[10px]"></i>
                </span>
              </div>
            </div>

            <!-- ── Avantages ──────────────────────────────────────────────── -->
            <div class="flex flex-wrap gap-4 text-sm text-gray-600">
              <div class="flex items-center gap-2">
                <i class="fas fa-undo text-[#f27a1a]"></i>
                <span>Retour sous 30 jours</span>
              </div>
              <div class="flex items-center gap-2">
                <i class="fas fa-shield-alt text-[#f27a1a]"></i>
                <span>Paiement sécurisé</span>
              </div>
              <div class="flex items-center gap-2">
                <i class="fas fa-gift text-[#f27a1a]"></i>
                <span>Achetez-en 3, payez-en 2</span>
              </div>
            </div>

          </div>
        </div>

        <!-- ── Description ────────────────────────────────────────────────── -->
        <div class="border-t border-gray-100 px-4 md:px-8 py-8">
          <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
            <i class="fas fa-info-circle text-[#f27a1a]"></i>
            Description du produit
          </h2>
          <p class="text-gray-600 leading-relaxed whitespace-pre-line text-sm">{{ product.description }}</p>
        </div>
      </div>

      <!-- ══ Produits similaires ══════════════════════════════════════════ -->
      <div v-if="similarProducts.length > 0" class="mt-8 mb-8">

        <!-- Onglets style Trendyol (statiques) -->
        <div class="flex items-center gap-0 overflow-x-auto scrollbar-hide border-b border-gray-300 mb-6 bg-white rounded-t-xl px-4">
          <button class="px-4 py-3 text-sm font-semibold text-[#f27a1a] border-b-2 border-[#f27a1a] whitespace-nowrap">
            PRODUITS SIMILAIRES
          </button>
          <button class="px-4 py-3 text-sm text-gray-500 hover:text-gray-700 whitespace-nowrap">
            CE PRODUIT ET CES ACHATS
          </button>
          <button class="px-4 py-3 text-sm text-gray-500 hover:text-gray-700 whitespace-nowrap">
            ÉVALUATIONS
          </button>
          <button class="px-4 py-3 text-sm text-gray-500 hover:text-gray-700 whitespace-nowrap">
            INFORMATIONS SUR LE PRODUIT
          </button>
        </div>

        <h2 class="text-xl font-bold text-gray-900 mb-4">Produits similaires</h2>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3 md:gap-4">
          <Link
            v-for="(similarProduct, index) in similarProducts"
            :key="similarProduct.id"
            :href="route('product.show', similarProduct.slug)"
            class="bg-white rounded-xl overflow-hidden transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5 group relative"
          >
            <!-- Zone image -->
            <div class="relative aspect-[3/4] bg-gray-50 overflow-hidden">
              <img
                :src="getProductImage(similarProduct)"
                :alt="similarProduct.name"
                class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
              />

              <!-- Badge "EN ÇOK SATAN" haut gauche -->
              <div class="absolute top-2 left-2 z-10">
                <div class="bg-[#f27a1a] text-white rounded-lg px-1.5 py-1 text-center leading-tight shadow">
                  <div class="text-[8px] font-semibold">EN ÇOK</div>
                  <div class="text-[9px] font-black">SATAN</div>
                </div>
              </div>

              <!-- Bouton favori -->
              <button
                @click.prevent.stop
                class="favorite-btn absolute top-2 right-2 w-7 h-7 bg-white rounded-full flex items-center justify-center shadow-md opacity-0 group-hover:opacity-100 transition-opacity z-10"
              >
                <i class="far fa-heart text-gray-500 text-xs"></i>
              </button>

              <!-- Barre label en bas de l'image -->
              <div class="absolute bottom-0 left-0 right-0 bg-[#f27a1a] text-white text-[9px] font-semibold py-1 px-2 flex items-center gap-1 z-10">
                <i class="fas fa-circle-check text-[8px]"></i>
                {{ similarLabels[index % similarLabels.length] }}
              </div>
            </div>

            <!-- Infos -->
            <div class="p-2.5">
              <h3 class="text-xs font-medium text-gray-900 line-clamp-2 mb-1.5 leading-snug">{{ similarProduct.name }}</h3>

              <!-- Étoiles -->
              <div class="flex items-center gap-1 mb-1">
                <span class="text-[11px] font-semibold text-gray-800">{{ similarProduct.rating }}</span>
                <div class="inline-flex gap-0.5">
                  <template v-for="(star, i) in getStars(similarProduct.rating)" :key="i">
                    <i v-if="star === 'full'"      class="fas fa-star text-[10px]"          style="color:#ffa500;"></i>
                    <i v-else-if="star === 'half'" class="fas fa-star-half-alt text-[10px]" style="color:#ffa500;"></i>
                    <i v-else                      class="far fa-star text-[10px] text-gray-300"></i>
                  </template>
                </div>
                <span class="text-[10px] text-gray-500">({{ similarProduct.reviews_count }})</span>
              </div>

              <!-- Prix -->
              <p class="text-base font-bold" style="color:#f27a1a;">{{ formatPrice(similarProduct.price) }}</p>
            </div>
          </Link>
        </div>
      </div>

    </div>
  </div>
</template>

<style scoped>
.scrollbar-hide::-webkit-scrollbar { display: none; }
.scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
.line-clamp-1 {
  display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden;
}
.line-clamp-2 {
  display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
}
.favorite-btn { transition: opacity 0.2s; }
input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
input[type="number"] { -moz-appearance: textfield; }
</style>