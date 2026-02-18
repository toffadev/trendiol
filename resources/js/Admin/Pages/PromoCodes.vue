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

    <!-- Modal de confirmation de suppression -->
    <div v-if="showDeleteModal" class="fixed inset-0 z-50 overflow-y-auto">
      <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <!-- Overlay -->
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
          <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>

        <!-- Centrage de la modale -->
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <!-- Contenu de la modale -->
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
          <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
            <div class="sm:flex sm:items-start">
              <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                <i class="fas fa-exclamation-triangle text-red-600"></i>
              </div>
              <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                  Confirmer la suppression
                </h3>
                <div class="mt-2">
                  <p class="text-sm text-gray-500">
                    Êtes-vous sûr de vouloir supprimer ce code promo ? Cette action est irréversible.
                  </p>
                </div>
              </div>
            </div>
          </div>
          <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
            <button
              type="button"
              @click="confirmDelete"
              class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm"
            >
              Supprimer
            </button>
            <button
              type="button"
              @click="showDeleteModal = false"
              class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm"
            >
              Annuler
            </button>
          </div>
        </div>
      </div>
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
          placeholder="Rechercher un code promo..."
        >
      </div>
      
      <div class="flex space-x-3">
        <button 
          @click="showAddForm = true"
          class="flex items-center space-x-2 px-4 py-2 bg-primary text-white rounded-md shadow-sm text-sm font-medium hover:bg-opacity-90 focus:outline-none focus:ring-2 focus:ring-primary"
        >
          <i class="fas fa-plus"></i>
          <span>Ajouter un code promo</span>
        </button>
      </div>
    </div>
    
    <!-- Quick Stats -->
    <div class="mb-6 grid grid-cols-1 md:grid-cols-3 gap-6">
      <div class="bg-white shadow rounded-lg p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-500">Codes promo actifs</p>
            <h3 class="text-2xl font-bold text-dark">{{ stats.active }}</h3>
          </div>
          <div class="p-3 rounded-full bg-green-100 text-green-600">
            <i class="fas fa-tag text-xl"></i>
          </div>
        </div>
      </div>
      
      <div class="bg-white shadow rounded-lg p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-500">Codes promo inactifs</p>
            <h3 class="text-2xl font-bold text-dark">{{ stats.inactive }}</h3>
          </div>
          <div class="p-3 rounded-full bg-red-100 text-red-600">
            <i class="fas fa-ban text-xl"></i>
          </div>
        </div>
      </div>
      
      <div class="bg-white shadow rounded-lg p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-500">Total utilisations</p>
            <h3 class="text-2xl font-bold text-dark">{{ stats.totalUses }}</h3>
          </div>
          <div class="p-3 rounded-full bg-blue-100 text-blue-600">
            <i class="fas fa-shopping-cart text-xl"></i>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Promo Codes Table -->
    <div v-if="!showAddForm && !editingPromoCode" class="bg-white shadow-sm rounded-lg overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Code
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Type
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Valeur
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Validité
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Utilisations
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Statut
            </th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Actions
            </th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="promoCode in filteredPromoCodes" :key="promoCode.id">
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm font-medium text-gray-900">{{ promoCode.code }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm text-gray-900">{{ formatType(promoCode.type) }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm text-gray-900">
                {{ formatValue(promoCode.value, promoCode.type) }}
              </div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm text-gray-900">
                {{ formatValidity(promoCode.start_date, promoCode.end_date) }}
              </div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm text-gray-900">
                {{ promoCode.used_count }} {{ promoCode.max_uses ? '/ ' + promoCode.max_uses : '' }}
              </div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <span :class="[
                'px-2 inline-flex text-xs leading-5 font-semibold rounded-full',
                promoCode.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
              ]">
                {{ promoCode.is_active ? 'Actif' : 'Inactif' }}
              </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
              <button @click="editPromoCode(promoCode)" class="text-primary hover:text-primary-dark mr-3">
                <i class="fas fa-edit"></i>
              </button>
              <button @click="deletePromoCode(promoCode.id)" class="text-red-600 hover:text-red-900">
                <i class="fas fa-trash"></i>
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    
    <!-- Add/Edit Promo Code Form -->
    <div v-if="showAddForm || editingPromoCode" class="bg-white shadow-sm rounded-lg p-6">
      <h2 class="text-lg font-medium text-gray-900 mb-6">
        {{ editingPromoCode ? 'Modifier le code promo' : 'Ajouter un code promo' }}
      </h2>
      
      <form @submit.prevent="handleFormSubmit">
        <div class="space-y-6">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label for="code" class="block text-sm font-medium text-gray-700">Code</label>
              <input 
                type="text" 
                id="code" 
                v-model="form.code" 
                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                required
              >
            </div>
            
            <div>
              <label for="type" class="block text-sm font-medium text-gray-700">Type de remise</label>
              <select 
                id="type" 
                v-model="form.type" 
                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                required
              >
                <option value="percentage">Pourcentage (%)</option>
                <option value="fixed">Montant fixe (€)</option>
              </select>
            </div>
          </div>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label for="value" class="block text-sm font-medium text-gray-700">
                Valeur ({{ form.type === 'percentage' ? '%' : '€' }})
              </label>
              <input 
                type="number" 
                id="value" 
                v-model="form.value" 
                step="0.01" 
                min="0"
                :max="form.type === 'percentage' ? 100 : null"
                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                required
              >
            </div>
            
            <div>
              <label for="min_purchase" class="block text-sm font-medium text-gray-700">Montant minimum d'achat (€)</label>
              <input 
                type="number" 
                id="min_purchase" 
                v-model="form.min_purchase" 
                step="0.01"
                min="0"
                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
              >
            </div>
          </div>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label for="start_date" class="block text-sm font-medium text-gray-700">Date de début</label>
              <input 
                type="date" 
                id="start_date" 
                v-model="form.start_date" 
                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
              >
            </div>
            
            <div>
              <label for="end_date" class="block text-sm font-medium text-gray-700">Date de fin</label>
              <input 
                type="date" 
                id="end_date" 
                v-model="form.end_date" 
                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
              >
            </div>
          </div>
          
          <div>
            <label for="max_uses" class="block text-sm font-medium text-gray-700">Nombre maximum d'utilisations</label>
            <input 
              type="number" 
              id="max_uses" 
              v-model="form.max_uses" 
              min="0"
              class="mt-1 block w-full md:w-1/3 border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
            >
            <p class="mt-1 text-sm text-gray-500">Laissez vide pour un nombre illimité d'utilisations</p>
          </div>
          
          <div>
            <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
            <textarea 
              id="description" 
              v-model="form.description" 
              rows="3" 
              class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
            ></textarea>
          </div>
          
          <div class="flex items-center">
            <input 
              type="checkbox" 
              id="is_active" 
              v-model="form.is_active" 
              class="h-4 w-4 text-primary focus:ring-primary border-gray-300 rounded"
            >
            <label for="is_active" class="ml-2 block text-sm text-gray-900">
              Code promo actif
            </label>
          </div>
        </div>
        
        <div class="mt-6 flex items-center space-x-3">
          <button 
            type="submit" 
            class="bg-primary text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-opacity-90 focus:outline-none focus:ring-2 focus:ring-primary"
          >
            {{ editingPromoCode ? 'Mettre à jour' : 'Ajouter' }}
          </button>
          <button 
            type="button" 
            @click="cancelForm" 
            class="bg-gray-100 text-gray-700 px-4 py-2 rounded-md text-sm font-medium hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500"
          >
            Annuler
          </button>
        </div>
      </form>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import AdminLayout from '../Layouts/AdminLayout.vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
  promoCodes: {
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

// Form display control
const showAddForm = ref(false)
const editingPromoCode = ref(null)

// Form data
const form = ref({
  code: '',
  type: 'percentage',
  value: '',
  min_purchase: '',
  max_uses: '',
  start_date: '',
  end_date: '',
  is_active: true,
  description: ''
})

// Notifications
const showNotification = ref(false)
const notificationMessage = ref('')
const notificationType = ref('success')

// Delete modal
const showDeleteModal = ref(false)
const promoCodeToDelete = ref(null)

// Computed properties
const filteredPromoCodes = computed(() => {
  let result = [...props.promoCodes]
  
  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    result = result.filter(promoCode => 
      promoCode.code.toLowerCase().includes(query) || 
      (promoCode.description && promoCode.description.toLowerCase().includes(query))
    )
  }
  
  return result
})

const stats = computed(() => {
  return {
    active: props.promoCodes.filter(p => p.is_active).length,
    inactive: props.promoCodes.filter(p => !p.is_active).length,
    totalUses: props.promoCodes.reduce((sum, p) => sum + p.used_count, 0)
  }
})

// Methods
const formatType = (type) => {
  return type === 'percentage' ? 'Pourcentage (%)' : 'Montant fixe (€)'
}

const formatValue = (value, type) => {
  if (type === 'percentage') {
    return value + '%'
  } else {
    return new Intl.NumberFormat('fr-FR', {
      style: 'currency',
      currency: 'EUR'
    }).format(value)
  }
}

const formatValidity = (startDate, endDate) => {
  if (!startDate && !endDate) {
    return 'Sans limite'
  }
  
  const formatDate = (date) => {
    if (!date) return ''
    return new Date(date).toLocaleDateString('fr-FR')
  }
  
  if (startDate && endDate) {
    return `Du ${formatDate(startDate)} au ${formatDate(endDate)}`
  } else if (startDate) {
    return `À partir du ${formatDate(startDate)}`
  } else {
    return `Jusqu'au ${formatDate(endDate)}`
  }
}

const editPromoCode = (promoCode) => {
  editingPromoCode.value = promoCode
  form.value = {
    code: promoCode.code,
    type: promoCode.type,
    value: promoCode.value,
    min_purchase: promoCode.min_purchase || '',
    max_uses: promoCode.max_uses || '',
    start_date: promoCode.start_date ? new Date(promoCode.start_date).toISOString().split('T')[0] : '',
    end_date: promoCode.end_date ? new Date(promoCode.end_date).toISOString().split('T')[0] : '',
    is_active: promoCode.is_active,
    description: promoCode.description || ''
  }
}

const deletePromoCode = (id) => {
  promoCodeToDelete.value = id
  showDeleteModal.value = true
}

const confirmDelete = () => {
  if (promoCodeToDelete.value) {
    router.delete(`/admin/promo-codes/${promoCodeToDelete.value}`, {
      onSuccess: () => {
        notificationMessage.value = 'Code promo supprimé avec succès'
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
  showDeleteModal.value = false
  promoCodeToDelete.value = null
}

const handleFormSubmit = () => {
  if (editingPromoCode.value) {
    router.put(`/admin/promo-codes/${editingPromoCode.value.id}`, form.value, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        notificationMessage.value = 'Code promo mis à jour avec succès'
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
  } else {
    router.post('/admin/promo-codes', form.value, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        notificationMessage.value = 'Code promo créé avec succès'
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
  
  cancelForm()
}

const cancelForm = () => {
  showAddForm.value = false
  editingPromoCode.value = null
  form.value = {
    code: '',
    type: 'percentage',
    value: '',
    min_purchase: '',
    max_uses: '',
    start_date: '',
    end_date: '',
    is_active: true,
    description: ''
  }
}
</script> 