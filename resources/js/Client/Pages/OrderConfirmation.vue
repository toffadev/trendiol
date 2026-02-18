<script setup>
import { ref } from 'vue'
import MainLayout from '@client/Layouts/MainLayout.vue'
import { Link } from '@inertiajs/vue3'

defineOptions({ layout: MainLayout })

const props = defineProps({
  order: {
    type: Object,
    required: true
  },
  bankInfo: {
    type: Object,
    required: true
  }
})

const copied = ref({
  iban: false,
  bic: false,
  reference: false
})

const copyToClipboard = async (text, field) => {
  try {
    await navigator.clipboard.writeText(text)
    copied.value[field] = true
    setTimeout(() => {
      copied.value[field] = false
    }, 2000)
  } catch (err) {
    console.error('Échec de la copie :', err)
  }
}

const formatPrice = (price) => {
  return new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'EUR'
  }).format(price)
}

const getProductImage = (item) => {
  return item.image || 'https://via.placeholder.com/100x130?text=No+Image'
}

const printPage = () => {
  window.print()
}
</script>

<template>
  <div class="bg-gray-50 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4 md:px-6">

      <!-- En-tête de confirmation -->
      <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-20 h-20 bg-green-100 rounded-full mb-4">
          <i class="fas fa-check text-4xl text-green-600"></i>
        </div>
        <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-2">
          Commande passée avec succès ! 🎉
        </h1>
        <p class="text-gray-600 text-lg">
          Merci pour votre commande. Pour la confirmer, veuillez effectuer un virement bancaire vers le compte ci-dessous.
        </p>
      </div>

      <!-- Numéro de commande -->
      <div class="bg-gradient-to-r from-[#f27a1a] to-[#e06910] text-white rounded-lg p-6 mb-6 text-center">
        <p class="text-sm font-medium mb-2 opacity-90">Votre numéro de commande</p>
        <div class="flex items-center justify-center gap-3">
          <h2 class="text-3xl font-bold tracking-wider">{{ order.order_number }}</h2>
          <button
            @click="copyToClipboard(order.order_number, 'reference')"
            class="p-2 hover:bg-white/20 rounded-lg transition-colors"
            :class="{ 'bg-white/20': copied.reference }"
          >
            <i :class="copied.reference ? 'fas fa-check' : 'fas fa-copy'"></i>
          </button>
        </div>
        <p class="text-sm mt-2 opacity-90">
          À indiquer obligatoirement comme référence lors de votre virement
        </p>
      </div>

      <!-- Coordonnées bancaires du vendeur -->
      <div class="bg-white rounded-lg p-6 mb-6">
        <div class="flex items-center gap-3 mb-6">
          <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
            <i class="fas fa-university text-blue-600 text-xl"></i>
          </div>
          <div>
            <h2 class="text-2xl font-bold text-gray-900">Compte à créditer</h2>
            <p class="text-sm text-gray-600">
              Effectuez votre virement vers le compte bancaire suivant dans les 48 heures
            </p>
          </div>
        </div>

        <!-- Avertissement référence -->
        <div class="bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200 rounded-lg p-4 mb-6">
          <div class="flex items-start gap-2">
            <i class="fas fa-exclamation-triangle text-amber-600 text-lg mt-0.5"></i>
            <div class="text-sm text-amber-800">
              <p class="font-semibold mb-1">Important :</p>
              <p>
                Lors du virement, renseignez impérativement le
                <strong>numéro de commande</strong> dans le champ « référence »
                afin que votre paiement soit correctement identifié et traité.
              </p>
            </div>
          </div>
        </div>

        <div class="space-y-4">

          <!-- Banque du bénéficiaire -->
          <div class="border border-gray-200 rounded-lg p-4">
            <label class="text-sm font-medium text-gray-600 mb-2 block">
              Banque du bénéficiaire
            </label>
            <p class="text-lg font-semibold text-gray-900">{{ bankInfo.bank_name }}</p>
          </div>

          <!-- Bénéficiaire -->
          <div class="border border-gray-200 rounded-lg p-4">
            <label class="text-sm font-medium text-gray-600 mb-2 block">
              Bénéficiaire (titulaire du compte)
            </label>
            <p class="text-lg font-semibold text-gray-900">{{ bankInfo.account_holder }}</p>
          </div>

          <!-- IBAN -->
          <div class="border border-gray-200 rounded-lg p-4">
            <label class="text-sm font-medium text-gray-600 mb-2 block">
              IBAN du bénéficiaire
            </label>
            <div class="flex items-center justify-between gap-3">
              <p class="text-lg font-mono font-semibold text-gray-900">{{ bankInfo.iban }}</p>
              <button
                @click="copyToClipboard(bankInfo.iban, 'iban')"
                class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition-colors flex items-center gap-2 text-sm font-medium flex-shrink-0"
                :class="{ 'bg-green-100 text-green-700': copied.iban }"
              >
                <i :class="copied.iban ? 'fas fa-check' : 'fas fa-copy'"></i>
                {{ copied.iban ? 'Copié !' : 'Copier' }}
              </button>
            </div>
          </div>

          <!-- BIC/SWIFT -->
          <div class="border border-gray-200 rounded-lg p-4">
            <label class="text-sm font-medium text-gray-600 mb-2 block">
              Code BIC / SWIFT du bénéficiaire
            </label>
            <div class="flex items-center justify-between gap-3">
              <p class="text-lg font-mono font-semibold text-gray-900">{{ bankInfo.bic }}</p>
              <button
                @click="copyToClipboard(bankInfo.bic, 'bic')"
                class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition-colors flex items-center gap-2 text-sm font-medium flex-shrink-0"
                :class="{ 'bg-green-100 text-green-700': copied.bic }"
              >
                <i :class="copied.bic ? 'fas fa-check' : 'fas fa-copy'"></i>
                {{ copied.bic ? 'Copié !' : 'Copier' }}
              </button>
            </div>
          </div>

          <!-- Montant exact à virer -->
          <div class="border-2 border-[#f27a1a] rounded-lg p-4 bg-gradient-to-r from-orange-50 to-red-50">
            <label class="text-sm font-medium text-gray-600 mb-2 block">
              Montant exact à virer
            </label>
            <p class="text-3xl font-bold" style="color: #f27a1a;">{{ formatPrice(order.total) }}</p>
            <p class="text-xs text-gray-500 mt-1">
              Veillez à virer le montant exact afin d'éviter tout retard de traitement.
            </p>
          </div>

          <!-- Référence obligatoire -->
          <div class="border-2 border-blue-300 rounded-lg p-4 bg-blue-50">
            <label class="text-sm font-medium text-gray-600 mb-2 block">
              Référence à indiquer dans votre virement <span class="text-red-500">*</span>
            </label>
            <div class="flex items-center justify-between gap-3">
              <p class="text-xl font-bold text-blue-900">{{ order.order_number }}</p>
              <button
                @click="copyToClipboard(order.order_number, 'reference')"
                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors flex items-center gap-2 text-sm font-medium flex-shrink-0"
                :class="{ 'bg-green-600': copied.reference }"
              >
                <i :class="copied.reference ? 'fas fa-check' : 'fas fa-copy'"></i>
                {{ copied.reference ? 'Copié !' : 'Copier' }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Récapitulatif de la commande -->
      <div class="bg-white rounded-lg p-6 mb-6">
        <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
          <i class="fas fa-shopping-bag text-[#f27a1a]"></i>
          Récapitulatif de la commande
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6 text-sm">
          <div>
            <p class="text-gray-600 mb-1">Date de commande</p>
            <p class="font-semibold text-gray-900">{{ order.created_at }}</p>
          </div>
          <div>
            <p class="text-gray-600 mb-1">Statut</p>
            <span class="inline-flex items-center gap-1 px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs font-semibold">
              <i class="fas fa-clock"></i>
              En attente de paiement
            </span>
          </div>
          <div class="md:col-span-2">
            <p class="text-gray-600 mb-1">Adresse de livraison</p>
            <p class="font-semibold text-gray-900">
              {{ order.address }}, {{ order.city }}, {{ order.postal_code }}, {{ order.country }}
            </p>
          </div>
        </div>

        <!-- Articles commandés -->
        <div class="border-t border-gray-200 pt-4">
          <h3 class="font-semibold text-gray-900 mb-3">
            Article{{ order.items.length > 1 ? 's' : '' }} commandé{{ order.items.length > 1 ? 's' : '' }} ({{ order.items.length }})
          </h3>
          <div class="space-y-3">
            <div
              v-for="item in order.items"
              :key="item.id"
              class="flex gap-3 pb-3 border-b border-gray-200 last:border-0"
            >
              <img
                :src="getProductImage(item)"
                :alt="item.name"
                class="w-20 h-24 object-cover rounded-lg"
              />
              <div class="flex-1">
                <h4 class="font-medium text-gray-900 mb-1">{{ item.name }}</h4>
                <div class="text-sm text-gray-600 space-y-0.5">
                  <p v-if="item.size">Taille : {{ item.size }}</p>
                  <p v-if="item.color">Couleur : {{ item.color }}</p>
                  <p>Quantité : {{ item.quantity }} × {{ formatPrice(item.price) }}</p>
                </div>
              </div>
              <div class="text-right">
                <p class="font-bold text-gray-900">{{ formatPrice(item.subtotal) }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Boutons d'action -->
      <div class="flex flex-col sm:flex-row gap-4 mb-6">
        <button
          @click="printPage"
          class="flex-1 bg-gray-900 text-white py-3 px-6 rounded-lg font-semibold hover:bg-gray-800 transition-colors flex items-center justify-center gap-2"
        >
          <i class="fas fa-print"></i>
          Imprimer les détails
        </button>
        <Link
          :href="route('home')"
          class="flex-1 bg-white border-2 border-gray-300 text-gray-900 py-3 px-6 rounded-lg font-semibold hover:bg-gray-50 transition-colors flex items-center justify-center gap-2"
        >
          <i class="fas fa-home"></i>
          Retour à l'accueil
        </Link>
      </div>

      <!-- Prochaines étapes -->
      <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-lg p-6">
        <h3 class="font-bold text-blue-900 mb-3 flex items-center gap-2">
          <i class="fas fa-info-circle"></i>
          Que se passe-t-il ensuite ?
        </h3>
        <ol class="space-y-2 text-sm text-blue-800">
          <li class="flex items-start gap-2">
            <span class="font-bold text-blue-600">1.</span>
            <span>Effectuez votre virement vers le compte bancaire indiqué ci-dessus</span>
          </li>
          <li class="flex items-start gap-2">
            <span class="font-bold text-blue-600">2.</span>
            <span>Indiquez impérativement le <strong>numéro de commande</strong> dans le champ « référence » de votre virement</span>
          </li>
          <li class="flex items-start gap-2">
            <span class="font-bold text-blue-600">3.</span>
            <span>Nous vérifierons la réception du paiement dans un délai de 24 à 48 heures</span>
          </li>
          <li class="flex items-start gap-2">
            <span class="font-bold text-blue-600">4.</span>
            <span>Une fois le paiement confirmé, votre commande sera préparée et expédiée</span>
          </li>
          <li class="flex items-start gap-2">
            <span class="font-bold text-blue-600">5.</span>
            <span>Vous recevrez un e-mail avec les informations de suivi de votre colis</span>
          </li>
        </ol>
      </div>

      <!-- Contact support -->
      <div class="text-center mt-8 text-sm text-gray-600">
        <p>Une question sur votre commande ? Contactez notre service client :</p>
        <p class="font-semibold text-gray-900 mt-1">
          <i class="fas fa-envelope mr-2"></i>
          support@yourstore.com
        </p>
      </div>

    </div>
  </div>
</template>

<style scoped>
@media print {
  .no-print {
    display: none !important;
  }

  body {
    background: white;
  }

  .bg-gray-50 {
    background: white;
  }
}
</style>