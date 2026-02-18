<script setup>
import { ref, computed } from 'vue'
import { useForm, Link } from '@inertiajs/vue3'
import MainLayout from '@client/Layouts/MainLayout.vue'

// Layout declaration for Inertia
defineOptions({ layout: MainLayout })

const props = defineProps({
  user: {
    type: Object,
    required: true
  },
  orders: {
    type: Array,
    default: () => []
  }
})

// Active tab state
const activeTab = ref('overview')

// Form states
const editingProfile = ref(false)
const profileForm = ref({
  pseudo: props.user.pseudo,
  email: props.user.email
})

const showPasswordModal = ref(false)
const passwordForm = ref({
  current_password: '',
  password: '',
  password_confirmation: ''
})

const newsletterSubscribed = ref(props.user.newsletter_subscribed ?? false)

// ✅ CORRECTION 1 : useForm vide pour gérer le CSRF automatiquement
const showLogoutModal = ref(false)
const logoutForm = useForm({})

const orderStatusColor = (status) => {
  const colors = {
    completed: 'text-green-600 bg-green-50',
    processing: 'text-blue-600 bg-blue-50',
    pending: 'text-yellow-600 bg-yellow-50',
    cancelled: 'text-red-600 bg-red-50',
  }
  return colors[status] || 'text-gray-600 bg-gray-50'
}

const orderStatusText = (status) => {
  const texts = {
    completed: 'Livré',
    processing: 'En cours',
    pending: 'En attente de paiement',
    cancelled: 'Annulé',
  }
  return texts[status] || status
}

const accountStats = computed(() => ({
  totalOrders: props.orders.length,
  activeOrders: props.orders.filter(o => o.status !== 'completed' && o.status !== 'cancelled').length,
  pendingOrders: props.orders.filter(o => o.status === 'pending').length,
}))

// Methods
const setActiveTab = (tab) => {
  activeTab.value = tab
}

const toggleEditProfile = () => {
  if (editingProfile.value) {
    profileForm.value = {
      pseudo: props.user.pseudo,
      email: props.user.email
    }
  }
  editingProfile.value = !editingProfile.value
}

const saveProfile = () => {
  useForm(profileForm.value).put(route('account.profile.update'), {
    preserveScroll: true,
    onSuccess: () => {
      editingProfile.value = false
    }
  })
}

const openPasswordModal = () => {
  passwordForm.value = {
    current_password: '',
    password: '',
    password_confirmation: ''
  }
  showPasswordModal.value = true
}

const closePasswordModal = () => {
  showPasswordModal.value = false
}

const updatePassword = () => {
  useForm(passwordForm.value).put(route('account.password.update'), {
    preserveScroll: true,
    onSuccess: () => closePasswordModal()
  })
}

const updateNewsletterPreference = () => {
  useForm({ newsletter_subscribed: newsletterSubscribed.value }).put(route('account.newsletter.update'), {
    preserveScroll: true
  })
}

// ✅ CORRECTION 2 : Ouvre le modal custom au lieu du confirm() natif
const handleLogout = () => {
  showLogoutModal.value = true
}

// ✅ CORRECTION 3 : useForm.post() gère le CSRF automatiquement → plus de "page expirée"
const confirmLogout = () => {
    logoutForm.post(route('auth.logout'), {
        // ✅ window.location.href force un rechargement complet de la page.
        // Sans ça, Inertia conserve l'ancien token CSRF en mémoire côté client
        // même après que le serveur ait régénéré le token via session()->regenerateToken().
        // La prochaine requête partait donc avec un token périmé → 419 intermittent.
        onSuccess: () => {
            window.location.href = '/';
        },
        onFinish: () => {
            showLogoutModal.value = false;
        }
    });
};

const formatPrice = (price) => {
  return new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'EUR'
  }).format(price)
}
</script>

<template>
  <div class="bg-gray-50 min-h-screen py-6">
    <div class="max-w-[1400px] mx-auto px-4 md:px-6">

      <!-- Page Header -->
      <div class="mb-6">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">Mon Compte</h1>
        <p class="text-gray-600">Gérez votre profil et vos commandes</p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">

        <!-- ─── Sidebar Navigation ─── -->
        <aside class="lg:col-span-1">
          <div class="bg-white rounded-lg p-4 shadow-sm sticky top-24">

            <!-- User Info -->
            <div class="flex items-center gap-3 pb-4 mb-4 border-b border-gray-200">
              <img
                :src="user.avatar_url ?? user.avatar"
                :alt="user.pseudo"
                class="w-12 h-12 rounded-full object-cover"
              />
              <div class="flex-1 min-w-0">
                <p class="font-semibold text-gray-900 truncate">{{ user.pseudo }}</p>
                <p class="text-xs text-gray-500">Membre depuis {{ user.memberSince }}</p>
              </div>
            </div>

            <!-- Navigation Menu -->
            <nav class="space-y-1">
              <button
                @click="setActiveTab('overview')"
                :class="[
                  'w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors',
                  activeTab === 'overview' ? 'bg-[#f27a1a] text-white' : 'text-gray-700 hover:bg-gray-50'
                ]"
              >
                <i class="fas fa-th-large w-5"></i>
                <span>Vue d'ensemble</span>
              </button>

              <button
                @click="setActiveTab('orders')"
                :class="[
                  'w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors',
                  activeTab === 'orders' ? 'bg-[#f27a1a] text-white' : 'text-gray-700 hover:bg-gray-50'
                ]"
              >
                <i class="fas fa-box w-5"></i>
                <span>Mes Commandes</span>
                <span v-if="accountStats.pendingOrders > 0" class="ml-auto bg-red-500 text-white text-xs px-2 py-0.5 rounded-full">
                  {{ accountStats.pendingOrders }}
                </span>
              </button>

              <button
                @click="setActiveTab('profile')"
                :class="[
                  'w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors',
                  activeTab === 'profile' ? 'bg-[#f27a1a] text-white' : 'text-gray-700 hover:bg-gray-50'
                ]"
              >
                <i class="fas fa-user w-5"></i>
                <span>Profil</span>
              </button>

              <button
                @click="setActiveTab('settings')"
                :class="[
                  'w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors',
                  activeTab === 'settings' ? 'bg-[#f27a1a] text-white' : 'text-gray-700 hover:bg-gray-50'
                ]"
              >
                <i class="fas fa-cog w-5"></i>
                <span>Paramètres</span>
              </button>

              <div class="pt-4 mt-4 border-t border-gray-200">
                <!-- ✅ CORRECTION : handleLogout ouvre le modal custom -->
                <button
                  @click="handleLogout"
                  class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50 transition-colors"
                >
                  <i class="fas fa-sign-out-alt w-5"></i>
                  <span>Se déconnecter</span>
                </button>
              </div>
            </nav>
          </div>
        </aside>

        <!-- ─── Main Content ─── -->
        <div class="lg:col-span-3">

          <!-- Overview Tab -->
          <div v-if="activeTab === 'overview'" class="space-y-6">

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
              <div class="bg-white rounded-lg p-4 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                  <i class="fas fa-box text-2xl text-[#f27a1a]"></i>
                </div>
                <p class="text-2xl font-bold text-gray-900">{{ accountStats.totalOrders }}</p>
                <p class="text-xs text-gray-500">Commandes totales</p>
              </div>

              <div class="bg-white rounded-lg p-4 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                  <i class="fas fa-shipping-fast text-2xl text-blue-500"></i>
                </div>
                <p class="text-2xl font-bold text-gray-900">{{ accountStats.activeOrders }}</p>
                <p class="text-xs text-gray-500">Commandes actives</p>
              </div>

              <div class="bg-white rounded-lg p-4 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                  <i class="fas fa-clock text-2xl text-yellow-500"></i>
                </div>
                <p class="text-2xl font-bold text-gray-900">{{ accountStats.pendingOrders }}</p>
                <p class="text-xs text-gray-500">En attente de paiement</p>
              </div>
            </div>

            <!-- Recent Orders -->
            <div class="bg-white rounded-lg shadow-sm">
              <div class="p-5 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-lg font-bold text-gray-900">Commandes récentes</h2>
                <button @click="setActiveTab('orders')" class="text-sm text-[#f27a1a] hover:underline font-medium">
                  Voir tout
                </button>
              </div>

              <div v-if="orders.length > 0" class="divide-y divide-gray-200">
                <div
                  v-for="order in orders.slice(0, 3)"
                  :key="order.id"
                  class="p-5 hover:bg-gray-50 transition-colors cursor-pointer"
                >
                  <div class="flex items-center gap-4">
                    <img :src="order.image" :alt="order.id" class="w-16 h-16 object-cover rounded-lg">
                    <div class="flex-1">
                      <div class="flex items-center justify-between mb-1">
                        <p class="font-semibold text-gray-900">{{ order.id }}</p>
                        <span :class="['text-xs px-2.5 py-1 rounded-full font-medium', orderStatusColor(order.status)]">
                          {{ orderStatusText(order.status) }}
                        </span>
                      </div>
                      <p class="text-sm text-gray-600 mb-2">{{ order.items }} article{{ order.items > 1 ? 's' : '' }} • {{ order.date }}</p>
                      <p class="text-lg font-bold text-[#f27a1a]">{{ formatPrice(order.total) }}</p>
                    </div>
                  </div>
                </div>
              </div>

              <div v-else class="p-8 text-center">
                <i class="fas fa-box-open text-4xl text-gray-300 mb-3"></i>
                <p class="text-gray-500">Aucune commande pour l'instant</p>
                <Link
                  :href="route('shop')"
                  class="inline-block mt-3 text-sm text-[#f27a1a] hover:underline font-medium"
                >
                  Commencer mes achats
                </Link>
              </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow-sm p-5">
              <h2 class="text-lg font-bold text-gray-900 mb-4">Actions rapides</h2>
              <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <Link
                  :href="route('shop')"
                  class="flex flex-col items-center gap-2 p-4 border border-gray-200 rounded-lg hover:border-[#f27a1a] hover:bg-orange-50 transition-colors"
                >
                  <i class="fas fa-shopping-bag text-2xl text-gray-600"></i>
                  <span class="text-sm font-medium text-gray-900">Boutique</span>
                </Link>
                <button
                  @click="setActiveTab('orders')"
                  class="flex flex-col items-center gap-2 p-4 border border-gray-200 rounded-lg hover:border-[#f27a1a] hover:bg-orange-50 transition-colors"
                >
                  <i class="fas fa-box text-2xl text-gray-600"></i>
                  <span class="text-sm font-medium text-gray-900">Commandes</span>
                </button>
                <button
                  @click="setActiveTab('profile')"
                  class="flex flex-col items-center gap-2 p-4 border border-gray-200 rounded-lg hover:border-[#f27a1a] hover:bg-orange-50 transition-colors"
                >
                  <i class="fas fa-user text-2xl text-gray-600"></i>
                  <span class="text-sm font-medium text-gray-900">Profil</span>
                </button>
                <Link
                  :href="route('cart')"
                  class="flex flex-col items-center gap-2 p-4 border border-gray-200 rounded-lg hover:border-[#f27a1a] hover:bg-orange-50 transition-colors"
                >
                  <i class="fas fa-shopping-cart text-2xl text-gray-600"></i>
                  <span class="text-sm font-medium text-gray-900">Panier</span>
                </Link>
              </div>
            </div>
          </div>

          <!-- Orders Tab -->
          <div v-if="activeTab === 'orders'" class="bg-white rounded-lg shadow-sm">
            <div class="p-5 border-b border-gray-200">
              <h2 class="text-xl font-bold text-gray-900">Mes Commandes</h2>
              <p class="text-sm text-gray-600 mt-1">Suivez et gérez vos commandes</p>
            </div>

            <div v-if="orders.length > 0" class="divide-y divide-gray-200">
              <div
                v-for="order in orders"
                :key="order.id"
                class="p-5 hover:bg-gray-50 transition-colors"
              >
                <div class="flex flex-col gap-4">
                  <div class="flex items-start gap-4">
                    <img :src="order.image" :alt="order.id" class="w-20 h-20 object-cover rounded-lg flex-shrink-0">
                    <div class="flex-1 min-w-0">
                      <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
                        <div>
                          <p class="font-bold text-gray-900 mb-1">Commande #{{ order.id }}</p>
                          <p class="text-sm text-gray-600">{{ order.items }} article{{ order.items > 1 ? 's' : '' }} • Passée le {{ order.date }}</p>
                        </div>
                        <span :class="['text-xs px-3 py-1.5 rounded-full font-medium whitespace-nowrap', orderStatusColor(order.status)]">
                          {{ orderStatusText(order.status) }}
                        </span>
                      </div>

                      <!-- Shipping Address -->
                      <div class="bg-gray-50 rounded-lg p-3 mb-3">
                        <p class="text-xs font-semibold text-gray-700 mb-1">
                          <i class="fas fa-map-marker-alt text-[#f27a1a] mr-1"></i>
                          Adresse de livraison
                        </p>
                        <p class="text-sm text-gray-600">
                          {{ order.address }}, {{ order.city }}
                          <span v-if="order.postal_code">, {{ order.postal_code }}</span>
                          , {{ order.country }}
                        </p>
                      </div>

                      <div class="flex flex-wrap items-center gap-3">
                        <p class="text-lg font-bold text-[#f27a1a]">{{ formatPrice(order.total) }}</p>
                        <span class="text-xs px-2 py-1 bg-blue-100 text-blue-700 rounded">
                          {{ order.payment_method }}
                        </span>

                        <!-- Pending Payment Alert -->
                        <div v-if="order.status === 'pending'" class="w-full mt-2">
                          <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                            <div class="flex items-start gap-2">
                              <i class="fas fa-exclamation-triangle text-yellow-600 mt-0.5"></i>
                              <div class="flex-1">
                                <p class="text-sm font-semibold text-yellow-800">Paiement en attente</p>
                                <p class="text-xs text-yellow-700 mt-1">
                                  Veuillez finaliser le paiement pour traiter votre commande. Consultez votre email pour les instructions.
                                </p>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div v-else class="p-12 text-center">
              <i class="fas fa-box-open text-6xl text-gray-300 mb-4"></i>
              <h3 class="text-xl font-semibold text-gray-700 mb-2">Aucune commande</h3>
              <p class="text-gray-500 mb-4">Commencez vos achats pour voir vos commandes ici</p>
              <Link
                :href="route('shop')"
                class="inline-block px-6 py-3 bg-[#f27a1a] text-white rounded-lg font-semibold hover:bg-[#e06910] transition-colors"
              >
                Commencer mes achats
              </Link>
            </div>
          </div>

          <!-- Profile Tab -->
          <div v-if="activeTab === 'profile'" class="bg-white rounded-lg shadow-sm">
            <div class="p-5 border-b border-gray-200 flex items-center justify-between">
              <h2 class="text-xl font-bold text-gray-900">Informations du profil</h2>
              <button
                @click="toggleEditProfile"
                class="text-sm font-medium px-4 py-2 rounded-lg transition-colors"
                :class="editingProfile ? 'text-gray-600 hover:bg-gray-100' : 'text-[#f27a1a] hover:bg-orange-50'"
              >
                {{ editingProfile ? 'Annuler' : 'Modifier le profil' }}
              </button>
            </div>
            <div class="p-5">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Pseudo</label>
                  <input
                    v-model="profileForm.pseudo"
                    type="text"
                    :disabled="!editingProfile"
                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-[#f27a1a] disabled:bg-gray-50 disabled:text-gray-600"
                  >
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                  <input
                    v-model="profileForm.email"
                    type="email"
                    :disabled="!editingProfile"
                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-[#f27a1a] disabled:bg-gray-50 disabled:text-gray-600"
                  >
                </div>
              </div>
              <div v-if="editingProfile" class="mt-6 flex gap-3">
                <button
                  @click="saveProfile"
                  class="px-6 py-2.5 bg-[#f27a1a] text-white rounded-lg font-medium hover:bg-orange-600 transition-colors"
                >
                  Sauvegarder
                </button>
                <button
                  @click="toggleEditProfile"
                  class="px-6 py-2.5 bg-gray-200 text-gray-700 rounded-lg font-medium hover:bg-gray-300 transition-colors"
                >
                  Annuler
                </button>
              </div>
            </div>
          </div>

          <!-- Settings Tab -->
          <div v-if="activeTab === 'settings'" class="space-y-4">
            <div class="bg-white rounded-lg shadow-sm p-5">
              <h2 class="text-xl font-bold text-gray-900 mb-4">Paramètres du compte</h2>

              <!-- Email Notifications -->
              <div class="border-b border-gray-200 pb-4 mb-4">
                <h3 class="font-semibold text-gray-900 mb-3">Notifications email</h3>
                <div class="space-y-3">
                  <label class="flex items-center justify-between cursor-not-allowed">
                    <span class="text-sm text-gray-700">Mises à jour des commandes</span>
                    <input type="checkbox" checked disabled class="w-5 h-5 text-[#f27a1a] rounded focus:ring-[#f27a1a] opacity-50 cursor-not-allowed">
                  </label>
                  <label class="flex items-center justify-between cursor-pointer">
                    <span class="text-sm text-gray-700">Newsletter</span>
                    <input
                      v-model="newsletterSubscribed"
                      @change="updateNewsletterPreference"
                      type="checkbox"
                      class="w-5 h-5 text-[#f27a1a] rounded focus:ring-[#f27a1a]"
                    >
                  </label>
                </div>
              </div>

              <!-- Security -->
              <div>
                <h3 class="font-semibold text-gray-900 mb-3">Sécurité</h3>
                <button
                  @click="openPasswordModal"
                  class="w-full md:w-auto px-5 py-2.5 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors"
                >
                  <i class="fas fa-key mr-2"></i>Changer le mot de passe
                </button>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>

    <!-- ─── Password Modal ─── -->
    <Teleport to="body">
      <Transition name="fade">
        <div
          v-if="showPasswordModal"
          class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4"
          @click.self="closePasswordModal"
        >
          <div class="bg-white rounded-lg max-w-md w-full">
            <div class="p-6 border-b border-gray-200 flex items-center justify-between">
              <h3 class="text-xl font-bold text-gray-900">Changer le mot de passe</h3>
              <button @click="closePasswordModal" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
              </button>
            </div>
            <div class="p-6">
              <div class="space-y-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Mot de passe actuel</label>
                  <input
                    v-model="passwordForm.current_password"
                    type="password"
                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-[#f27a1a]"
                  >
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Nouveau mot de passe</label>
                  <input
                    v-model="passwordForm.password"
                    type="password"
                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-[#f27a1a]"
                  >
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Confirmer le nouveau mot de passe</label>
                  <input
                    v-model="passwordForm.password_confirmation"
                    type="password"
                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-[#f27a1a]"
                  >
                </div>
              </div>
              <div class="flex gap-3 mt-6">
                <button
                  @click="updatePassword"
                  class="flex-1 px-6 py-2.5 bg-[#f27a1a] text-white rounded-lg font-medium hover:bg-orange-600 transition-colors"
                >
                  Mettre à jour
                </button>
                <button
                  @click="closePasswordModal"
                  class="px-6 py-2.5 bg-gray-200 text-gray-700 rounded-lg font-medium hover:bg-gray-300 transition-colors"
                >
                  Annuler
                </button>
              </div>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- ─── ✅ Logout Confirmation Modal ─── -->
    <Teleport to="body">
      <Transition name="fade">
        <div
          v-if="showLogoutModal"
          class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4"
          @click.self="showLogoutModal = false"
        >
          <Transition name="scale-up" appear>
            <div v-if="showLogoutModal" class="bg-white rounded-2xl max-w-sm w-full p-8 text-center shadow-2xl">

              <!-- Icône -->
              <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-sign-out-alt text-2xl text-red-500"></i>
              </div>

              <h3 class="text-xl font-bold text-gray-900 mb-2">Se déconnecter</h3>
              <p class="text-sm text-gray-500 mb-6">
                Êtes-vous sûr de vouloir vous déconnecter de votre compte ?
              </p>

              <div class="flex gap-3">
                <button
                  @click="showLogoutModal = false"
                  :disabled="logoutForm.processing"
                  class="flex-1 px-4 py-2.5 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200 transition-colors disabled:opacity-50"
                >
                  Annuler
                </button>
                <!-- ✅ confirmLogout utilise logoutForm.post() → CSRF géré automatiquement -->
                <button
                  @click="confirmLogout"
                  :disabled="logoutForm.processing"
                  class="flex-1 px-4 py-2.5 bg-red-500 text-white rounded-lg font-medium hover:bg-red-600 transition-colors disabled:opacity-50"
                >
                  <span v-if="logoutForm.processing">
                    <i class="fas fa-spinner fa-spin mr-1"></i>Déconnexion...
                  </span>
                  <span v-else>Se déconnecter</span>
                </button>
              </div>

            </div>
          </Transition>
        </div>
      </Transition>
    </Teleport>

  </div>
</template>

<style scoped>
button {
  transition: all 0.2s ease;
}

/* Fade overlay */
.fade-enter-active, .fade-leave-active {
  transition: opacity 0.25s ease;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
}

/* Modal scale-up */
.scale-up-enter-active {
  transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.2s ease;
}
.scale-up-leave-active {
  transition: transform 0.2s ease, opacity 0.2s ease;
}
.scale-up-enter-from {
  transform: scale(0.9);
  opacity: 0;
}
.scale-up-leave-to {
  transform: scale(0.95);
  opacity: 0;
}
</style>