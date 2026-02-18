<script setup>
import { Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'

const footerLinks = {
  about: [
    { label: 'Qui sommes-nous', route: 'about' },
    { label: 'Carrières', href: '#' },
    { label: 'Presse &amp; Médias', href: '#' },
    { label: 'Développement durable', href: '#' },
  ],
  support: [
    { label: 'Centre d\'aide', route: 'contact' },
    { label: 'Informations de livraison', href: '#' },
    { label: 'Retours &amp; Remboursements', href: '#' },
    { label: 'Suivre ma commande', href: '#' },
  ],
  social: [
    { icon: 'fab fa-facebook-f', href: '#' },
    { icon: 'fab fa-instagram', href: '#' },
    { icon: 'fab fa-twitter', href: '#' },
    { icon: 'fab fa-youtube', href: '#' },
  ],
  legal: [
    { label: 'Politique de confidentialité', href: '#' },
    { label: 'Conditions d\'utilisation', route: 'conditions' },
    { label: 'Paramètres des cookies', href: '#' },
  ],
}
</script>

<template>
  <footer class="bg-white border-t border-gray-200">
    <div class="container mx-auto px-4 py-8 md:py-12">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-8">

        <!-- Informations entreprise -->
        <div>
          <h4 class="text-2xl font-black mb-4" style="color: #f27a1a;">trendyol</h4>
          <p class="text-sm text-gray-600 mb-4">
            Votre destination unique pour la mode, l'électronique, la maison et bien plus encore.
          </p>
          <div class="flex gap-3">
            <a
              v-for="social in footerLinks.social"
              :key="social.icon"
              :href="social.href"
              class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-gray-600 transition-colors hover:text-white"
              style="transition: background-color 0.2s;"
              @mouseenter="$event.currentTarget.style.backgroundColor = '#f27a1a'"
              @mouseleave="$event.currentTarget.style.backgroundColor = ''"
            >
              <i :class="social.icon"></i>
            </a>
          </div>
        </div>

        <!-- À propos -->
        <div>
          <h5 class="font-bold text-gray-800 mb-4">À propos</h5>
          <ul class="space-y-2 text-sm text-gray-600">
            <li v-for="link in footerLinks.about" :key="link.label">
              <Link
                v-if="link.route"
                :href="route(link.route)"
                class="hover:text-[#f27a1a] transition-colors"
                v-html="link.label"
              ></Link>
              <a
                v-else
                :href="link.href"
                class="hover:text-[#f27a1a] transition-colors"
                v-html="link.label"
              ></a>
            </li>
          </ul>
        </div>

        <!-- Service client -->
        <div>
          <h5 class="font-bold text-gray-800 mb-4">Service client</h5>
          <ul class="space-y-2 text-sm text-gray-600">
            <li v-for="link in footerLinks.support" :key="link.label">
              <Link
                v-if="link.route"
                :href="route(link.route)"
                class="hover:text-[#f27a1a] transition-colors"
                v-html="link.label"
              ></Link>
              <a
                v-else
                :href="link.href"
                class="hover:text-[#f27a1a] transition-colors"
                v-html="link.label"
              ></a>
            </li>
          </ul>
        </div>

        <!-- Télécharger l'application -->
        <div>
          <h5 class="font-bold text-gray-800 mb-4">Télécharger l'application</h5>
          <p class="text-sm text-gray-600 mb-4">Profitez d'offres exclusives et suivez vos commandes facilement.</p>
          <div class="space-y-2">
            <a href="#" class="flex items-center gap-3 bg-black text-white px-4 py-2.5 rounded-lg hover:bg-gray-800 transition-colors">
              <i class="fab fa-apple text-2xl"></i>
              <div class="text-left">
                <div class="text-[10px] opacity-80">Disponible sur</div>
                <div class="text-sm font-semibold">App Store</div>
              </div>
            </a>
            <a href="#" class="flex items-center gap-3 bg-black text-white px-4 py-2.5 rounded-lg hover:bg-gray-800 transition-colors">
              <i class="fab fa-google-play text-2xl"></i>
              <div class="text-left">
                <div class="text-[10px] opacity-80">Disponible sur</div>
                <div class="text-sm font-semibold">Google Play</div>
              </div>
            </a>
          </div>
        </div>
      </div>

      <!-- Pied de page bas -->
      <div class="border-t border-gray-200 pt-6 flex flex-col md:flex-row justify-between items-center gap-4">
        <p class="text-sm text-gray-500">&copy; {{ new Date().getFullYear() }} Trendyol. Tous droits réservés.</p>
        <div class="flex gap-6 text-sm text-gray-500">
          <template v-for="link in footerLinks.legal" :key="link.label">
            <Link
              v-if="link.route"
              :href="route(link.route)"
              class="hover:text-[#f27a1a] transition-colors"
              v-html="link.label"
            ></Link>
            <a
              v-else
              :href="link.href"
              class="hover:text-[#f27a1a] transition-colors"
              v-html="link.label"
            ></a>
          </template>
        </div>
      </div>
    </div>
  </footer>
</template>