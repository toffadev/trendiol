<script setup>
import { ref } from 'vue'
import MainLayout from '@client/Layouts/MainLayout.vue'

// Layout declaration for Inertia
defineOptions({ layout: MainLayout })

// Popular products data
const popularProducts = ref([
  {
    id: 1,
    name: "Happiness İstanbul Women's Red Oversize Shirt",
    image: 'https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=400&h=533&fit=crop',
    price: '25.99',
    rating: 4.0,
    reviews: 2461,
    cartCount: '162',
    badge: 'cotton',
    hasShipping: true,
  },
  {
    id: 2,
    name: 'Trendyol Curve Wide Fit Brown Knitted T-shirt',
    image: 'https://images.unsplash.com/photo-1594633312681-425c7b97ccd1?w=400&h=533&fit=crop',
    price: '11.99',
    rating: 4.5,
    reviews: 833,
    cartCount: '291',
    hasShipping: true,
  },
  {
    id: 3,
    name: 'Trendyol Collection Brown Wide Leg/Straight Trousers',
    image: 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?w=400&h=533&fit=crop',
    price: '17.99',
    rating: 3.7,
    reviews: 74,
    cartCount: '139',
    hasShipping: true,
  },
  {
    id: 4,
    name: 'Trendyol Collection Blue High Waist Loose Jeans',
    image: 'https://images.unsplash.com/photo-1542272604-787c3835535d?w=400&h=533&fit=crop',
    price: '19.99',
    rating: 4.3,
    reviews: 17,
    cartCount: '403',
    hasShipping: true,
  },
  {
    id: 5,
    name: 'Trendyol Curve Black High Waist Mom Straight Jeans',
    image: 'https://images.unsplash.com/photo-1551028719-00167b16eac5?w=400&h=533&fit=crop',
    price: '28.99',
    rating: 3.6,
    reviews: 83,
    cartCount: '2k',
    hasShipping: true,
  },
  {
    id: 6,
    name: "Olalook Women's Gray Half Fisherman Hooded Knitwear",
    image: 'https://images.unsplash.com/photo-1540331547168-8b63109225b7?w=400&h=533&fit=crop',
    price: '23.99',
    rating: 4.5,
    reviews: 311,
    cartCount: '2k favorites in the last 24 hours',
    isFavoriteCount: true,
    hasShipping: true,
  },
])

// "You may also like" products
const suggestedProducts = ref([
  { id: 7, name: "Women's Beige Sweater", image: 'https://images.unsplash.com/photo-1539533018447-63fcce2678e3?w=400&h=533&fit=crop', price: '32.99' },
  { id: 8, name: 'Casual Shirt', image: 'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?w=400&h=533&fit=crop', price: '24.99' },
  { id: 9, name: 'Summer Dress', image: 'https://images.unsplash.com/photo-1583743814966-8936f5b7be1a?w=400&h=533&fit=crop', price: '45.99' },
  { id: 10, name: 'Elegant Blouse', image: 'https://images.unsplash.com/photo-1525507119028-ed4c629a60a3?w=400&h=533&fit=crop', price: '29.99' },
  { id: 11, name: 'Denim Jacket', image: 'https://images.unsplash.com/photo-1560243563-062bfc001d68?w=400&h=533&fit=crop', price: '52.99' },
  { id: 12, name: 'Casual Trousers', image: 'https://images.unsplash.com/photo-1562137369-1a1a0bc66744?w=400&h=533&fit=crop', price: '38.99' },
])

const favorites = ref(new Set())
const carouselRef = ref(null)

const toggleFavorite = (productId) => {
  if (favorites.value.has(productId)) {
    favorites.value.delete(productId)
  } else {
    favorites.value.add(productId)
  }
  favorites.value = new Set(favorites.value)
}

const scrollCarousel = (direction) => {
  if (!carouselRef.value) return
  const amount = 260
  carouselRef.value.scrollBy({ left: direction === 'left' ? -amount : amount, behavior: 'smooth' })
}

// Helper: render stars from a rating (0-5)
const getStars = (rating) => {
  const stars = []
  for (let i = 1; i <= 5; i++) {
    if (rating >= i) stars.push('full')
    else if (rating >= i - 0.5) stars.push('half')
    else stars.push('empty')
  }
  return stars
}
</script>

<template>
  <div class="bg-gray-100 min-h-screen">
    <!-- Popular Products Section -->
    <section class="max-w-[1400px] mx-auto px-4 md:px-6 py-6">
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-xl md:text-2xl font-bold text-gray-900">Popular products</h2>
        <a href="#" class="flex items-center gap-1 text-sm font-medium text-gray-700 hover:text-[#f27a1a] transition-colors">
          See All
          <i class="fas fa-chevron-right text-xs"></i>
        </a>
      </div>

      <!-- Carousel -->
      <div class="relative">
        <!-- Arrows (desktop only) -->
        <button
          @click="scrollCarousel('left')"
          class="hidden md:flex absolute -left-5 top-1/2 -translate-y-1/2 z-10 w-10 h-10 bg-white rounded-full items-center justify-center shadow-md hover:shadow-lg transition-shadow"
        >
          <i class="fas fa-chevron-left text-gray-600"></i>
        </button>
        <button
          @click="scrollCarousel('right')"
          class="hidden md:flex absolute -right-5 top-1/2 -translate-y-1/2 z-10 w-10 h-10 bg-white rounded-full items-center justify-center shadow-md hover:shadow-lg transition-shadow"
        >
          <i class="fas fa-chevron-right text-gray-600"></i>
        </button>

        <!-- Products -->
        <div
          ref="carouselRef"
          class="grid grid-cols-2 md:flex md:overflow-x-auto scrollbar-hide gap-3 md:gap-4 pb-2"
        >
          <div
            v-for="product in popularProducts"
            :key="product.id"
            class="product-card bg-white rounded-lg overflow-hidden cursor-pointer transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5 min-w-[200px] md:min-w-[240px]"
          >
            <!-- Image -->
            <div class="relative aspect-[3/4] bg-gray-50 overflow-hidden">
              <img
                :src="product.image"
                :alt="product.name"
                class="w-full h-full object-cover transition-transform duration-300 hover:scale-105"
              />

              <!-- Cotton badge -->
              <div v-if="product.badge === 'cotton'" class="absolute top-2 left-2 bg-white rounded-full p-2 shadow-md z-10">
                <svg width="32" height="32" viewBox="0 0 32 32" fill="none">
                  <circle cx="16" cy="16" r="15" fill="white" stroke="#e0e0e0"/>
                  <text x="16" y="12" text-anchor="middle" font-size="7" fill="#666" font-weight="600">100%</text>
                  <text x="16" y="20" text-anchor="middle" font-size="6" fill="#666">COTTON</text>
                </svg>
              </div>

              <!-- Favorite button -->
              <button
                @click.stop="toggleFavorite(product.id)"
                class="favorite-btn absolute top-2 right-2 w-8 h-8 bg-white rounded-full flex items-center justify-center shadow-md transition-all duration-200 opacity-0 group-hover:opacity-100 hover:bg-red-50"
              >
                <i
                  :class="favorites.has(product.id) ? 'fas fa-heart text-red-500' : 'far fa-heart text-gray-500'"
                ></i>
              </button>
            </div>

            <!-- Info -->
            <div class="p-3">
              <h3 class="text-xs md:text-sm font-medium text-gray-900 line-clamp-2 mb-1">
                {{ product.name }}
              </h3>

              <p class="text-[11px] mb-2" style="color: #f27a1a;">
                <i class="fas fa-fire text-xs"></i>
                {{ product.isFavoriteCount ? product.cartCount : `${product.cartCount} people have this in cart` }}
              </p>

              <!-- Stars -->
              <div class="flex items-center gap-2 mb-2">
                <div class="flex items-center gap-1">
                  <span class="text-xs font-semibold text-gray-900">{{ product.rating }}</span>
                  <div class="inline-flex gap-0.5 text-xs">
                    <template v-for="(star, i) in getStars(product.rating)" :key="i">
                      <i
                        v-if="star === 'full'" class="fas fa-star" style="color: #ffa500;"
                      ></i>
                      <i
                        v-else-if="star === 'half'" class="fas fa-star-half-alt" style="color: #ffa500;"
                      ></i>
                      <i
                        v-else class="far fa-star text-gray-300"
                      ></i>
                    </template>
                  </div>
                  <span class="text-xs text-gray-500">({{ product.reviews }})</span>
                </div>
                <i v-if="product.hasShipping" class="fas fa-truck text-xs text-gray-400"></i>
              </div>

              <p class="text-lg md:text-xl font-bold" style="color: #f27a1a;">{{ product.price }} €</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Payment Options Banner -->
    <section class="max-w-[1400px] mx-auto px-4 md:px-6 pb-6">
      <div class="bg-white rounded-lg p-4 flex flex-wrap items-center justify-center gap-6 shadow-sm">
        <div class="bg-gray-100 px-3 py-2 rounded">
          <span class="text-sm font-medium text-gray-700">Easy returns</span>
        </div>
        <div class="bg-gray-100 px-3 py-2 rounded">
          <span class="text-sm font-medium text-gray-700">Shop now, pay later</span>
        </div>
        <div class="flex items-center gap-2 bg-gradient-to-r from-purple-100 to-pink-100 px-4 py-2 rounded">
          <svg class="w-5 h-5 text-purple-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
            <path d="M12 2L2 7v10c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V7l-10-5z"/>
          </svg>
          <span class="text-sm font-medium text-purple-700">Klarna</span>
        </div>
      </div>
    </section>

    <!-- Suggested Products -->
    <section class="max-w-[1400px] mx-auto px-4 md:px-6 pb-12">
      <h2 class="text-xl md:text-2xl font-bold text-gray-900 mb-4">You may also be interested in</h2>

      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 md:gap-4">
        <div
          v-for="product in suggestedProducts"
          :key="product.id"
          class="product-card bg-white rounded-lg overflow-hidden cursor-pointer transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5"
        >
          <div class="relative aspect-[3/4] bg-gray-50 overflow-hidden">
            <img
              :src="product.image"
              :alt="product.name"
              class="w-full h-full object-cover transition-transform duration-300 hover:scale-105"
            />
            <button
              @click.stop="toggleFavorite(product.id)"
              class="favorite-btn absolute top-2 right-2 w-8 h-8 bg-white rounded-full flex items-center justify-center shadow-md transition-all duration-200"
            >
              <i :class="favorites.has(product.id) ? 'fas fa-heart text-red-500' : 'far fa-heart text-gray-500'"></i>
            </button>
          </div>
          <div class="p-3">
            <h3 class="text-xs md:text-sm font-medium text-gray-900 line-clamp-2 mb-2">{{ product.name }}</h3>
            <p class="text-lg md:text-xl font-bold" style="color: #f27a1a;">{{ product.price }} €</p>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.scrollbar-hide::-webkit-scrollbar { display: none; }
.scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }

.product-card:hover .favorite-btn {
  opacity: 1;
}

.favorite-btn {
  opacity: 0;
  transition: opacity 0.2s;
}

.product-card:hover .favorite-btn {
  opacity: 1;
}
</style>