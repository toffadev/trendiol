<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import Header from '@client/Components/Header.vue'
import Footer from '@client/Components/Footer.vue'
import FlashMessage from '@client/Components/FlashMessage.vue'

const page = usePage()

// Récupérer les données globales partagées via Inertia
const globalCategories = computed(() => page.props.globalCategories || [])
const cartItemsCount = computed(() => page.props.cartItemsCount || 0)
const favoritesCount = computed(() => page.props.favoritesCount || 0)
const user = computed(() => page.props.auth?.user || null)
</script>

<template>
  <div class="min-h-screen flex flex-col bg-gray-100 font-sans antialiased">
    <Header 
      :categories="globalCategories"
      :cart-items-count="cartItemsCount"
      :favorites-count="favoritesCount"
      :user="user"
    />

    <main class="flex-1">
      <slot />
    </main>

    <Footer />

    <!-- Flash Messages -->
    <FlashMessage />
  </div>
</template>