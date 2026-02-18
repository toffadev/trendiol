<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'


const mobileMenuOpen = ref(false)

const toggleMobileMenu = () => {
  mobileMenuOpen.value = !mobileMenuOpen.value
}

const navLinks = [
  { label: 'My coupons', href: '#' },
  { label: 'Join our Influencer Program', href: '#' },
  { label: 'About us', href: '#' },
]
</script>

<template>
  <!-- Top Banner -->
  <div class="text-white text-sm py-2" style="background: linear-gradient(to right, #f27a1a, #ff6b35);">
    <div class="container mx-auto px-4">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-6 overflow-x-auto scrollbar-hide">
          <span class="whitespace-nowrap font-medium">🎉 New Year Sale - Up to 70% OFF</span>
          <span class="whitespace-nowrap hidden md:inline">Free Shipping on Orders $50+</span>
          <span class="whitespace-nowrap hidden lg:inline">Easy Returns &amp; Refunds</span>
        </div>
        <div class="hidden md:flex items-center gap-4 text-xs">
          <a href="#" class="hover:underline whitespace-nowrap">Sell on Trendyol</a>
          <a href="#" class="hover:underline whitespace-nowrap">Help Center</a>
        </div>
      </div>
    </div>
  </div>

  <!-- Desktop Header -->
  <header class="hidden md:block bg-white sticky top-0 z-50 shadow-sm">
    <div class="max-w-[1400px] mx-auto">
      <!-- Top Bar -->
      <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
        <!-- Logo -->
        <Link :href="route('home')" class="text-3xl font-bold text-gray-900" style="letter-spacing: -1px;">
          trendyol
        </Link>

        <!-- Search Bar -->
        <div class="flex-1 max-w-2xl mx-12">
          <div class="relative">
            <input
              type="text"
              placeholder="Search for product, category, or brand"
              class="w-full bg-gray-50 border border-gray-200 rounded-lg px-4 py-2.5 pr-12 text-sm focus:outline-none focus:border-gray-300"
            />
            <button class="absolute right-1 top-1/2 -translate-y-1/2 text-[#f27a1a] hover:bg-gray-100 p-2 rounded-lg transition-colors">
              <i class="fas fa-search text-lg"></i>
            </button>
          </div>
        </div>

        <!-- Right Icons -->
        <div class="flex items-center gap-8">
          <Link :href="route('login')" class="flex items-center gap-2 text-gray-700 hover:text-[#f27a1a] transition-colors text-sm">
            <i class="far fa-user text-xl"></i>
            <span class="font-medium">Log in</span>
          </Link>
          <a href="#" class="flex items-center gap-2 text-gray-700 hover:text-[#f27a1a] transition-colors text-sm">
            <i class="far fa-heart text-xl"></i>
            <span class="font-medium">Favorites</span>
          </a>
          <a href="#" class="flex items-center gap-2 text-gray-700 hover:text-[#f27a1a] transition-colors text-sm">
            <i class="fas fa-shopping-cart text-xl"></i>
            <span class="font-medium">Cart</span>
          </a>
        </div>
      </div>

      <!-- Navigation -->
      <div class="flex items-center gap-8 px-6">
        <!-- Categories Button -->
        <button class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-200 rounded-md cursor-pointer transition-all hover:bg-gray-50">
          <i class="fas fa-bars text-gray-700"></i>
          <span class="font-medium text-gray-900">Categories</span>
          <span class="bg-red-500 text-white text-[10px] px-1.5 py-0.5 rounded font-semibold">New</span>
        </button>

        <!-- Nav Tabs -->
        <nav class="flex gap-8 flex-1">
          <a href="#" class="relative py-3 text-[#f27a1a] font-medium cursor-pointer border-b-2 border-[#f27a1a] transition-all">Women</a>
          <a href="#" class="relative py-3 text-gray-600 font-medium cursor-pointer border-b-2 border-transparent hover:text-[#f27a1a] transition-all">Men</a>
        </nav>

        <!-- Top Right Links -->
        <div class="flex items-center gap-6 text-sm text-gray-600">
          <a v-for="link in navLinks" :key="link.label" :href="link.href" class="hover:text-[#f27a1a] transition-colors whitespace-nowrap">
            {{ link.label }}
          </a>
          <a href="#" class="hover:text-[#f27a1a] transition-colors flex items-center gap-1">
            <i class="far fa-question-circle"></i>
            Help &amp; Support
          </a>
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

  <!-- Mobile Header -->
  <header class="md:hidden bg-white sticky top-0 z-50 shadow-sm">
    <div class="px-4 py-3">
      <!-- Top Row -->
      <div class="flex items-center justify-between mb-3">
        <button @click="toggleMobileMenu" class="text-gray-700 text-xl">
          <i class="fas fa-bars"></i>
        </button>

        <Link :href="route('home')" class="text-xl font-bold text-gray-900">
          trendyol
        </Link>

        <div class="flex items-center gap-4">
          <Link :href="route('login')" class="text-gray-700">
            <i class="far fa-user text-lg"></i>
          </Link>
          <a href="#" class="text-gray-700">
            <i class="far fa-heart text-lg"></i>
          </a>
          <a href="#" class="text-gray-700">
            <i class="fas fa-shopping-cart text-lg"></i>
          </a>
        </div>
      </div>

      <!-- Search Bar -->
      <div class="relative mb-3">
        <input
          type="text"
          placeholder="Search for product, category, or brand"
          class="w-full bg-gray-50 border border-gray-200 rounded-lg px-4 py-2 pr-10 text-sm focus:outline-none"
        />
        <button class="absolute right-3 top-1/2 -translate-y-1/2 text-[#f27a1a]">
          <i class="fas fa-search"></i>
        </button>
      </div>

      <!-- Tabs -->
      <div class="flex border-b border-gray-200">
        <button class="flex-1 text-center text-sm py-3 text-[#f27a1a] font-medium border-b-2 border-[#f27a1a]">Women</button>
        <button class="flex-1 text-center text-sm py-3 text-gray-600 font-medium border-b-2 border-transparent hover:text-[#f27a1a]">Men</button>
      </div>
    </div>
  </header>

  <!-- Mobile Menu Overlay -->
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
        <div class="p-4 space-y-2">
          <a v-for="item in ['Women','Men','Kids','Home & Furniture','Supermarket','Cosmetics','Shoes & Bags','Electronics']"
             :key="item"
             href="#"
             class="block py-3 px-4 hover:bg-gray-50 rounded font-medium"
          >{{ item }}</a>
        </div>
      </div>
    </div>
  </Transition>
</template>

<style scoped>
.scrollbar-hide::-webkit-scrollbar { display: none; }
.scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }

.fade-enter-active, .fade-leave-active { transition: opacity 0.2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>