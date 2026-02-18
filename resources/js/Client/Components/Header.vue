<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'

const props = defineProps({
  categories: {
    type: Array,
    default: () => []
  },
  cartItemsCount: {
    type: Number,
    default: 0
  },
  favoritesCount: {
    type: Number,
    default: 0
  },
  user: {
    type: Object,
    default: null
  }
})

const mobileMenuOpen = ref(false)
const showCategoriesDropdown = ref(false)
const searchQuery = ref('')

const toggleMobileMenu = () => {
  mobileMenuOpen.value = !mobileMenuOpen.value
}

const handleSearch = () => {
  if (searchQuery.value.trim()) {
    router.visit(route('shop', { search: searchQuery.value }))
  }
}

const navLinks = [
  { label: 'À propos', route: 'about' },
]

const rootCategories = computed(() => {
  return props.categories || []
})

const hasChildren = (category) => {
  return category.children && category.children.length > 0
}

// ─── Code promo ────────────────────────────────────────────────────────────────

const page = usePage()
const activePromoCode = computed(() => page.props.activePromoCode)

const bannerMessages = computed(() => {
  const base = [
    "🎉 Soldes du Nouvel An — Jusqu'à -70%",
    '🚚 Livraison offerte dès 50€ d\'achat',
    '↩️ Retours & remboursements faciles',
  ]
  if (activePromoCode.value) {
    const p = activePromoCode.value
    const discount = p.type === 'percentage'
      ? `${p.value}%`
      : new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(p.value)
    const minMsg = p.min_purchase
      ? ` dès ${new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(p.min_purchase)}`
      : ''
    base.unshift(`🏷️ Code promo : utilisez ${p.code} pour -${discount}${minMsg} !`)
  }
  return base
})

const currentBannerIndex = ref(0)
const codeCopied = ref(false)
let bannerTimer = null

const startBannerRotation = () => {
  bannerTimer = setInterval(() => {
    currentBannerIndex.value = (currentBannerIndex.value + 1) % bannerMessages.value.length
  }, 4000)
}

const copyPromoCode = async () => {
  if (!activePromoCode.value) return
  try {
    await navigator.clipboard.writeText(activePromoCode.value.code)
  } catch {
    const el = document.createElement('textarea')
    el.value = activePromoCode.value.code
    document.body.appendChild(el)
    el.select()
    document.execCommand('copy')
    document.body.removeChild(el)
  }
  codeCopied.value = true
  setTimeout(() => { codeCopied.value = false }, 2000)
}

onMounted(() => startBannerRotation())
onUnmounted(() => clearInterval(bannerTimer))
</script>

<template>
  <!-- Bandeau supérieur -->
  <div class="text-white text-sm py-2 relative overflow-hidden"
       style="background: linear-gradient(to right, #f27a1a, #ff6b35);">
    <div class="container mx-auto px-4">
      <div class="flex items-center justify-between">

        <!-- Message rotatif -->
        <div class="flex-1 overflow-hidden">
          <Transition name="banner-slide" mode="out-in">
            <span
              :key="currentBannerIndex"
              class="whitespace-nowrap font-medium inline-flex items-center gap-2"
            >
              {{ bannerMessages[currentBannerIndex] }}

              <button
                v-if="activePromoCode && currentBannerIndex === 0"
                @click="copyPromoCode"
                class="inline-flex items-center gap-1 bg-white/20 hover:bg-white/35
                       text-white text-xs px-2.5 py-0.5 rounded-full transition-colors
                       border border-white/40 font-semibold"
              >
                <i :class="codeCopied ? 'fas fa-check' : 'fas fa-copy'" class="text-[10px]"></i>
                {{ codeCopied ? 'Copié !' : 'Copier' }}
              </button>
            </span>
          </Transition>
        </div>

        <!-- Liens droite -->
        <div class="hidden md:flex items-center gap-4 text-xs flex-shrink-0 ml-6">
          <a href="#" class="hover:underline whitespace-nowrap">Vendre sur Trendyol</a>
          <Link :href="route('contact')" class="hover:underline whitespace-nowrap">Centre d'aide</Link>
        </div>
      </div>
    </div>

    <!-- Points de navigation du bandeau -->
    <div v-if="bannerMessages.length > 1"
         class="absolute bottom-0.5 left-1/2 -translate-x-1/2 flex gap-1">
      <button
        v-for="(_, i) in bannerMessages"
        :key="i"
        @click="currentBannerIndex = i"
        class="w-1 h-1 rounded-full transition-all"
        :class="i === currentBannerIndex ? 'bg-white' : 'bg-white/40'"
      />
    </div>
  </div>

  <!-- En-tête Desktop -->
  <header class="hidden md:block bg-white sticky top-0 z-50 shadow-sm">
    <div class="max-w-[1400px] mx-auto">

      <!-- Barre principale -->
      <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">

        <!-- Logo -->
        <Link :href="route('home')" class="text-3xl font-bold text-gray-900" style="letter-spacing: -1px;">
          trendyol
        </Link>

        <!-- Barre de recherche -->
        <div class="flex-1 max-w-2xl mx-12">
          <form @submit.prevent="handleSearch" class="relative">
            <input
              type="text"
              v-model="searchQuery"
              placeholder="Rechercher un produit, une catégorie ou une marque"
              class="w-full bg-gray-50 border border-gray-200 rounded-lg px-4 py-2.5 pr-12 text-sm focus:outline-none focus:border-gray-300"
            />
            <button
              type="submit"
              class="absolute right-1 top-1/2 -translate-y-1/2 text-[#f27a1a] hover:bg-gray-100 p-2 rounded-lg transition-colors"
            >
              <i class="fas fa-search text-lg"></i>
            </button>
          </form>
        </div>

        <!-- Icônes à droite -->
        <div class="flex items-center gap-8">

          <!-- Connexion / Mon compte -->
          <Link
            v-if="!user"
            :href="route('login')"
            class="flex items-center gap-2 text-gray-700 hover:text-[#f27a1a] transition-colors text-sm"
          >
            <i class="far fa-user text-xl"></i>
            <span class="font-medium">Connexion</span>
          </Link>
          <Link
            v-else
            :href="route('account')"
            class="flex items-center gap-2 text-gray-700 hover:text-[#f27a1a] transition-colors text-sm"
          >
            <i class="far fa-user text-xl"></i>
            <span class="font-medium">{{ user.name }}</span>
          </Link>

          <!-- Favoris -->
          <a href="#" class="flex items-center gap-2 text-gray-700 hover:text-[#f27a1a] transition-colors text-sm">
            <span class="relative inline-flex">
              <i class="far fa-heart text-xl"></i>
              <span
                v-if="favoritesCount > 0"
                class="absolute -top-2 -right-2 bg-red-500 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center px-1 leading-none shadow-sm"
              >
                {{ favoritesCount }}
              </span>
            </span>
            <span class="font-medium">Favoris</span>
          </a>

          <!-- Panier -->
          <Link
            :href="route('cart')"
            class="flex items-center gap-2 text-gray-700 hover:text-[#f27a1a] transition-colors text-sm"
          >
            <span class="relative inline-flex">
              <i class="fas fa-shopping-cart text-xl"></i>
              <span
                v-if="cartItemsCount > 0"
                class="absolute -top-2 -right-2 bg-[#f27a1a] text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center px-1 leading-none shadow-sm"
              >
                {{ cartItemsCount }}
              </span>
            </span>
            <span class="font-medium">Panier</span>
          </Link>
        </div>
      </div>

      <!-- Barre de navigation -->
      <div class="flex items-center gap-8 px-6">

        <!-- Bouton Catégories avec Mega Menu -->
        <div class="relative">
          <button
            @mouseenter="showCategoriesDropdown = true"
            @mouseleave="showCategoriesDropdown = false"
            class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-200 rounded-md cursor-pointer transition-all hover:bg-gray-50"
          >
            <i class="fas fa-bars text-gray-700"></i>
            <span class="font-medium text-gray-900">Catégories</span>
            <span class="bg-red-500 text-white text-[10px] px-1.5 py-0.5 rounded font-semibold">Nouveau</span>
          </button>

          <!-- Mega Menu Dropdown -->
          <Transition name="fade-slide">
            <div
              v-if="showCategoriesDropdown && rootCategories.length > 0"
              @mouseenter="showCategoriesDropdown = true"
              @mouseleave="showCategoriesDropdown = false"
              class="absolute top-full left-0 mt-2 bg-white rounded-lg shadow-xl border border-gray-200 z-50"
              style="min-width: 800px;"
            >
              <div class="grid grid-cols-12 gap-0">
                <!-- Niveau 0 : Catégories racines -->
                <div class="col-span-3 border-r border-gray-200 py-2">
                  <Link
                    v-for="rootCategory in rootCategories"
                    :key="rootCategory.id"
                    :href="route('shop', { category: rootCategory.slug })"
                    class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 transition-colors group"
                  >
                    <img
                      v-if="rootCategory.image"
                      :src="rootCategory.image"
                      :alt="rootCategory.name"
                      class="w-10 h-10 rounded-lg object-cover"
                    />
                    <div
                      v-else
                      class="w-10 h-10 rounded-lg bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center"
                    >
                      <i class="fas fa-folder text-gray-400"></i>
                    </div>
                    <div class="flex-1">
                      <span class="font-semibold text-gray-900 group-hover:text-[#f27a1a] block">
                        {{ rootCategory.name }}
                      </span>
                      <span v-if="hasChildren(rootCategory)" class="text-xs text-gray-500">
                        {{ rootCategory.children.length }}
                        {{ rootCategory.children.length > 1 ? 'catégories' : 'catégorie' }}
                      </span>
                    </div>
                    <i v-if="hasChildren(rootCategory)" class="fas fa-chevron-right text-gray-400 text-sm"></i>
                  </Link>
                </div>

                <!-- Niveau 1 & 2 -->
                <div class="col-span-9 py-4 px-6">
                  <div class="grid grid-cols-3 gap-6">
                    <template v-for="rootCategory in rootCategories" :key="`children-${rootCategory.id}`">
                      <div
                        v-for="childCategory in rootCategory.children"
                        :key="childCategory.id"
                        class="space-y-2"
                      >
                        <Link
                          :href="route('shop', { category: childCategory.slug })"
                          class="font-bold text-sm text-gray-900 hover:text-[#f27a1a] transition-colors block"
                        >
                          {{ childCategory.name }}
                        </Link>
                        <ul v-if="hasChildren(childCategory)" class="space-y-1.5">
                          <li v-for="grandChild in childCategory.children" :key="grandChild.id">
                            <Link
                              :href="route('shop', { category: grandChild.slug })"
                              class="text-sm text-gray-600 hover:text-[#f27a1a] transition-colors block"
                            >
                              {{ grandChild.name }}
                            </Link>
                          </li>
                        </ul>
                      </div>
                    </template>
                  </div>
                </div>
              </div>
            </div>
          </Transition>
        </div>

        <!-- Onglets de navigation -->
        <nav class="flex gap-8 flex-1">
          <Link
            v-for="rootCategory in rootCategories.slice(0, 2)"
            :key="rootCategory.id"
            :href="route('shop', { category: rootCategory.slug })"
            :class="[
              'relative py-3 font-medium cursor-pointer border-b-2 transition-all',
              $page.url.includes(rootCategory.slug)
                ? 'text-[#f27a1a] border-[#f27a1a]'
                : 'text-gray-600 border-transparent hover:text-[#f27a1a]'
            ]"
          >
            {{ rootCategory.name }}
          </Link>
        </nav>

        <!-- Liens secondaires -->
        <div class="flex items-center gap-6 text-sm text-gray-600">
          <template v-for="link in navLinks" :key="link.label">
            <!-- Lien interne via route Inertia -->
            <Link
              v-if="link.route"
              :href="route(link.route)"
              class="hover:text-[#f27a1a] transition-colors whitespace-nowrap"
              :class="$page.url.startsWith('/' + link.route) ? 'text-[#f27a1a] font-semibold' : ''"
            >
              {{ link.label }}
            </Link>
            <!-- Lien externe ou ancre -->
            <a
              v-else
              :href="link.href"
              class="hover:text-[#f27a1a] transition-colors whitespace-nowrap"
            >
              {{ link.label }}
            </a>
          </template>

          <Link
            :href="route('contact')"
            class="hover:text-[#f27a1a] transition-colors flex items-center gap-1"
            :class="$page.url.startsWith('/contact') ? 'text-[#f27a1a] font-semibold' : ''"
          >
            <i class="far fa-question-circle"></i>
            Aide &amp; Support
          </Link>

          <a href="#" class="hover:text-[#f27a1a] transition-colors flex items-center gap-1">
            <span>FR</span>
            <img
              src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 3 2'%3E%3Crect width='1' height='2' fill='%230055A4'/%3E%3Crect x='1' width='1' height='2' fill='white'/%3E%3Crect x='2' width='1' height='2' fill='%23EF4135'/%3E%3C/svg%3E"
              alt="FR"
              class="w-5 h-3 rounded"
            />
          </a>
        </div>
      </div>
    </div>
  </header>

  <!-- En-tête Mobile -->
  <header class="md:hidden bg-white sticky top-0 z-50 shadow-sm">
    <div class="px-4 py-3">

      <!-- Ligne du haut -->
      <div class="flex items-center justify-between mb-3">
        <button @click="toggleMobileMenu" class="text-gray-700 text-xl">
          <i class="fas fa-bars"></i>
        </button>

        <Link :href="route('home')" class="text-xl font-bold text-gray-900">
          trendyol
        </Link>

        <div class="flex items-center gap-4">
          <Link v-if="!user" :href="route('login')" class="text-gray-700">
            <i class="far fa-user text-lg"></i>
          </Link>
          <Link v-else :href="route('account')" class="text-gray-700">
            <i class="fas fa-user text-lg"></i>
          </Link>

          <a href="#" class="text-gray-700">
            <span class="relative inline-flex">
              <i class="far fa-heart text-lg"></i>
              <span
                v-if="favoritesCount > 0"
                class="absolute -top-2 -right-2 bg-red-500 text-white text-[9px] font-bold rounded-full min-w-[16px] h-4 flex items-center justify-center px-1 leading-none"
              >
                {{ favoritesCount }}
              </span>
            </span>
          </a>

          <Link :href="route('cart')" class="text-gray-700">
            <span class="relative inline-flex">
              <i class="fas fa-shopping-cart text-lg"></i>
              <span
                v-if="cartItemsCount > 0"
                class="absolute -top-2 -right-2 bg-[#f27a1a] text-white text-[9px] font-bold rounded-full min-w-[16px] h-4 flex items-center justify-center px-1 leading-none"
              >
                {{ cartItemsCount }}
              </span>
            </span>
          </Link>
        </div>
      </div>

      <!-- Barre de recherche mobile -->
      <form @submit.prevent="handleSearch" class="relative mb-3">
        <input
          type="text"
          v-model="searchQuery"
          placeholder="Rechercher un produit, une catégorie ou une marque"
          class="w-full bg-gray-50 border border-gray-200 rounded-lg px-4 py-2 pr-10 text-sm focus:outline-none"
        />
        <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#f27a1a]">
          <i class="fas fa-search"></i>
        </button>
      </form>

      <!-- Onglets catégories principales -->
      <div class="flex border-b border-gray-200">
        <Link
          v-for="rootCategory in rootCategories.slice(0, 2)"
          :key="rootCategory.id"
          :href="route('shop', { category: rootCategory.slug })"
          :class="[
            'flex-1 text-center text-sm py-3 font-medium border-b-2',
            $page.url.includes(rootCategory.slug)
              ? 'text-[#f27a1a] border-[#f27a1a]'
              : 'text-gray-600 border-transparent hover:text-[#f27a1a]'
          ]"
        >
          {{ rootCategory.name }}
        </Link>
      </div>
    </div>
  </header>

  <!-- Menu mobile (overlay hiérarchique) -->
  <Transition name="fade">
    <div
      v-if="mobileMenuOpen"
      class="fixed inset-0 bg-black/50 z-50 md:hidden"
      @click="toggleMobileMenu"
    >
      <div class="bg-white w-80 h-full overflow-y-auto" @click.stop>
        <div class="p-4 text-white flex justify-between items-center" style="background-color: #f27a1a;">
          <span class="font-bold text-lg">Menu</span>
          <button @click="toggleMobileMenu">
            <i class="fas fa-times text-xl"></i>
          </button>
        </div>

        <!-- Informations utilisateur -->
        <div v-if="user" class="p-4 bg-gray-50 border-b border-gray-200">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 bg-[#f27a1a] rounded-full flex items-center justify-center text-white font-bold">
              {{ user.name.charAt(0).toUpperCase() }}
            </div>
            <div>
              <div class="font-semibold text-gray-900">{{ user.name }}</div>
              <div class="text-sm text-gray-500">{{ user.email }}</div>
            </div>
          </div>
        </div>

        <!-- Bannière code promo dans le menu mobile -->
        <div
          v-if="activePromoCode"
          class="mx-4 mt-4 bg-orange-50 border border-orange-200 rounded-lg px-4 py-3 flex items-center gap-3"
        >
          <span class="text-xl">🏷️</span>
          <div class="flex-1 min-w-0">
            <p class="text-xs font-bold text-orange-800">
              Code promo :
              <span class="tracking-wide">{{ activePromoCode.code }}</span>
            </p>
            <p class="text-[11px] text-orange-600">
              <template v-if="activePromoCode.type === 'percentage'">
                -{{ activePromoCode.value }}% de remise
              </template>
              <template v-else>
                -{{ new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(activePromoCode.value) }}
              </template>
            </p>
          </div>
          <button
            @click="copyPromoCode"
            class="flex-shrink-0 text-xs font-semibold text-white bg-[#f27a1a] px-2.5 py-1.5 rounded-lg"
          >
            {{ codeCopied ? '✓' : 'Copier' }}
          </button>
        </div>

        <!-- Catégories hiérarchiques -->
        <div class="p-4 space-y-2">
          <div class="text-xs font-bold text-gray-500 uppercase mb-3">Catégories</div>

          <div v-for="rootCategory in rootCategories" :key="rootCategory.id" class="space-y-2">
            <Link
              :href="route('shop', { category: rootCategory.slug })"
              class="flex items-center gap-3 py-3 px-4 hover:bg-gray-50 rounded font-bold text-gray-900"
              @click="toggleMobileMenu"
            >
              <img
                v-if="rootCategory.image"
                :src="rootCategory.image"
                :alt="rootCategory.name"
                class="w-8 h-8 rounded object-cover"
              />
              <div v-else class="w-8 h-8 rounded bg-gray-100 flex items-center justify-center">
                <i class="fas fa-folder text-gray-400 text-xs"></i>
              </div>
              {{ rootCategory.name }}
            </Link>

            <div v-if="hasChildren(rootCategory)" class="ml-6 space-y-1">
              <div
                v-for="childCategory in rootCategory.children"
                :key="childCategory.id"
                class="space-y-1"
              >
                <Link
                  :href="route('shop', { category: childCategory.slug })"
                  class="flex items-center gap-2 py-2 px-4 hover:bg-gray-50 rounded font-medium text-sm text-gray-800"
                  @click="toggleMobileMenu"
                >
                  {{ childCategory.name }}
                </Link>
                <div v-if="hasChildren(childCategory)" class="ml-4 space-y-0.5">
                  <Link
                    v-for="grandChild in childCategory.children"
                    :key="grandChild.id"
                    :href="route('shop', { category: grandChild.slug })"
                    class="flex items-center gap-2 py-1.5 px-4 hover:bg-gray-50 rounded text-xs text-gray-600"
                    @click="toggleMobileMenu"
                  >
                    {{ grandChild.name }}
                  </Link>
                </div>
              </div>
            </div>
          </div>

          <!-- Liens pages statiques dans le menu mobile -->
          <div class="pt-4 border-t border-gray-200 mt-4">
            <div class="text-xs font-bold text-gray-500 uppercase mb-3">Informations</div>
            <Link
              :href="route('about')"
              class="flex items-center gap-3 py-3 px-4 hover:bg-gray-50 rounded text-sm text-gray-700 font-medium"
              @click="toggleMobileMenu"
            >
              <i class="fas fa-info-circle text-gray-400 w-4"></i>
              À propos
            </Link>
            <Link
              :href="route('contact')"
              class="flex items-center gap-3 py-3 px-4 hover:bg-gray-50 rounded text-sm text-gray-700 font-medium"
              @click="toggleMobileMenu"
            >
              <i class="fas fa-envelope text-gray-400 w-4"></i>
              Contact & Aide
            </Link>
            <Link
              :href="route('conditions')"
              class="flex items-center gap-3 py-3 px-4 hover:bg-gray-50 rounded text-sm text-gray-700 font-medium"
              @click="toggleMobileMenu"
            >
              <i class="fas fa-file-contract text-gray-400 w-4"></i>
              Conditions générales
            </Link>
          </div>
        </div>
      </div>
    </div>
  </Transition>
</template>

<style scoped>
.scrollbar-hide::-webkit-scrollbar { display: none; }
.scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }

.banner-slide-enter-active,
.banner-slide-leave-active {
  transition: all 0.4s ease;
}
.banner-slide-enter-from {
  opacity: 0;
  transform: translateY(8px);
}
.banner-slide-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}

.fade-enter-active, .fade-leave-active {
  transition: opacity 0.2s ease;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
}

.fade-slide-enter-active, .fade-slide-leave-active {
  transition: all 0.2s ease;
}
.fade-slide-enter-from, .fade-slide-leave-to {
  opacity: 0;
  transform: translateY(-10px);
}
</style>