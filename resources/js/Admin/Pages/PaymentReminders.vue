<template>
  <AdminLayout>

    <!-- Toast -->
    <transition name="fade">
      <div
        v-if="showNotification"
        :class="[
          'fixed top-4 right-4 z-50 flex items-center gap-2 px-5 py-3 rounded-lg shadow-lg text-white text-sm font-medium',
          notificationType === 'success' ? 'bg-green-500'
          : notificationType === 'warning' ? 'bg-yellow-500'
          : 'bg-red-500'
        ]"
      >
        <i :class="notificationType === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-circle'"></i>
        {{ notificationMessage }}
      </div>
    </transition>

    <!-- En-tête -->
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-900">Relances de paiement</h1>
      <p class="text-sm text-gray-500 mt-1">Envoyez des emails de rappel aux clients ayant des commandes en attente de virement.</p>
    </div>

    <!-- Stats -->
    <div class="mb-6 grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white rounded-lg shadow p-5 flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-gray-500 uppercase">En attente</p>
          <p class="text-2xl font-bold text-gray-800 mt-1">{{ stats.total_pending }}</p>
        </div>
        <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
          <i class="fas fa-clock text-xl"></i>
        </div>
      </div>
      <div class="bg-white rounded-lg shadow p-5 flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-gray-500 uppercase">+ de 24h</p>
          <p class="text-2xl font-bold text-orange-500 mt-1">{{ stats.older_than_24h }}</p>
        </div>
        <div class="p-3 rounded-full bg-orange-100 text-orange-500">
          <i class="fas fa-exclamation-circle text-xl"></i>
        </div>
      </div>
      <div class="bg-white rounded-lg shadow p-5 flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-gray-500 uppercase">+ de 48h</p>
          <p class="text-2xl font-bold text-red-500 mt-1">{{ stats.older_than_48h }}</p>
        </div>
        <div class="p-3 rounded-full bg-red-100 text-red-500">
          <i class="fas fa-fire text-xl"></i>
        </div>
      </div>
      <div class="bg-white rounded-lg shadow p-5 flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-gray-500 uppercase">Montant total</p>
          <p class="text-xl font-bold text-primary mt-1">{{ formatPrice(stats.total_amount_pending) }}</p>
        </div>
        <div class="p-3 rounded-full bg-blue-100 text-blue-600">
          <i class="fas fa-euro-sign text-xl"></i>
        </div>
      </div>
    </div>

    <!-- Barre d'actions -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 gap-3">
      <!-- Recherche -->
      <div class="relative w-full sm:w-72">
        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
        <input
          v-model="search"
          type="text"
          placeholder="Rechercher par client, email, commande…"
          class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-primary focus:border-primary"
        />
      </div>

      <div class="flex items-center gap-3 flex-wrap">
        <!-- Filtre ancienneté -->
        <select
          v-model="ageFilter"
          class="border border-gray-300 rounded-md px-3 py-2 text-sm bg-white focus:outline-none focus:ring-primary"
        >
          <option value="">Toutes les commandes</option>
          <option value="24">+ de 24h</option>
          <option value="48">+ de 48h</option>
        </select>

        <!-- Sélection rapide -->
        <button
          @click="selectAll"
          class="text-sm text-primary underline hover:no-underline"
        >
          {{ allSelected ? 'Tout désélectionner' : 'Tout sélectionner' }}
        </button>

        <!-- Bouton envoyer -->
        <button
          @click="confirmSend"
          :disabled="selectedIds.length === 0 || sending"
          class="flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-md text-sm font-medium hover:bg-opacity-90 disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <i class="fas fa-paper-plane"></i>
          Envoyer les relances
          <span v-if="selectedIds.length > 0" class="bg-white text-primary text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
            {{ selectedIds.length }}
          </span>
        </button>
      </div>
    </div>

    <!-- Tableau -->
    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-3 w-10">
              <input type="checkbox" :checked="allSelected" @change="toggleAll" class="rounded" />
            </th>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Commande</th>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Client</th>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Date</th>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden sm:table-cell">Ancienneté</th>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Montant</th>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden sm:table-cell">Articles</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr
            v-for="order in filteredOrders"
            :key="order.id"
            :class="[
              'hover:bg-gray-50 transition-colors cursor-pointer',
              selectedIds.includes(order.id) ? 'bg-orange-50' : ''
            ]"
            @click="toggleSelect(order.id)"
          >
            <td class="px-4 py-3" @click.stop>
              <input
                type="checkbox"
                :checked="selectedIds.includes(order.id)"
                @change="toggleSelect(order.id)"
                class="rounded"
              />
            </td>
            <td class="px-4 py-3">
              <div class="text-sm font-medium text-gray-900 font-mono">{{ order.order_number }}</div>
            </td>
            <td class="px-4 py-3">
              <div class="text-sm font-medium text-gray-900">{{ order.user.pseudo }}</div>
              <div class="text-xs text-gray-500">{{ order.user.email }}</div>
            </td>
            <td class="px-4 py-3 hidden md:table-cell text-sm text-gray-600">{{ order.created_at }}</td>
            <td class="px-4 py-3 hidden sm:table-cell">
              <span :class="[
                'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium',
                order.hours_since > 48 ? 'bg-red-100 text-red-700'
                : order.hours_since > 24 ? 'bg-orange-100 text-orange-700'
                : 'bg-yellow-100 text-yellow-700'
              ]">
                {{ order.hours_since }}h
              </span>
            </td>
            <td class="px-4 py-3">
              <div class="text-sm font-semibold text-gray-800">{{ formatPrice(order.total) }}</div>
            </td>
            <td class="px-4 py-3 hidden sm:table-cell text-sm text-gray-600">{{ order.items_count }} article(s)</td>
          </tr>

          <tr v-if="filteredOrders.length === 0">
            <td colspan="7" class="px-6 py-12 text-center text-sm text-gray-400">
              <i class="fas fa-check-circle text-3xl text-green-400 mb-3 block"></i>
              Aucune commande en attente de paiement.
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal de confirmation -->
    <div v-if="showConfirmModal" class="fixed inset-0 z-50 flex items-center justify-center">
      <div class="absolute inset-0 bg-gray-900 opacity-50" @click="showConfirmModal = false"></div>
      <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 p-6 z-10">
        <div class="flex items-start gap-4 mb-5">
          <div class="flex-shrink-0 flex items-center justify-center h-11 w-11 rounded-full bg-orange-100">
            <i class="fas fa-paper-plane text-orange-600 text-lg"></i>
          </div>
          <div>
            <h3 class="text-base font-semibold text-gray-900">Confirmer l'envoi</h3>
            <p class="mt-1 text-sm text-gray-500">
              Vous êtes sur le point d'envoyer <strong>{{ selectedIds.length }} email(s)</strong> de relance de paiement.
              Cette action va notifier les clients concernés.
            </p>
          </div>
        </div>

        <!-- Aperçu des commandes sélectionnées -->
        <div class="bg-gray-50 rounded-lg p-3 max-h-40 overflow-y-auto mb-5">
          <p class="text-xs font-semibold text-gray-500 uppercase mb-2">Commandes sélectionnées</p>
          <div v-for="id in selectedIds" :key="id" class="text-sm text-gray-700 py-0.5">
            <span class="font-mono">{{ getOrderByIdField(id, 'order_number') }}</span>
            — {{ getOrderByIdField(id, 'user')?.pseudo }}
            ({{ formatPrice(getOrderByIdField(id, 'total')) }})
          </div>
        </div>

        <div class="flex justify-end gap-3">
          <button @click="showConfirmModal = false" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">
            Annuler
          </button>
          <button @click="sendReminders" :disabled="sending" class="px-4 py-2 text-sm font-medium text-white bg-primary rounded-md hover:bg-opacity-90 disabled:opacity-50 flex items-center gap-2">
            <i v-if="sending" class="fas fa-spinner fa-spin"></i>
            <i v-else class="fas fa-paper-plane"></i>
            {{ sending ? 'Envoi en cours…' : 'Confirmer l\'envoi' }}
          </button>
        </div>
      </div>
    </div>

  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import AdminLayout from '../Layouts/AdminLayout.vue'
import { router, usePage } from '@inertiajs/vue3'

const props = defineProps({
  pendingOrders: { type: Array, required: true },
  stats:         { type: Object, required: true },
  bankInfo:      { type: Object, required: true },
})

const page = usePage()

// ── État ───────────────────────────────────────────────────────────────────
const search           = ref('')
const ageFilter        = ref('')
const selectedIds      = ref([])
const showConfirmModal = ref(false)
const sending          = ref(false)

// ── Notifications ──────────────────────────────────────────────────────────
const showNotification    = ref(false)
const notificationMessage = ref('')
const notificationType    = ref('success')

// ── Computed ───────────────────────────────────────────────────────────────
const filteredOrders = computed(() => {
  let result = [...props.pendingOrders]

  if (search.value.trim()) {
    const q = search.value.toLowerCase()
    result = result.filter(o =>
      o.order_number.toLowerCase().includes(q) ||
      o.user.pseudo.toLowerCase().includes(q) ||
      o.user.email.toLowerCase().includes(q)
    )
  }

  if (ageFilter.value) {
    result = result.filter(o => o.hours_since > parseInt(ageFilter.value))
  }

  return result
})

const allSelected = computed(() =>
  filteredOrders.value.length > 0 &&
  filteredOrders.value.every(o => selectedIds.value.includes(o.id))
)

// ── Helpers ────────────────────────────────────────────────────────────────
const formatPrice = (price) =>
  new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(price)

const getOrderByIdField = (id, field) =>
  props.pendingOrders.find(o => o.id === id)?.[field]

// ── Sélection ──────────────────────────────────────────────────────────────
const toggleSelect = (id) => {
  const idx = selectedIds.value.indexOf(id)
  if (idx === -1) selectedIds.value.push(id)
  else selectedIds.value.splice(idx, 1)
}

const toggleAll = () => {
  if (allSelected.value) {
    selectedIds.value = selectedIds.value.filter(id =>
      !filteredOrders.value.some(o => o.id === id)
    )
  } else {
    filteredOrders.value.forEach(o => {
      if (!selectedIds.value.includes(o.id)) selectedIds.value.push(o.id)
    })
  }
}

const selectAll = () => toggleAll()

// ── Envoi ──────────────────────────────────────────────────────────────────
const confirmSend = () => {
  if (selectedIds.value.length === 0) return
  showConfirmModal.value = true
}

const sendReminders = () => {
  sending.value = true

  router.post('/admin/payment-reminders/send', {
    order_ids: selectedIds.value
  }, {
    preserveScroll: true,
    onSuccess: () => {
      showConfirmModal.value = false
      selectedIds.value = []
      const flash = page.props.flash
      notificationMessage.value = flash?.success || flash?.warning || 'Relances envoyées.'
      notificationType.value    = flash?.success ? 'success' : 'warning'
      showNotification.value    = true
      setTimeout(() => showNotification.value = false, 5000)
    },
    onError: () => {
      notificationMessage.value = 'Une erreur est survenue lors de l\'envoi.'
      notificationType.value    = 'error'
      showNotification.value    = true
      setTimeout(() => showNotification.value = false, 4000)
    },
    onFinish: () => { sending.value = false }
  })
}
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.3s ease; }
.fade-enter-from, .fade-leave-to       { opacity: 0; }
</style>