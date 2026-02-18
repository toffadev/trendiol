<template>
  <AdminLayout>

    <!-- ── Toast Notification ───────────────────────────────────────── -->
    <transition name="fade">
      <div
        v-if="showNotification"
        :class="[
          'fixed top-4 right-4 z-50 flex items-center gap-2 px-5 py-3 rounded-lg shadow-lg text-white text-sm font-medium',
          notificationType === 'success' ? 'bg-green-500' : 'bg-red-500'
        ]"
      >
        <i :class="notificationType === 'success' ? 'fas fa-check-circle' : 'fas fa-times-circle'"></i>
        {{ notificationMessage }}
      </div>
    </transition>

    <!-- ── Modal suppression ────────────────────────────────────────── -->
    <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center">
      <div class="absolute inset-0 bg-gray-900 opacity-50" @click="showDeleteModal = false"></div>
      <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 p-6 z-10">
        <div class="flex items-start gap-4">
          <div class="flex-shrink-0 flex items-center justify-center h-11 w-11 rounded-full bg-red-100">
            <i class="fas fa-exclamation-triangle text-red-600 text-lg"></i>
          </div>
          <div>
            <h3 class="text-base font-semibold text-gray-900">Confirmer la suppression</h3>
            <p class="mt-1 text-sm text-gray-500">
              Êtes-vous sûr de vouloir supprimer
              <span class="font-medium text-gray-800">« {{ categoryToDeleteName }} »</span> ?
              <span v-if="categoryToDeleteHasChildren" class="block mt-1 font-semibold text-red-600">
                ⚠️ Ses sous-catégories seront également supprimées.
              </span>
              <span class="block mt-1">Cette action est irréversible.</span>
            </p>
          </div>
        </div>
        <div class="mt-5 flex justify-end gap-3">
          <button @click="showDeleteModal = false"
            class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">
            Annuler
          </button>
          <button @click="confirmDelete"
            class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700">
            Supprimer
          </button>
        </div>
      </div>
    </div>

    <!-- ── Barre d'actions ──────────────────────────────────────────── -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
      <div class="relative w-full md:w-72">
        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
        <input
          type="text"
          v-model="searchQuery"
          placeholder="Rechercher une catégorie..."
          class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-primary focus:border-primary"
        >
      </div>
      <button
        @click="openAddForm()"
        class="flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-md text-sm font-medium hover:bg-opacity-90"
      >
        <i class="fas fa-plus"></i>
        Ajouter une catégorie
      </button>
    </div>

    <!-- ── Stats ────────────────────────────────────────────────────── -->
    <div class="mb-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div class="bg-white rounded-lg shadow p-5 flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Total</p>
          <p class="text-2xl font-bold text-gray-800 mt-1">{{ stats.total }}</p>
        </div>
        <div class="p-3 rounded-full bg-gray-100 text-gray-500">
          <i class="fas fa-tags text-xl"></i>
        </div>
      </div>
      <div class="bg-white rounded-lg shadow p-5 flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Actives</p>
          <p class="text-2xl font-bold text-green-600 mt-1">{{ stats.active }}</p>
        </div>
        <div class="p-3 rounded-full bg-green-100 text-green-600">
          <i class="fas fa-check-circle text-xl"></i>
        </div>
      </div>
      <div class="bg-white rounded-lg shadow p-5 flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Inactives</p>
          <p class="text-2xl font-bold text-red-500 mt-1">{{ stats.inactive }}</p>
        </div>
        <div class="p-3 rounded-full bg-red-100 text-red-500">
          <i class="fas fa-times-circle text-xl"></i>
        </div>
      </div>
    </div>

    <!-- ── Tableau arbre groupé ─────────────────────────────────────── -->
    <div v-if="!showForm" class="bg-white shadow-sm rounded-lg overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-16">Image</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nom</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">Slug</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">

          <template v-if="filteredTree.length > 0">
            <template v-for="root in filteredTree" :key="root.id">

              <!-- ── Ligne racine (niveau 0) ──────────────────────── -->
              <tr class="bg-white hover:bg-gray-50 transition-colors">
                <td class="px-6 py-3">
                  <img
                    :src="root.image || 'https://via.placeholder.com/40x40?text=?'"
                    alt=""
                    class="h-10 w-10 rounded-lg object-cover border border-gray-100"
                  >
                </td>
                <td class="px-6 py-3">
                  <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold text-gray-900">{{ root.name }}</span>
                    <span v-if="root.children_count > 0"
                      class="text-xs bg-blue-100 text-blue-700 rounded-full px-2 py-0.5 font-medium">
                      {{ root.children_count }} sous-cat.
                    </span>
                  </div>
                </td>
                <td class="px-6 py-3 hidden md:table-cell">
                  <span class="text-xs text-gray-400 font-mono">{{ root.slug }}</span>
                </td>
                <td class="px-6 py-3">
                  <span :class="root.is_active
                    ? 'bg-green-100 text-green-700'
                    : 'bg-red-100 text-red-600'"
                    class="px-2 py-0.5 rounded-full text-xs font-semibold">
                    {{ root.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </td>
                <td class="px-6 py-3 text-right">
                  <button @click="openEditForm(root)" class="text-primary hover:text-opacity-70 mr-3" title="Modifier">
                    <i class="fas fa-edit"></i>
                  </button>
                  <button @click="askDelete(root)" class="text-red-500 hover:text-red-700" title="Supprimer">
                    <i class="fas fa-trash"></i>
                  </button>
                </td>
              </tr>

              <!-- ── Lignes enfants (niveau 1) ─────────────────────── -->
              <template v-for="child in root.children_with_children" :key="child.id">
                <tr class="bg-gray-50 hover:bg-gray-100 transition-colors border-l-4 border-l-blue-200">
                  <td class="px-6 py-2 pl-10">
                    <img
                      :src="child.image || 'https://via.placeholder.com/32x32?text=?'"
                      alt=""
                      class="h-8 w-8 rounded-md object-cover border border-gray-200"
                    >
                  </td>
                  <td class="px-6 py-2 pl-10">
                    <div class="flex items-center gap-2">
                      <i class="fas fa-angle-right text-gray-300 text-xs"></i>
                      <span class="text-sm text-gray-700 font-medium">{{ child.name }}</span>
                      <span v-if="child.children_count > 0"
                        class="text-xs bg-indigo-100 text-indigo-600 rounded-full px-2 py-0.5 font-medium">
                        {{ child.children_count }} sous-cat.
                      </span>
                    </div>
                  </td>
                  <td class="px-6 py-2 pl-10 hidden md:table-cell">
                    <span class="text-xs text-gray-400 font-mono">{{ child.slug }}</span>
                  </td>
                  <td class="px-6 py-2">
                    <span :class="child.is_active
                      ? 'bg-green-100 text-green-700'
                      : 'bg-red-100 text-red-600'"
                      class="px-2 py-0.5 rounded-full text-xs font-semibold">
                      {{ child.is_active ? 'Active' : 'Inactive' }}
                    </span>
                  </td>
                  <td class="px-6 py-2 text-right">
                    <button @click="openEditForm(child)" class="text-primary hover:text-opacity-70 mr-3" title="Modifier">
                      <i class="fas fa-edit"></i>
                    </button>
                    <button @click="askDelete(child)" class="text-red-500 hover:text-red-700" title="Supprimer">
                      <i class="fas fa-trash"></i>
                    </button>
                  </td>
                </tr>

                <!-- ── Lignes petits-enfants (niveau 2) ────────────── -->
                <tr
                  v-for="grandChild in child.children"
                  :key="grandChild.id"
                  class="bg-gray-100 hover:bg-gray-200 transition-colors border-l-4 border-l-indigo-200"
                >
                  <td class="px-6 py-2 pl-16">
                    <img
                      :src="grandChild.image || 'https://via.placeholder.com/28x28?text=?'"
                      alt=""
                      class="h-7 w-7 rounded object-cover border border-gray-200"
                    >
                  </td>
                  <td class="px-6 py-2 pl-16">
                    <div class="flex items-center gap-2">
                      <i class="fas fa-angle-double-right text-gray-300 text-xs"></i>
                      <span class="text-sm text-gray-600">{{ grandChild.name }}</span>
                    </div>
                  </td>
                  <td class="px-6 py-2 pl-16 hidden md:table-cell">
                    <span class="text-xs text-gray-400 font-mono">{{ grandChild.slug }}</span>
                  </td>
                  <td class="px-6 py-2">
                    <span :class="grandChild.is_active
                      ? 'bg-green-100 text-green-700'
                      : 'bg-red-100 text-red-600'"
                      class="px-2 py-0.5 rounded-full text-xs font-semibold">
                      {{ grandChild.is_active ? 'Active' : 'Inactive' }}
                    </span>
                  </td>
                  <td class="px-6 py-2 text-right">
                    <button @click="openEditForm(grandChild)" class="text-primary hover:text-opacity-70 mr-3" title="Modifier">
                      <i class="fas fa-edit"></i>
                    </button>
                    <button @click="askDelete(grandChild)" class="text-red-500 hover:text-red-700" title="Supprimer">
                      <i class="fas fa-trash"></i>
                    </button>
                  </td>
                </tr>

              </template>
            </template>
          </template>

          <!-- Aucun résultat -->
          <tr v-else>
            <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-400">
              <i class="fas fa-inbox text-3xl mb-3 block"></i>
              Aucune catégorie trouvée.
            </td>
          </tr>

        </tbody>
      </table>
    </div>

    <!-- ── Formulaire Ajout / Modification ──────────────────────────── -->
    <div v-if="showForm" class="bg-white shadow-sm rounded-xl p-6">
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-lg font-semibold text-gray-900">
          {{ editingCategory ? 'Modifier la catégorie' : 'Ajouter une catégorie' }}
        </h2>
        <button @click="cancelForm" class="text-gray-400 hover:text-gray-600">
          <i class="fas fa-times text-xl"></i>
        </button>
      </div>

      <form @submit.prevent="handleFormSubmit" class="space-y-5">

        <!-- Nom -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            Nom <span class="text-red-500">*</span>
          </label>
          <input
            type="text"
            v-model="form.name"
            required
            placeholder="Ex : Vêtements Femme"
            class="w-full border border-gray-300 rounded-md py-2 px-3 text-sm focus:outline-none focus:ring-primary focus:border-primary"
          >
        </div>

        <!-- Catégorie parente -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            Catégorie parente
            <span class="text-gray-400 font-normal text-xs ml-1">(laisser vide = catégorie racine)</span>
          </label>
          <select
            v-model="form.parent_id"
            class="w-full border border-gray-300 rounded-md py-2 px-3 text-sm bg-white focus:outline-none focus:ring-primary focus:border-primary"
          >
            <option :value="null">— Aucune (catégorie racine) —</option>

            <!-- Groupement : racines puis leurs enfants avec indentation -->
            <template v-for="option in groupedParentOptions" :key="option.id">
              <!-- Racine -->
              <option
                v-if="!option.parent_id"
                :value="option.id"
                :disabled="editingCategory && option.id === editingCategory.id"
                class="font-semibold"
              >
                📁 {{ option.name }}
              </option>
              <!-- Enfant direct -->
              <option
                v-else
                :value="option.id"
                :disabled="editingCategory && option.id === editingCategory.id"
              >
                &nbsp;&nbsp;&nbsp;&nbsp;↳ {{ option.name }}
              </option>
            </template>
          </select>
        </div>

        <!-- Image -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            Image
            <span v-if="!form.parent_id" class="text-red-500">*</span>
            <span v-else class="text-gray-400 font-normal text-xs ml-1">(optionnelle pour les sous-catégories)</span>
          </label>
          <div class="flex items-center gap-4">
            <!-- Aperçu -->
            <div class="flex-shrink-0">
              <img
                v-if="imagePreview"
                :src="imagePreview"
                alt="Aperçu"
                class="h-20 w-20 object-cover rounded-lg border border-gray-200"
              >
              <div v-else class="h-20 w-20 rounded-lg bg-gray-100 flex items-center justify-center border border-dashed border-gray-300">
                <i class="fas fa-image text-gray-300 text-2xl"></i>
              </div>
            </div>
            <!-- Bouton upload -->
            <div>
              <input
                type="file"
                ref="imageInput"
                @change="handleImageChange"
                accept="image/jpeg,image/png,image/gif,image/webp"
                class="hidden"
              >
              <button
                type="button"
                @click="$refs.imageInput.click()"
                class="flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50"
              >
                <i class="fas fa-upload text-xs"></i>
                {{ imagePreview ? "Changer l'image" : "Choisir une image" }}
              </button>
              <p v-if="form.imageFile" class="mt-1 text-xs text-gray-500 truncate max-w-xs">
                {{ form.imageFile.name }}
              </p>
            </div>
          </div>
        </div>

        <!-- Statut -->
        <div class="flex items-center gap-3">
          <button
            type="button"
            @click="form.is_active = !form.is_active"
            :class="form.is_active ? 'bg-primary' : 'bg-gray-300'"
            class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full transition-colors duration-200 ease-in-out"
          >
            <span
              :class="form.is_active ? 'translate-x-5' : 'translate-x-0.5'"
              class="inline-block h-5 w-5 mt-0.5 transform rounded-full bg-white shadow transition duration-200 ease-in-out"
            ></span>
          </button>
          <label class="text-sm text-gray-700">
            Catégorie <span :class="form.is_active ? 'text-green-600 font-semibold' : 'text-gray-500'">
              {{ form.is_active ? 'active' : 'inactive' }}
            </span>
          </label>
        </div>

        <!-- Boutons -->
        <div class="flex gap-3 pt-2">
          <button
            type="submit"
            class="px-5 py-2 bg-primary text-white rounded-md text-sm font-medium hover:bg-opacity-90"
          >
            {{ editingCategory ? 'Mettre à jour' : 'Ajouter' }}
          </button>
          <button
            type="button"
            @click="cancelForm"
            class="px-5 py-2 bg-gray-100 text-gray-700 rounded-md text-sm font-medium hover:bg-gray-200"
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

// ── Props ──────────────────────────────────────────────────────────────────
const props = defineProps({
  tree: {           // Arbre complet : racines → enfants → petits-enfants
    type: Array,
    required: true,
  },
  parentOptions: {  // Liste plate pour le select (niveau 0 + niveau 1 uniquement)
    type: Array,
    required: true,
  },
  flash: {
    type: Object,
    default: () => ({}),
  },
})

// ── État UI ────────────────────────────────────────────────────────────────
const searchQuery     = ref('')
const showForm        = ref(false)
const editingCategory = ref(null)
const imagePreview    = ref(null)

// ── Formulaire ─────────────────────────────────────────────────────────────
const form = ref({
  name:      '',
  parent_id: null,
  is_active: true,
  imageFile: null,   // Fichier File object
  imageUrl:  null,   // URL existante (mode édition)
})

// ── Notifications ──────────────────────────────────────────────────────────
const showNotification    = ref(false)
const notificationMessage = ref('')
const notificationType    = ref('success')

// ── Suppression ────────────────────────────────────────────────────────────
const showDeleteModal             = ref(false)
const categoryToDelete            = ref(null)
const categoryToDeleteName        = ref('')
const categoryToDeleteHasChildren = ref(false)

// ── Computed ───────────────────────────────────────────────────────────────

/**
 * Version aplatie de l'arbre pour la recherche.
 * On travaille toujours sur l'arbre pour l'affichage,
 * mais on filtre les racines qui matchent OU qui ont des enfants/petits-enfants qui matchent.
 */
const filteredTree = computed(() => {
  if (!searchQuery.value.trim()) return props.tree

  const q = searchQuery.value.toLowerCase()

  return props.tree
    .map(root => {
      const rootMatch = root.name.toLowerCase().includes(q) || root.slug.toLowerCase().includes(q)

      const filteredChildren = (root.children_with_children || [])
        .map(child => {
          const childMatch = child.name.toLowerCase().includes(q) || child.slug.toLowerCase().includes(q)

          const filteredGrandChildren = (child.children || []).filter(
            gc => gc.name.toLowerCase().includes(q) || gc.slug.toLowerCase().includes(q)
          )

          if (childMatch || filteredGrandChildren.length > 0) {
            return { ...child, children: filteredGrandChildren.length > 0 ? filteredGrandChildren : child.children }
          }
          return null
        })
        .filter(Boolean)

      if (rootMatch || filteredChildren.length > 0) {
        return { ...root, children_with_children: filteredChildren.length > 0 ? filteredChildren : root.children_with_children }
      }
      return null
    })
    .filter(Boolean)
})

/**
 * Options du select "parent" groupées et ordonnées :
 * racines en premier, puis leurs enfants indentés.
 */
const groupedParentOptions = computed(() => {
  const result = []
  props.parentOptions.forEach(opt => {
    if (!opt.parent_id) {
      result.push(opt)
      // Ajouter les enfants de ce parent directement après
      props.parentOptions
        .filter(child => child.parent_id === opt.id)
        .forEach(child => result.push(child))
    }
  })
  return result
})

/**
 * Stats calculées depuis l'arbre (on aplatit pour compter).
 */
const stats = computed(() => {
  const flat = flattenTree(props.tree)
  return {
    total:    flat.length,
    active:   flat.filter(c => c.is_active).length,
    inactive: flat.filter(c => !c.is_active).length,
  }
})

// ── Helpers ────────────────────────────────────────────────────────────────

/**
 * Aplatit l'arbre en liste pour les stats.
 */
function flattenTree(nodes) {
  const result = []
  nodes.forEach(node => {
    result.push(node)
    if (node.children_with_children?.length) {
      node.children_with_children.forEach(child => {
        result.push(child)
        if (child.children?.length) {
          child.children.forEach(gc => result.push(gc))
        }
      })
    }
  })
  return result
}

// ── Méthodes formulaire ────────────────────────────────────────────────────

const openAddForm = () => {
  editingCategory.value = null
  form.value = { name: '', parent_id: null, is_active: true, imageFile: null, imageUrl: null }
  imagePreview.value = null
  showForm.value = true
}

const openEditForm = (category) => {
  editingCategory.value = category
  form.value = {
    name:      category.name,
    parent_id: category.parent_id ?? null,
    is_active: category.is_active,
    imageFile: null,
    imageUrl:  category.image,
  }
  imagePreview.value = category.image
  showForm.value = true
}

const cancelForm = () => {
  showForm.value        = false
  editingCategory.value = null
  imagePreview.value    = null
  form.value = { name: '', parent_id: null, is_active: true, imageFile: null, imageUrl: null }
}

const handleImageChange = (e) => {
  const file = e.target.files[0]
  if (file) {
    form.value.imageFile  = file
    imagePreview.value    = URL.createObjectURL(file)
  }
}

const handleFormSubmit = () => {
  const fd = new FormData()
  fd.append('name',      form.value.name)
  fd.append('is_active', form.value.is_active ? '1' : '0')
  fd.append('parent_id', form.value.parent_id ?? '')

  if (form.value.imageFile instanceof File) {
    fd.append('image', form.value.imageFile)
  }

  if (editingCategory.value) {
    fd.append('_method', 'PUT')
    router.post(`/admin/categories/${editingCategory.value.id}`, fd, {
      preserveScroll: true,
      onSuccess: () => { cancelForm(); showToast('Catégorie mise à jour avec succès.') },
      onError:   (e) => showToast(Object.values(e)[0], 'error'),
    })
  } else {
    router.post('/admin/categories', fd, {
      preserveScroll: true,
      onSuccess: () => { cancelForm(); showToast('Catégorie créée avec succès.') },
      onError:   (e) => showToast(Object.values(e)[0], 'error'),
    })
  }
}

// ── Méthodes suppression ───────────────────────────────────────────────────

const askDelete = (category) => {
  categoryToDelete.value            = category.id
  categoryToDeleteName.value        = category.name
  categoryToDeleteHasChildren.value = (category.children_count ?? 0) > 0 || (category.children?.length ?? 0) > 0
  showDeleteModal.value             = true
}

const confirmDelete = () => {
  router.delete(`/admin/categories/${categoryToDelete.value}`, {
    onSuccess: () => showToast('Catégorie supprimée avec succès.'),
    onError:   (e) => showToast(Object.values(e)[0], 'error'),
  })
  showDeleteModal.value  = false
  categoryToDelete.value = null
}

// ── Toast ──────────────────────────────────────────────────────────────────

const showToast = (message, type = 'success') => {
  notificationMessage.value = message
  notificationType.value    = type
  showNotification.value    = true
  setTimeout(() => { showNotification.value = false }, 3000)
}
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.3s ease; }
.fade-enter-from, .fade-leave-to       { opacity: 0; }
</style>