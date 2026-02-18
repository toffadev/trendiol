<template>
  <AdminLayout>
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
      <StatsCard 
        title="Chiffre d'affaires"
        value="24,500 €"
        change="+12%"
        icon="euro-sign"
        color="primary"
      />
      <StatsCard 
        title="Commandes"
        value="1,245"
        change="+8%"
        icon="shopping-bag"
        color="secondary"
      />
      <StatsCard 
        title="Clients"
        value="856"
        change="-2%"
        icon="users"
        color="purple"
      />
      <StatsCard 
        title="Panier moyen"
        value="58.90 €"
        change="+5%"
        icon="shopping-cart"
        color="yellow"
      />
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
      <div class="bg-white rounded-lg shadow p-6 lg:col-span-2">
        <SalesChart />
      </div>
      <div class="bg-white rounded-lg shadow p-6">
        <ObjectivesChart />
      </div>
    </div>

    <!-- Recent Orders & Top Products -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- <RecentOrders />
      <TopProducts /> -->
    </div>
  </AdminLayout>
</template>

<script setup>
import AdminLayout from '../Layouts/AdminLayout.vue'
import StatsCard from '../Components/StatsCard.vue'
import SalesChart from '../Components/SalesChart.vue'
import ObjectivesChart from '../Components/ObjectivesChart.vue'
/* import RecentOrders from '../Components/RecentOrders.vue'
import TopProducts from '../Components/TopProducts.vue' */
</script> 