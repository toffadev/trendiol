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
              <span class="font-medium text-gray-800">« {{ productToDeleteName }} »</span> ?
              <span class="block mt-1">Ses images seront également supprimées. Cette action est irréversible.</span>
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
          placeholder="Rechercher un produit..."
          class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-primary focus:border-primary"
        >
      </div>

      <div class="flex items-center gap-3">
        <div class="relative" ref="filterRef">
          <button
            @click="showFilters = !showFilters"
            class="flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50"
          >
            <i class="fas fa-filter text-xs"></i>
            Filtrer
            <span v-if="filters.categoryIds.length > 0"
              class="ml-1 bg-primary text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">
              {{ filters.categoryIds.length }}
            </span>
            <i class="fas text-xs" :class="showFilters ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
          </button>

          <div v-if="showFilters"
            class="absolute right-0 mt-2 w-72 bg-white rounded-xl shadow-xl ring-1 ring-gray-200 z-20 p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase mb-3">Filtrer par catégorie</p>
            <div v-for="root in filterCategories" :key="root.id" class="mb-3">
              <p class="text-xs font-bold text-gray-700 uppercase tracking-wide mb-1">{{ root.name }}</p>
              <template v-for="child in root.children" :key="child.id">
                <label class="flex items-center gap-2 py-1 pl-2 cursor-pointer hover:bg-gray-50 rounded">
                  <input type="checkbox" :value="child.id" v-model="filters.categoryIds"
                    class="rounded border-gray-300 text-primary focus:ring-primary h-4 w-4">
                  <span class="text-sm text-gray-700">{{ child.name }}</span>
                </label>
                <label v-for="gc in child.children" :key="gc.id"
                  class="flex items-center gap-2 py-1 pl-6 cursor-pointer hover:bg-gray-50 rounded">
                  <input type="checkbox" :value="gc.id" v-model="filters.categoryIds"
                    class="rounded border-gray-300 text-primary focus:ring-primary h-4 w-4">
                  <span class="text-sm text-gray-500">↳ {{ gc.name }}</span>
                </label>
              </template>
            </div>

            <div class="border-t border-gray-100 pt-3 mt-2">
              <p class="text-xs font-semibold text-gray-500 uppercase mb-2">Statut</p>
              <div class="flex gap-2">
                <button @click="filters.status = ''"
                  :class="filters.status === '' ? 'bg-primary text-white' : 'bg-gray-100 text-gray-600'"
                  class="px-3 py-1 rounded-full text-xs font-medium">Tous</button>
                <button @click="filters.status = 'active'"
                  :class="filters.status === 'active' ? 'bg-green-500 text-white' : 'bg-gray-100 text-gray-600'"
                  class="px-3 py-1 rounded-full text-xs font-medium">Actifs</button>
                <button @click="filters.status = 'inactive'"
                  :class="filters.status === 'inactive' ? 'bg-red-500 text-white' : 'bg-gray-100 text-gray-600'"
                  class="px-3 py-1 rounded-full text-xs font-medium">Inactifs</button>
              </div>
            </div>

            <button v-if="filters.categoryIds.length > 0 || filters.status !== ''"
              @click="resetFilters"
              class="mt-3 w-full text-xs text-gray-400 hover:text-red-500 text-center py-1">
              <i class="fas fa-times mr-1"></i> Réinitialiser les filtres
            </button>
          </div>
        </div>

        <button
          @click="openAddForm"
          class="flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-md text-sm font-medium hover:bg-opacity-90"
        >
          <i class="fas fa-plus"></i>
          Ajouter un produit
        </button>
      </div>
    </div>

    <!-- ── Stats ────────────────────────────────────────────────────── -->
    <div class="mb-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div class="bg-white rounded-lg shadow p-5 flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">En stock</p>
          <p class="text-2xl font-bold text-green-600 mt-1">{{ stats.inStock }}</p>
        </div>
        <div class="p-3 rounded-full bg-green-100 text-green-600">
          <i class="fas fa-box-open text-xl"></i>
        </div>
      </div>
      <div class="bg-white rounded-lg shadow p-5 flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Rupture de stock</p>
          <p class="text-2xl font-bold text-red-500 mt-1">{{ stats.outOfStock }}</p>
        </div>
        <div class="p-3 rounded-full bg-red-100 text-red-500">
          <i class="fas fa-exclamation-circle text-xl"></i>
        </div>
      </div>
      <div class="bg-white rounded-lg shadow p-5 flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Mis en avant</p>
          <p class="text-2xl font-bold text-yellow-500 mt-1">{{ stats.featured }}</p>
        </div>
        <div class="p-3 rounded-full bg-yellow-100 text-yellow-500">
          <i class="fas fa-star text-xl"></i>
        </div>
      </div>
    </div>

    <!-- ── Tableau produits ─────────────────────────────────────────── -->
    <div v-if="!showForm" class="bg-white shadow-sm rounded-lg overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-16">Image</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nom / SKU</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">Catégorie</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Prix</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden sm:table-cell">Stock</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="product in filteredProducts" :key="product.id" class="hover:bg-gray-50 transition-colors">
            <td class="px-6 py-3">
              <img :src="mainImage(product)" :alt="product.name"
                class="h-11 w-11 rounded-lg object-cover border border-gray-100">
            </td>
            <td class="px-6 py-3">
              <div class="text-sm font-medium text-gray-900">{{ product.name }}</div>
              <div class="text-xs text-gray-400 font-mono mt-0.5">{{ product.sku }}</div>
              <span v-if="product.is_featured" class="inline-flex items-center gap-1 text-xs text-yellow-600 mt-0.5">
                <i class="fas fa-star text-xs"></i> En avant
              </span>
              <!-- ── Indicateur tailles ── -->
              <span v-if="product.sizes && product.sizes.length > 0"
                class="inline-flex items-center gap-1 text-xs text-blue-500 mt-0.5 ml-2">
                <i class="fas fa-ruler-horizontal text-xs"></i>
                {{ product.sizes.length }} taille(s)
              </span>
            </td>
            <td class="px-6 py-3 hidden md:table-cell">
              <div class="text-xs text-gray-500">
                <span v-if="product.category?.parent?.parent" class="text-gray-400">
                  {{ product.category.parent.parent.name }} &rsaquo;
                </span>
                <span v-if="product.category?.parent" class="text-gray-400">
                  {{ product.category.parent.name }} &rsaquo;
                </span>
                <span class="text-gray-700 font-medium">{{ product.category?.name }}</span>
              </div>
            </td>
            <td class="px-6 py-3">
              <div class="text-sm font-semibold text-gray-800">{{ formatPrice(product.price) }}</div>
            </td>
            <td class="px-6 py-3 hidden sm:table-cell">
              <span :class="[
                'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium',
                product.stock_quantity === 0
                  ? 'bg-red-100 text-red-700'
                  : product.stock_quantity <= 5
                    ? 'bg-orange-100 text-orange-700'
                    : 'bg-green-100 text-green-700'
              ]">
                {{ product.stock_quantity === 0 ? 'Rupture' : product.stock_quantity + ' unités' }}
              </span>
            </td>
            <td class="px-6 py-3">
              <span :class="product.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'"
                class="px-2 py-0.5 rounded-full text-xs font-semibold">
                {{ product.is_active ? 'Actif' : 'Inactif' }}
              </span>
            </td>
            <td class="px-6 py-3 text-right">
              <button @click="openEditForm(product)" class="text-primary hover:text-opacity-70 mr-3" title="Modifier">
                <i class="fas fa-edit"></i>
              </button>
              <button @click="askDelete(product)" class="text-red-500 hover:text-red-700" title="Supprimer">
                <i class="fas fa-trash"></i>
              </button>
            </td>
          </tr>

          <tr v-if="filteredProducts.length === 0">
            <td colspan="7" class="px-6 py-12 text-center text-sm text-gray-400">
              <i class="fas fa-box-open text-3xl mb-3 block"></i>
              Aucun produit trouvé.
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- ── Formulaire Ajout / Modification ──────────────────────────── -->
    <div v-if="showForm" class="bg-white shadow-sm rounded-xl p-6">
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-lg font-semibold text-gray-900">
          {{ editingProduct ? 'Modifier le produit' : 'Ajouter un produit' }}
        </h2>
        <button @click="cancelForm" class="text-gray-400 hover:text-gray-600">
          <i class="fas fa-times text-xl"></i>
        </button>
      </div>

      <form @submit.prevent="handleFormSubmit" class="space-y-6">

        <!-- Nom + Catégorie -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
              Nom <span class="text-red-500">*</span>
            </label>
            <input type="text" v-model="form.name" required placeholder="Ex : Robe midi fleurie"
              class="w-full border border-gray-300 rounded-md py-2 px-3 text-sm focus:outline-none focus:ring-primary focus:border-primary">
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
              Catégorie <span class="text-red-500">*</span>
            </label>
            <select v-model="form.category_id" required
              class="w-full border border-gray-300 rounded-md py-2 px-3 text-sm bg-white focus:outline-none focus:ring-primary focus:border-primary">
              <option value="">— Sélectionner une catégorie —</option>
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.path }}</option>
            </select>
          </div>
        </div>

        <!-- Description -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            Description <span class="text-red-500">*</span>
          </label>
          <textarea v-model="form.description" required rows="3" placeholder="Décrivez le produit..."
            class="w-full border border-gray-300 rounded-md py-2 px-3 text-sm focus:outline-none focus:ring-primary focus:border-primary resize-none"></textarea>
        </div>

        <!-- Prix + Stock + SKU -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
              Prix <span class="text-red-500">*</span>
            </label>
            <div class="relative">
              <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">€</span>
              <input type="number" v-model="form.price" required step="0.01" min="0" placeholder="0.00"
                class="w-full pl-8 border border-gray-300 rounded-md py-2 px-3 text-sm focus:outline-none focus:ring-primary focus:border-primary">
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
              Stock global <span class="text-red-500">*</span>
              <span class="text-gray-400 font-normal text-xs ml-1">(ignoré si tailles définies)</span>
            </label>
            <input type="number" v-model="form.stock_quantity" required min="0" placeholder="0"
              class="w-full border border-gray-300 rounded-md py-2 px-3 text-sm focus:outline-none focus:ring-primary focus:border-primary">
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
              SKU <span class="text-red-500">*</span>
            </label>
            <input type="text" v-model="form.sku" required placeholder="Ex : ROB-MID-001"
              class="w-full border border-gray-300 rounded-md py-2 px-3 text-sm focus:outline-none focus:ring-primary focus:border-primary font-mono">
          </div>
        </div>

        <!-- ── Section Tailles ─────────────────────────────────────────── -->
        <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
          <div class="flex items-center justify-between mb-3">
            <label class="block text-sm font-medium text-gray-700">
              Tailles disponibles
              <span class="text-gray-400 font-normal text-xs ml-1">
                (optionnel — si renseignées, le stock global sera ignoré)
              </span>
            </label>
            <button type="button" @click="addSize"
              class="flex items-center gap-1 text-xs text-primary hover:underline font-medium">
              <i class="fas fa-plus text-xs"></i>
              Ajouter une taille
            </button>
          </div>

          <!-- Gabarits rapides -->
          <div class="flex flex-wrap gap-2 mb-4">
            <span class="text-xs text-gray-500 self-center">Gabarit :</span>
            <button type="button" @click="applyTemplate('tops')"
              class="px-2 py-1 text-xs bg-white border border-gray-300 hover:bg-gray-100 rounded-md text-gray-600 font-medium transition-colors">
              <i class="fas fa-tshirt mr-1 text-xs"></i>Hauts (XS→XXXL)
            </button>
            <button type="button" @click="applyTemplate('bottoms')"
              class="px-2 py-1 text-xs bg-white border border-gray-300 hover:bg-gray-100 rounded-md text-gray-600 font-medium transition-colors">
              <i class="fas fa-ruler mr-1 text-xs"></i>Pantalons (28→40)
            </button>
            <button type="button" @click="applyTemplate('dresses')"
              class="px-2 py-1 text-xs bg-white border border-gray-300 hover:bg-gray-100 rounded-md text-gray-600 font-medium transition-colors">
              <i class="fas fa-female mr-1 text-xs"></i>Robes (34→46)
            </button>
            <button type="button" @click="applyTemplate('shoes')"
              class="px-2 py-1 text-xs bg-white border border-gray-300 hover:bg-gray-100 rounded-md text-gray-600 font-medium transition-colors">
              <i class="fas fa-shoe-prints mr-1 text-xs"></i>Chaussures (36→45)
            </button>
            <button v-if="form.sizes.length > 0" type="button" @click="form.sizes = []"
              class="px-2 py-1 text-xs bg-red-50 border border-red-200 hover:bg-red-100 rounded-md text-red-500 font-medium transition-colors">
              <i class="fas fa-times mr-1"></i>Effacer tout
            </button>
          </div>

          <!-- En-tête colonnes -->
          <div v-if="form.sizes.length > 0" class="flex items-center gap-3 px-2 mb-1">
            <span class="w-28 text-xs font-semibold text-gray-500 uppercase">Taille</span>
            <span class="flex-1 text-xs font-semibold text-gray-500 uppercase">Stock</span>
            <span class="text-xs font-semibold text-gray-500 uppercase w-16 text-center">État</span>
            <span class="w-6"></span>
          </div>

          <!-- Liste des tailles -->
          <div class="space-y-2">
            <div v-for="(sizeRow, index) in form.sizes" :key="index"
              class="flex items-center gap-3 p-2 bg-white border border-gray-200 rounded-lg">
              <input
                type="text"
                v-model="sizeRow.size"
                placeholder="Ex : M, 38…"
                class="w-28 border border-gray-300 rounded-md py-1.5 px-2 text-sm focus:outline-none focus:border-primary font-mono"
              />
              <div class="flex items-center gap-2 flex-1">
                <input
                  type="number"
                  v-model.number="sizeRow.stock_quantity"
                  min="0"
                  placeholder="0"
                  class="w-24 border border-gray-300 rounded-md py-1.5 px-2 text-sm focus:outline-none focus:border-primary"
                />
                <span class="text-xs text-gray-400">unités</span>
              </div>
              <span :class="[
                'text-xs font-medium px-2 py-0.5 rounded-full w-16 text-center',
                sizeRow.stock_quantity === 0
                  ? 'bg-red-100 text-red-600'
                  : 'bg-green-100 text-green-600'
              ]">
                {{ sizeRow.stock_quantity === 0 ? 'Épuisé' : 'Dispo' }}
              </span>
              <button type="button" @click="removeSize(index)"
                class="text-gray-300 hover:text-red-500 transition-colors w-6 flex justify-center">
                <i class="fas fa-times"></i>
              </button>
            </div>
          </div>

          <!-- État vide -->
          <p v-if="form.sizes.length === 0" class="text-xs text-gray-400 italic py-2 text-center">
            <i class="fas fa-info-circle mr-1"></i>
            Aucune taille définie — le produit sera vendu sans sélection de taille.
          </p>

          <!-- Récap total stock par tailles -->
          <div v-if="form.sizes.length > 0"
            class="mt-3 pt-3 border-t border-gray-200 flex items-center justify-between text-xs text-gray-500">
            <span>{{ form.sizes.filter(s => s.stock_quantity > 0).length }} taille(s) disponible(s) sur {{ form.sizes.length }}</span>
            <span class="font-medium text-gray-700">
              Stock total : {{ form.sizes.reduce((sum, s) => sum + (s.stock_quantity || 0), 0) }} unités
            </span>
          </div>
        </div>
        <!-- ── Fin Section Tailles ──────────────────────────────────────── -->

        <!-- Images -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">
            Images
            <span v-if="!editingProduct" class="text-red-500">*</span>
            <span class="text-gray-400 font-normal text-xs ml-1">(la 1ère image sera l'image principale)</span>
          </label>

          <div v-if="newImagePreviews.length > 0" class="flex flex-wrap gap-2 mb-3">
            <div v-for="(preview, i) in newImagePreviews" :key="i" class="relative group">
              <img :src="preview" class="h-16 w-16 object-cover rounded-lg border border-gray-200">
              <div v-if="i === 0"
                class="absolute -top-1 -right-1 bg-primary text-white text-xs rounded-full h-4 w-4 flex items-center justify-center">★</div>
            </div>
          </div>

          <div v-if="editingProduct && form.existingImages.length > 0" class="mb-3">
            <p class="text-xs text-gray-500 mb-2">Images actuelles :</p>
            <div class="flex flex-wrap gap-2">
              <div v-for="img in form.existingImages" :key="img.id"
                :class="['relative group', form.deleteImages.includes(img.id) ? 'opacity-40' : '']">
                <img :src="img.image_path" class="h-16 w-16 object-cover rounded-lg border border-gray-200">
                <div v-if="img.is_main"
                  class="absolute -top-1 -right-1 bg-primary text-white text-xs rounded-full h-4 w-4 flex items-center justify-center">★</div>
                <button type="button" @click="toggleDeleteImage(img.id)"
                  :class="[
                    'absolute -top-1 -left-1 h-5 w-5 rounded-full text-xs font-bold flex items-center justify-center',
                    form.deleteImages.includes(img.id)
                      ? 'bg-green-500 text-white'
                      : 'bg-red-500 text-white opacity-0 group-hover:opacity-100'
                  ]"
                  :title="form.deleteImages.includes(img.id) ? 'Restaurer' : 'Supprimer'">
                  {{ form.deleteImages.includes(img.id) ? '↩' : '×' }}
                </button>
              </div>
            </div>
          </div>

          <div>
            <input type="file" ref="imageInput" @change="handleImageChange"
              accept="image/jpeg,image/png,image/gif,image/webp" multiple class="hidden">
            <button type="button" @click="$refs.imageInput.click()"
              class="flex items-center gap-2 px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
              <i class="fas fa-upload text-xs"></i>
              {{ form.newImages.length > 0 ? `${form.newImages.length} image(s) sélectionnée(s)` : 'Choisir des images' }}
            </button>
          </div>
        </div>

        <!-- Options -->
        <div class="flex items-center gap-8">
          <div class="flex items-center gap-3">
            <button type="button" @click="form.is_featured = !form.is_featured"
              :class="form.is_featured ? 'bg-yellow-400' : 'bg-gray-300'"
              class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full transition-colors duration-200">
              <span :class="form.is_featured ? 'translate-x-5' : 'translate-x-0.5'"
                class="inline-block h-5 w-5 mt-0.5 transform rounded-full bg-white shadow transition duration-200"></span>
            </button>
            <label class="text-sm text-gray-700">
              <i class="fas fa-star text-yellow-400 mr-1"></i>Mettre en avant
            </label>
          </div>
          <div class="flex items-center gap-3">
            <button type="button" @click="form.is_active = !form.is_active"
              :class="form.is_active ? 'bg-primary' : 'bg-gray-300'"
              class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full transition-colors duration-200">
              <span :class="form.is_active ? 'translate-x-5' : 'translate-x-0.5'"
                class="inline-block h-5 w-5 mt-0.5 transform rounded-full bg-white shadow transition duration-200"></span>
            </button>
            <label class="text-sm text-gray-700">
              Produit
              <span :class="form.is_active ? 'text-green-600 font-semibold' : 'text-gray-500'">
                {{ form.is_active ? 'actif' : 'inactif' }}
              </span>
            </label>
          </div>
        </div>

        <!-- Boutons -->
        <div class="flex gap-3 pt-2">
          <button type="submit"
            class="px-5 py-2 bg-primary text-white rounded-md text-sm font-medium hover:bg-opacity-90">
            {{ editingProduct ? 'Mettre à jour' : 'Ajouter' }}
          </button>
          <button type="button" @click="cancelForm"
            class="px-5 py-2 bg-gray-100 text-gray-700 rounded-md text-sm font-medium hover:bg-gray-200">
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
  products:         { type: Array,  required: true },
  categories:       { type: Array,  required: true },
  filterCategories: { type: Array,  required: true },
  flash:            { type: Object, default: () => ({}) },
})

// ── État UI ────────────────────────────────────────────────────────────────
const searchQuery    = ref('')
const showFilters    = ref(false)
const showForm       = ref(false)
const editingProduct = ref(null)

// ── Filtres ────────────────────────────────────────────────────────────────
const filters = ref({ categoryIds: [], status: '' })

// ── Formulaire ─────────────────────────────────────────────────────────────
const form = ref({
  category_id:    '',
  name:           '',
  description:    '',
  price:          '',
  stock_quantity: 0,
  sku:            '',
  is_featured:    false,
  is_active:      true,
  newImages:      [],
  existingImages: [],
  deleteImages:   [],
  sizes:          [], // ← AJOUTÉ
})

const newImagePreviews = ref([])

// ── Notifications ──────────────────────────────────────────────────────────
const showNotification    = ref(false)
const notificationMessage = ref('')
const notificationType    = ref('success')

// ── Suppression ────────────────────────────────────────────────────────────
const showDeleteModal     = ref(false)
const productToDelete     = ref(null)
const productToDeleteName = ref('')

// ── Computed ───────────────────────────────────────────────────────────────
const expandedFilterIds = computed(() => {
  if (filters.value.categoryIds.length === 0) return []
  const allIds = new Set(filters.value.categoryIds)
  props.filterCategories.forEach(root => {
    root.children?.forEach(child => {
      if (allIds.has(child.id)) {
        child.children?.forEach(gc => allIds.add(gc.id))
      }
    })
  })
  return [...allIds]
})

const filteredProducts = computed(() => {
  let result = [...props.products]
  if (searchQuery.value.trim()) {
    const q = searchQuery.value.toLowerCase()
    result = result.filter(p =>
      p.name.toLowerCase().includes(q) ||
      p.sku.toLowerCase().includes(q) ||
      p.category?.name.toLowerCase().includes(q)
    )
  }
  if (expandedFilterIds.value.length > 0) {
    result = result.filter(p => expandedFilterIds.value.includes(p.category_id))
  }
  if (filters.value.status === 'active')   result = result.filter(p => p.is_active)
  if (filters.value.status === 'inactive') result = result.filter(p => !p.is_active)
  return result
})

const stats = computed(() => ({
  inStock:    props.products.filter(p => p.stock_quantity > 0).length,
  outOfStock: props.products.filter(p => p.stock_quantity === 0).length,
  featured:   props.products.filter(p => p.is_featured).length,
}))

// ── Helpers ────────────────────────────────────────────────────────────────
const mainImage = (product) =>
  product.images?.find(img => img.is_main)?.image_path ||
  product.images?.[0]?.image_path ||
  'https://via.placeholder.com/44x44?text=?'

const formatPrice = (price) =>
  new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(price)

const resetFilters = () => { filters.value = { categoryIds: [], status: '' } }

// ── Formulaire ─────────────────────────────────────────────────────────────
const openAddForm = () => {
  editingProduct.value = null
  form.value = {
    category_id: '', name: '', description: '', price: '',
    stock_quantity: 0, sku: '', is_featured: false, is_active: true,
    newImages: [], existingImages: [], deleteImages: [],
    sizes: [], // ← AJOUTÉ
  }
  newImagePreviews.value = []
  showForm.value = true
}

const openEditForm = (product) => {
  editingProduct.value = product
  form.value = {
    category_id:    product.category_id,
    name:           product.name,
    description:    product.description,
    price:          product.price,
    stock_quantity: product.stock_quantity,
    sku:            product.sku,
    is_featured:    product.is_featured,
    is_active:      product.is_active,
    newImages:      [],
    existingImages: product.images || [],
    deleteImages:   [],
    // ← Charger les tailles existantes
    sizes: (product.sizes || []).map(s => ({
      size:           s.size,
      stock_quantity: s.stock_quantity,
    })),
  }
  newImagePreviews.value = []
  showForm.value = true
}

const cancelForm = () => {
  showForm.value       = false
  editingProduct.value = null
  newImagePreviews.value = []
}

const handleImageChange = (e) => {
  const files = Array.from(e.target.files)
  if (files.length > 0) {
    form.value.newImages   = files
    newImagePreviews.value = files.map(f => URL.createObjectURL(f))
  }
}

const toggleDeleteImage = (id) => {
  const idx = form.value.deleteImages.indexOf(id)
  if (idx === -1) form.value.deleteImages.push(id)
  else form.value.deleteImages.splice(idx, 1)
}

// ── Gestion des tailles ────────────────────────────────────────────────────
const SIZE_TEMPLATES = {
  tops:    ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'],
  bottoms: ['28', '30', '32', '34', '36', '38', '40'],
  dresses: ['34', '36', '38', '40', '42', '44', '46'],
  shoes:   ['36', '37', '38', '39', '40', '41', '42', '43', '44', '45'],
}

const applyTemplate = (type) => {
  form.value.sizes = SIZE_TEMPLATES[type].map(size => ({
    size,
    stock_quantity: 0,
  }))
}

const addSize = () => {
  form.value.sizes.push({ size: '', stock_quantity: 0 })
}

const removeSize = (index) => {
  form.value.sizes.splice(index, 1)
}
// ──────────────────────────────────────────────────────────────────────────

const handleFormSubmit = () => {
  const fd = new FormData()
  fd.append('category_id',    form.value.category_id)
  fd.append('name',           form.value.name)
  fd.append('description',    form.value.description)
  fd.append('price',          form.value.price)
  fd.append('stock_quantity', form.value.stock_quantity)
  fd.append('sku',            form.value.sku)
  fd.append('is_featured',    form.value.is_featured ? '1' : '0')
  fd.append('is_active',      form.value.is_active   ? '1' : '0')

  form.value.newImages.forEach(file => fd.append('images[]', file))
  form.value.deleteImages.forEach(id => fd.append('delete_images[]', id))

  // ── Envoi des tailles ────────────────────────────────────────────────
  form.value.sizes.forEach((s, i) => {
    fd.append(`sizes[${i}][size]`,           s.size)
    fd.append(`sizes[${i}][stock_quantity]`, s.stock_quantity)
  })
  // ────────────────────────────────────────────────────────────────────

  if (editingProduct.value) {
    fd.append('_method', 'PUT')
    router.post(`/admin/products/${editingProduct.value.id}`, fd, {
      preserveScroll: true,
      onSuccess: () => { cancelForm(); showToast('Produit mis à jour avec succès.') },
      onError:   (e) => showToast(Object.values(e)[0], 'error'),
    })
  } else {
    router.post('/admin/products', fd, {
      preserveScroll: true,
      onSuccess: () => { cancelForm(); showToast('Produit créé avec succès.') },
      onError:   (e) => showToast(Object.values(e)[0], 'error'),
    })
  }
}

// ── Suppression ────────────────────────────────────────────────────────────
const askDelete = (product) => {
  productToDelete.value     = product.id
  productToDeleteName.value = product.name
  showDeleteModal.value     = true
}

const confirmDelete = () => {
  router.delete(`/admin/products/${productToDelete.value}`, {
    onSuccess: () => showToast('Produit supprimé avec succès.'),
    onError:   (e) => showToast(Object.values(e)[0], 'error'),
  })
  showDeleteModal.value = false
  productToDelete.value = null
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