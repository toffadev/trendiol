<script setup>
import MainLayout from '@client/Layouts/MainLayout.vue'
import { Link } from '@inertiajs/vue3'

defineOptions({ layout: MainLayout })

const values = [
  {
    icon: 'fas fa-heart',
    title: 'Passion client',
    description: 'Chaque décision que nous prenons part d\'une seule question : est-ce que cela améliore l\'expérience de nos clients ?'
  },
  {
    icon: 'fas fa-shield-alt',
    title: 'Confiance & transparence',
    description: 'Des prix clairs, des délais honnêtes, et un service après-vente réactif. Aucune surprise, aucun frais caché.'
  },
  {
    icon: 'fas fa-leaf',
    title: 'Engagement responsable',
    description: 'Nous travaillons avec des fournisseurs engagés et optimisons nos emballages pour réduire notre impact environnemental.'
  },
  {
    icon: 'fas fa-bolt',
    title: 'Innovation continue',
    description: 'Nous intégrons les nouvelles technologies pour vous offrir une expérience de shopping toujours plus fluide et personnalisée.'
  },
]

const stats = [
  { value: '500K+', label: 'Clients satisfaits' },
  { value: '50K+', label: 'Produits disponibles' },
  { value: '7', label: 'Pays desservis' },
  { value: '4.8★', label: 'Note moyenne' },
]

const team = [
  { name: 'Amara Diallo', role: 'CEO & Co-fondateur', initial: 'A' },
  { name: 'Kofi Mensah', role: 'Directeur Produit', initial: 'K' },
  { name: 'Fatou Bamba', role: 'Directrice Marketing', initial: 'F' },
  { name: 'Yaw Asante', role: 'Directeur Technique', initial: 'Y' },
]
</script>

<template>
  <div class="bg-gray-50 min-h-screen">

    <!-- Hero -->
    <div class="relative overflow-hidden" style="background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);">
      <div class="absolute inset-0 opacity-10">
        <div class="absolute top-10 left-10 w-64 h-64 rounded-full" style="background: #f27a1a; filter: blur(80px);"></div>
        <div class="absolute bottom-10 right-10 w-96 h-96 rounded-full" style="background: #f27a1a; filter: blur(120px);"></div>
      </div>

      <div class="relative max-w-[1400px] mx-auto px-4 md:px-6 py-20 md:py-28">
        <div class="max-w-3xl">
          <div class="inline-flex items-center gap-2 bg-white/10 border border-white/20 rounded-full px-4 py-1.5 mb-6">
            <span class="text-xs font-semibold text-white/80 uppercase tracking-widest">Notre histoire</span>
          </div>
          <h1 class="text-4xl md:text-6xl font-black text-white mb-6 leading-tight">
            Nous rendons le
            <span style="color: #f27a1a;">shopping</span>
            accessible à tous.
          </h1>
          <p class="text-lg md:text-xl text-white/70 leading-relaxed max-w-2xl">
            Fondée avec l'ambition de connecter les meilleures marques aux consommateurs d'Afrique de l'Ouest,
            Trendyol est aujourd'hui la plateforme de référence pour la mode, l'électronique et la maison.
          </p>
        </div>
      </div>

      <!-- Wave -->
      <div class="absolute bottom-0 left-0 right-0">
        <svg viewBox="0 0 1440 60" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full">
          <path d="M0 60L60 50C120 40 240 20 360 15C480 10 600 20 720 28C840 36 960 40 1080 38C1200 36 1320 28 1380 24L1440 20V60H0Z" fill="#f9fafb"/>
        </svg>
      </div>
    </div>

    <!-- Stats -->
    <div class="max-w-[1400px] mx-auto px-4 md:px-6 -mt-6 relative z-10 pb-6">
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div
          v-for="stat in stats"
          :key="stat.label"
          class="bg-white rounded-2xl p-6 text-center shadow-sm border border-gray-100 hover:shadow-md transition-shadow"
        >
          <div class="text-3xl md:text-4xl font-black mb-1" style="color: #f27a1a;">{{ stat.value }}</div>
          <div class="text-sm text-gray-500 font-medium">{{ stat.label }}</div>
        </div>
      </div>
    </div>

    <!-- Mission -->
    <section class="max-w-[1400px] mx-auto px-4 md:px-6 py-16">
      <div class="grid md:grid-cols-2 gap-12 items-center">
        <div>
          <span class="text-sm font-bold uppercase tracking-widest mb-3 block" style="color: #f27a1a;">Notre mission</span>
          <h2 class="text-3xl md:text-4xl font-black text-gray-900 mb-6 leading-snug">
            Démocratiser l'accès aux produits de qualité
          </h2>
          <p class="text-gray-600 leading-relaxed mb-4">
            Trendyol est né d'un constat simple : trop de personnes n'avaient pas accès aux mêmes produits de qualité
            que le reste du monde. Nous avons construit une plateforme pour changer cela.
          </p>
          <p class="text-gray-600 leading-relaxed mb-8">
            Depuis notre lancement, nous avons livré plus de 2 millions de commandes dans 7 pays d'Afrique de l'Ouest,
            avec la même promesse : qualité, rapidité, et satisfaction garantie.
          </p>
          <Link
            :href="route('shop')"
            class="inline-flex items-center gap-2 text-white px-6 py-3 rounded-xl font-semibold transition-all hover:opacity-90"
            style="background: #f27a1a;"
          >
            Découvrir nos produits
            <i class="fas fa-arrow-right"></i>
          </Link>
        </div>

        <!-- Illustration visuelle -->
        <div class="relative">
          <div class="rounded-3xl overflow-hidden aspect-[4/3] relative" style="background: linear-gradient(135deg, #fff7f0, #ffecd9);">
            <div class="absolute inset-0 flex items-center justify-center">
              <div class="text-center">
                <div class="w-28 h-28 rounded-full mx-auto mb-4 flex items-center justify-center text-5xl" style="background: linear-gradient(135deg, #f27a1a, #ff6b35);">
                  🛍️
                </div>
                <p class="font-bold text-gray-900 text-xl">Shopping simplifié</p>
                <p class="text-gray-500 text-sm mt-1">Partout. Pour tous.</p>
              </div>
            </div>
            <!-- Decorative circles -->
            <div class="absolute top-4 right-4 w-16 h-16 rounded-full border-4 border-orange-200 opacity-60"></div>
            <div class="absolute bottom-6 left-6 w-24 h-24 rounded-full border-4 border-orange-100 opacity-40"></div>
          </div>
        </div>
      </div>
    </section>

    <!-- Valeurs -->
    <section class="bg-white py-16">
      <div class="max-w-[1400px] mx-auto px-4 md:px-6">
        <div class="text-center mb-12">
          <span class="text-sm font-bold uppercase tracking-widest mb-3 block" style="color: #f27a1a;">Ce qui nous guide</span>
          <h2 class="text-3xl md:text-4xl font-black text-gray-900">Nos valeurs fondamentales</h2>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
          <div
            v-for="value in values"
            :key="value.title"
            class="group p-6 rounded-2xl border border-gray-100 hover:border-orange-200 hover:shadow-lg transition-all duration-300 hover:-translate-y-1"
          >
            <div class="w-12 h-12 rounded-xl flex items-center justify-center mb-4 transition-colors group-hover:scale-110 duration-300"
                 style="background: linear-gradient(135deg, #fff7f0, #ffecd9);">
              <i :class="value.icon" style="color: #f27a1a; font-size: 1.25rem;"></i>
            </div>
            <h3 class="font-bold text-gray-900 mb-2 text-lg">{{ value.title }}</h3>
            <p class="text-gray-500 text-sm leading-relaxed">{{ value.description }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Équipe -->
    <section class="max-w-[1400px] mx-auto px-4 md:px-6 py-16">
      <div class="text-center mb-12">
        <span class="text-sm font-bold uppercase tracking-widest mb-3 block" style="color: #f27a1a;">Les visages derrière Trendyol</span>
        <h2 class="text-3xl md:text-4xl font-black text-gray-900">Notre équipe dirigeante</h2>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
        <div
          v-for="member in team"
          :key="member.name"
          class="text-center group"
        >
          <div class="w-20 h-20 rounded-2xl mx-auto mb-4 flex items-center justify-center text-white text-2xl font-black shadow-md group-hover:shadow-lg transition-shadow"
               style="background: linear-gradient(135deg, #f27a1a, #ff6b35);">
            {{ member.initial }}
          </div>
          <h4 class="font-bold text-gray-900">{{ member.name }}</h4>
          <p class="text-sm text-gray-500 mt-0.5">{{ member.role }}</p>
        </div>
      </div>
    </section>

    <!-- CTA bas de page -->
    <section class="py-16" style="background: linear-gradient(135deg, #f27a1a, #ff6b35);">
      <div class="max-w-[1400px] mx-auto px-4 md:px-6 text-center">
        <h2 class="text-3xl md:text-4xl font-black text-white mb-4">Une question ? Contactez-nous.</h2>
        <p class="text-white/80 mb-8 text-lg">Notre équipe est disponible pour vous répondre rapidement.</p>
        <Link
          :href="route('contact')"
          class="inline-flex items-center gap-2 bg-white font-bold px-8 py-4 rounded-xl hover:bg-gray-50 transition-colors shadow-lg"
          style="color: #f27a1a;"
        >
          <i class="fas fa-envelope"></i>
          Nous contacter
        </Link>
      </div>
    </section>

  </div>
</template>