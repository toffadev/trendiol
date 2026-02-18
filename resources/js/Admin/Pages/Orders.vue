<template>
  <AdminLayout>
    <!-- Notification -->
    <div 
      v-if="showNotification"
      :class="[
        'fixed top-4 right-4 px-4 py-2 rounded-lg shadow-lg z-50',
        notificationType === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
      ]"
    >
      {{ notificationMessage }}
    </div>

    <!-- Actions Bar -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 space-y-4 md:space-y-0">
      <div class="relative w-full md:w-64">
        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
          <i class="fas fa-search text-gray-400"></i>
        </div>
        <input 
          type="text" 
          v-model="searchQuery" 
          class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md leading-5 bg-white placeholder-gray-500 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm" 
          placeholder="Rechercher une commande..."
        >
      </div>
      
      <div class="flex space-x-3">
        <div class="relative">
          <button 
            @click="showFilters = !showFilters" 
            class="flex items-center space-x-2 px-4 py-2 bg-white border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary"
          >
            <i class="fas fa-filter"></i>
            <span>Filtrer</span>
            <i class="fas" :class="showFilters ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
          </button>
          
          <!-- Filters Dropdown -->
          <div 
            v-if="showFilters" 
            class="absolute right-0 mt-2 w-56 origin-top-right bg-white rounded-md shadow-lg ring-1 ring-black ring-opacity-5 z-10"
          >
            <div class="py-1">
              <div class="px-4 py-2 border-b border-gray-100">
                <label class="text-xs font-medium text-gray-500 uppercase">Statut</label>
                <select 
                  v-model="filters.status" 
                  class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm rounded-md"
                >
                  <option value="">Tous</option>
                  <option value="pending">En attente</option>
                  <option value="processing">En cours</option>
                  <option value="completed">Terminée</option>
                  <option value="cancelled">Annulée</option>
                </select>
              </div>
              <div class="px-4 py-2">
                <button 
                  @click="applyFilters"
                  class="w-full bg-primary text-white py-2 px-4 rounded-md text-sm hover:bg-opacity-90 transition duration-150"
                >
                  Appliquer
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Quick Stats -->
    <div class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-6">
      <div class="bg-white shadow rounded-lg p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-500">Commandes en attente</p>
            <h3 class="text-2xl font-bold text-dark">{{ stats.pending }}</h3>
          </div>
          <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
            <i class="fas fa-clock text-xl"></i>
          </div>
        </div>
      </div>
      
      <div class="bg-white shadow rounded-lg p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-500">En cours</p>
            <h3 class="text-2xl font-bold text-dark">{{ stats.processing }}</h3>
          </div>
          <div class="p-3 rounded-full bg-blue-100 text-blue-600">
            <i class="fas fa-spinner text-xl"></i>
          </div>
        </div>
      </div>
      
      <div class="bg-white shadow rounded-lg p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-500">Terminées</p>
            <h3 class="text-2xl font-bold text-dark">{{ stats.completed }}</h3>
          </div>
          <div class="p-3 rounded-full bg-green-100 text-green-600">
            <i class="fas fa-check text-xl"></i>
          </div>
        </div>
      </div>
      
      <div class="bg-white shadow rounded-lg p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-500">Annulées</p>
            <h3 class="text-2xl font-bold text-dark">{{ stats.cancelled }}</h3>
          </div>
          <div class="p-3 rounded-full bg-red-100 text-red-600">
            <i class="fas fa-times text-xl"></i>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Orders Table -->
    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              N° Commande
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Client
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Total
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Statut
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Date
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Actions
            </th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="order in filteredOrders" :key="order.id">
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm font-medium text-gray-900">{{ order.order_number }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm text-gray-900">{{ order.user.name }}</div>
              <div class="text-sm text-gray-500">{{ order.user.email }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm text-gray-900">{{ formatPrice(order.total) }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <select 
                v-model="order.status"
                @change="updateOrderStatus(order)"
                :class="[
                  'px-2 py-1 text-xs font-semibold rounded-full',
                  getStatusClass(order.status)
                ]"
              >
                <option value="pending">En attente</option>
                <option value="processing">En cours</option>
                <option value="completed">Terminée</option>
                <option value="cancelled">Annulée</option>
              </select>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm text-gray-900">{{ formatDate(order.created_at) }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
              <button @click="showOrderDetails(order)" class="text-primary hover:text-primary-dark">
                <i class="fas fa-eye"></i>
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Order Details Modal -->
    <div v-if="showDetailsModal" class="fixed inset-0 z-50 overflow-y-auto">
      <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <!-- Overlay -->
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
          <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>

        <!-- Centrage de la modale -->
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <!-- Contenu de la modale -->
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full">
          <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
            <div class="sm:flex sm:items-start">
              <div class="mt-3 text-center sm:mt-0 sm:text-left w-full">
                <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
                  Détails de la commande #{{ selectedOrder?.order_number }}
                </h3>
                
                <!-- Informations client -->
                <div class="mb-6">
                  <h4 class="text-sm font-medium text-gray-500 mb-2">Informations client</h4>
                  <div class="bg-gray-50 p-4 rounded-md">
                    <p class="text-sm text-gray-900"><strong>Nom:</strong> {{ selectedOrder?.user.name }}</p>
                    <p class="text-sm text-gray-900"><strong>Email:</strong> {{ selectedOrder?.user.email }}</p>
                    <p class="text-sm text-gray-900"><strong>Adresse:</strong> {{ selectedOrder?.address }}</p>
                    <p class="text-sm text-gray-900"><strong>Ville:</strong> {{ selectedOrder?.city }}</p>
                    <p class="text-sm text-gray-900"><strong>Pays:</strong> {{ selectedOrder?.country }}</p>
                    <p class="text-sm text-gray-900"><strong>Code postal:</strong> {{ selectedOrder?.postal_code }}</p>
                  </div>
                </div>

                <!-- Articles commandés -->
                <div class="mb-6">
                  <h4 class="text-sm font-medium text-gray-500 mb-2">Articles commandés</h4>
                  <div class="bg-gray-50 rounded-md overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                      <thead class="bg-gray-100">
                        <tr>
                          <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Produit</th>
                          <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Quantité</th>
                          <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Prix unitaire</th>
                          <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Total</th>
                        </tr>
                      </thead>
                      <tbody class="divide-y divide-gray-200">
                        <tr v-for="item in selectedOrder?.items" :key="item.id">
                          <td class="px-4 py-2 text-sm text-gray-900">{{ item.product.name }}</td>
                          <td class="px-4 py-2 text-sm text-gray-900">{{ item.quantity }}</td>
                          <td class="px-4 py-2 text-sm text-gray-900">{{ formatPrice(item.price) }}</td>
                          <td class="px-4 py-2 text-sm text-gray-900">{{ formatPrice(item.price * item.quantity) }}</td>
                        </tr>
                      </tbody>
                      <tfoot class="bg-gray-50">
                        <tr>
                          <td colspan="3" class="px-4 py-2 text-right text-sm font-medium text-gray-900">Total</td>
                          <td class="px-4 py-2 text-sm font-medium text-gray-900">{{ formatPrice(selectedOrder?.total) }}</td>
                        </tr>
                      </tfoot>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
            <button
              type="button"
              @click="showDetailsModal = false"
              class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm"
            >
              Fermer
            </button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import AdminLayout from '../Layouts/AdminLayout.vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
  orders: {
    type: Array,
    required: true
  },
  flash: {
    type: Object,
    default: () => ({})
  }
})

// Search and filters
const searchQuery = ref('')
const showFilters = ref(false)
const filters = ref({
  status: ''
})

// Modal control
const showDetailsModal = ref(false)
const selectedOrder = ref(null)

// Notifications
const showNotification = ref(false)
const notificationMessage = ref('')
const notificationType = ref('success')

// Computed properties
const filteredOrders = computed(() => {
  let result = [...props.orders]
  
  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    result = result.filter(order => 
      order.order_number.toLowerCase().includes(query) || 
      order.user.name.toLowerCase().includes(query) ||
      order.user.email.toLowerCase().includes(query)
    )
  }
  
  if (filters.value.status) {
    result = result.filter(order => order.status === filters.value.status)
  }
  
  return result
})

const stats = computed(() => {
  return {
    pending: props.orders.filter(o => o.status === 'pending').length,
    processing: props.orders.filter(o => o.status === 'processing').length,
    completed: props.orders.filter(o => o.status === 'completed').length,
    cancelled: props.orders.filter(o => o.status === 'cancelled').length
  }
})

// Methods
const formatPrice = (price) => {
  return new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'EUR'
  }).format(price)
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('fr-FR', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}

const getStatusClass = (status) => {
  const classes = {
    pending: 'bg-yellow-100 text-yellow-800',
    processing: 'bg-blue-100 text-blue-800',
    completed: 'bg-green-100 text-green-800',
    cancelled: 'bg-red-100 text-red-800'
  }
  return classes[status] || classes.pending
}

const applyFilters = () => {
  showFilters.value = false
}

const showOrderDetails = (order) => {
  selectedOrder.value = order
  showDetailsModal.value = true
}

const updateOrderStatus = (order) => {
  router.put(`/admin/orders/${order.id}/status`, {
    status: order.status
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      notificationMessage.value = 'Statut de la commande mis à jour avec succès'
      notificationType.value = 'success'
      showNotification.value = true
      setTimeout(() => showNotification.value = false, 3000)
    },
    onError: (errors) => {
      notificationMessage.value = Object.values(errors)[0]
      notificationType.value = 'error'
      showNotification.value = true
      setTimeout(() => showNotification.value = false, 3000)
    }
  })
}
</script> 