<template>
  <div class="sidebar bg-white w-64 md:w-20 lg:w-64 border-r border-gray-200 flex flex-col flex-shrink-0">
    <!-- Logo -->
    <div class="flex items-center justify-between p-4 border-b border-gray-200">
      <div class="flex items-center space-x-2">
        <i class="fas fa-shopping-bag text-primary text-2xl"></i>
        <span class="text-xl font-bold text-dark md:hidden lg:block">E-Shop</span>
      </div>
    </div>

    <!-- Menu -->
    <nav class="flex-1 overflow-y-auto p-4">
      <div class="space-y-2">
        <div class="mb-4">
          <p class="text-xs uppercase text-gray-500 font-semibold tracking-wider md:hidden lg:block">Menu Principal</p>
        </div>
        <Link href="/admin"
          :class="['flex items-center space-x-3 p-3 rounded-lg', 
                      $page.component === 'Admin/Pages/Dashboard' ? 'bg-primary text-white' : 'text-gray-700 hover:bg-gray-100']">
        <i class="fas fa-tachometer-alt"></i>
        <span class="md:hidden lg:block">Tableau de bord</span>
        </Link>
        
        <Link href="/admin/products"
          :class="['flex items-center space-x-3 p-3 rounded-lg', 
                      $page.component === 'Admin/Pages/Products' ? 'bg-primary text-white' : 'text-gray-700 hover:bg-gray-100']">
        <i class="fas fa-shopping-cart"></i>
        <span class="md:hidden lg:block">Produits</span>
        </Link>
        
        <Link href="/admin/categories"
          :class="['flex items-center space-x-3 p-3 rounded-lg', 
                      $page.component === 'Admin/Pages/Categories' ? 'bg-primary text-white' : 'text-gray-700 hover:bg-gray-100']">
        <i class="fas fa-tags"></i>
        <span class="md:hidden lg:block">Catégories</span>
        </Link>

        <Link href="/admin/promo-codes"
          :class="['flex items-center space-x-3 p-3 rounded-lg', 
                      $page.component === 'Admin/Pages/PromoCodes' ? 'bg-primary text-white' : 'text-gray-700 hover:bg-gray-100']">
        <i class="fas fa-tags"></i>
        <span class="md:hidden lg:block">Codes Promo</span>
        </Link>
        
        <Link href="/admin/delivery-fees"
          :class="['flex items-center space-x-3 p-3 rounded-lg', 
                      $page.component === 'Admin/Pages/DeliveryFees' ? 'bg-primary text-white' : 'text-gray-700 hover:bg-gray-100']">
        <i class="fas fa-truck"></i>
        <span class="md:hidden lg:block">Frais de livraison</span>
        </Link>
        
        <Link href="/admin/orders"
          :class="['flex items-center space-x-3 p-3 rounded-lg', 
                      $page.component === 'Admin/Pages/Orders' ? 'bg-primary text-white' : 'text-gray-700 hover:bg-gray-100']">
        <i class="fas fa-shopping-cart"></i>
        <span class="md:hidden lg:block">Commandes</span>
        </Link>
        
        <Link href="/admin/users"
          :class="['flex items-center space-x-3 p-3 rounded-lg', 
                      $page.component === 'Admin/Pages/Users' ? 'bg-primary text-white' : 'text-gray-700 hover:bg-gray-100']">
        <i class="fas fa-users"></i>
        <span class="md:hidden lg:block">Utilisateurs</span>
        </Link>
        
        <Link href="/admin/healers"
          :class="['flex items-center space-x-3 p-3 rounded-lg', 
                      $page.component === 'Admin/Pages/Healers' ? 'bg-primary text-white' : 'text-gray-700 hover:bg-gray-100']">
        <i class="fas fa-user-md"></i>
        <span class="md:hidden lg:block">Guérisseurs</span>
        </Link>

        <Link href="/admin/payment-reminders"
          :class="['flex items-center space-x-3 p-3 rounded-lg', 
                      $page.component === 'Admin/Pages/PaymentReminders' ? 'bg-primary text-white' : 'text-gray-700 hover:bg-gray-100']">
        <i class="fas fa-bell"></i>
        <span class="md:hidden lg:block">Rappels de paiement</span>
        </Link>

        <!-- Autres liens du menu -->
      </div>

      <!-- Profile -->
      <div class="mt-auto p-4 border-t border-gray-200">
        <div class="flex items-center space-x-3">
          <img src="https://ui-avatars.com/api/?name=Admin&background=random" alt="Profile" class="w-10 h-10 rounded-full">
          <div class="md:hidden lg:block">
            <p class="font-medium text-dark">{{ $page.props.auth.user.name }}</p>
            <Link 
              :href="route('admin.auth.logout')" 
              method="post" 
              as="button"
              class="text-xs text-gray-500 hover:text-amber-600"
            >
              Déconnexion
            </Link>
          </div>
        </div>
      </div>
    </nav>
  </div>
</template>

<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';

const $page = usePage();
</script>

<style scoped>
.sidebar {
  transition: all 0.3s ease;
}
</style> 