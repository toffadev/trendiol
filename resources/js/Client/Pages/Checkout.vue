<script setup>
import { ref, computed, onMounted } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import MainLayout from '@client/Layouts/MainLayout.vue'
import { Link } from '@inertiajs/vue3'

defineOptions({ layout: MainLayout })

const props = defineProps({
  cartItems: {
    type: Array,
    required: true
  },
  summary: {
    type: Object,
    required: true
  },
  userInfo: {
    type: Object,
    default: null
  }
})

const page = usePage()

const form = useForm({
  email: props.userInfo?.email || '',
  first_name: '',
  last_name: '',
  phone: '',
  address: '',
  city: '',
  postal_code: '',
  country: 'Benin',
  notes: '',
  promo_code: '',
})

const promoState = ref({
  applying: false,
  applied: false,
  discount: 0,
  message: '',
  error: ''
})

const activePromoCode = computed(() => page.props.activePromoCode)

onMounted(() => {
  if (activePromoCode.value && !form.promo_code) {
    form.promo_code = activePromoCode.value.code
  }
})

const finalTotal = computed(() => {
  return props.summary.total - promoState.value.discount
})

const applyPromoCode = async () => {
  if (!form.promo_code.trim()) return

  promoState.value.applying = true
  promoState.value.error = ''

  try {
    const response = await fetch(route('checkout.apply-promo'), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
      },
      body: JSON.stringify({ code: form.promo_code })
    })

    const data = await response.json()

    if (data.success) {
      promoState.value.applied = true
      promoState.value.discount = data.discount
      promoState.value.message = data.message
    } else {
      promoState.value.error = data.message
    }
  } catch (error) {
    console.error('Erreur code promo :', error)
    promoState.value.error = 'Une erreur est survenue lors de l\'application du code promo.'
  } finally {
    promoState.value.applying = false
  }
}

const removePromoCode = () => {
  form.promo_code = ''
  promoState.value.applied = false
  promoState.value.discount = 0
  promoState.value.message = ''
  promoState.value.error = ''
}

const submitOrder = () => {
  if (form.processing) return

  if (!form.first_name || !form.last_name || !form.email || !form.phone ||
      !form.address || !form.city || !form.postal_code || !form.country) {
    alert('Veuillez remplir tous les champs obligatoires')
    return
  }

  form.transform((data) => ({
    ...data,
    promo_code: promoState.value.applied ? data.promo_code : null
  })).post(route('checkout.store'), {
    preserveScroll: true,
    preserveState: false,
    onError: (errors) => {
      console.error('Erreurs de validation :', errors)
      alert('Une erreur est survenue. Veuillez vérifier les champs.')
    }
  })
}

const formatPrice = (price) => {
  return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(price)
}

const getProductImage = (item) => {
  return item.image || 'https://via.placeholder.com/100x130?text=No+Image'
}
</script>

<template>
  <div class="bg-gray-50 min-h-screen py-8">
    <div class="max-w-[1400px] mx-auto px-4 md:px-6">

      <!-- Messages flash -->
      <div v-if="page.props.flash?.error" class="mb-6 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg flex items-center gap-2">
        <i class="fas fa-exclamation-circle"></i>
        <span>{{ page.props.flash.error }}</span>
      </div>
      <div v-if="page.props.flash?.success" class="mb-6 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg flex items-center gap-2">
        <i class="fas fa-check-circle"></i>
        <span>{{ page.props.flash.success }}</span>
      </div>

      <!-- En-tête -->
      <div class="mb-8">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">Finaliser la commande</h1>
        <div class="flex items-center gap-2 text-sm text-gray-600">
          <Link :href="route('home')" class="hover:text-[#f27a1a] transition-colors">Accueil</Link>
          <i class="fas fa-chevron-right text-xs"></i>
          <Link :href="route('cart')" class="hover:text-[#f27a1a] transition-colors">Panier</Link>
          <i class="fas fa-chevron-right text-xs"></i>
          <span class="text-gray-900 font-medium">Commande</span>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Colonne gauche : informations -->
        <div class="lg:col-span-2 space-y-6">

          <!-- Informations de contact -->
          <div class="bg-white rounded-lg p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
              <i class="fas fa-user text-[#f27a1a]"></i>
              Informations de contact
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Prénom <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.first_name"
                  type="text"
                  required
                  class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:outline-none focus:border-[#f27a1a] transition-colors"
                  :class="{ 'border-red-500': form.errors.first_name }"
                />
                <p v-if="form.errors.first_name" class="text-red-500 text-sm mt-1">{{ form.errors.first_name }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Nom <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.last_name"
                  type="text"
                  required
                  class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:outline-none focus:border-[#f27a1a] transition-colors"
                  :class="{ 'border-red-500': form.errors.last_name }"
                />
                <p v-if="form.errors.last_name" class="text-red-500 text-sm mt-1">{{ form.errors.last_name }}</p>
              </div>

              <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Adresse e-mail <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.email"
                  type="email"
                  required
                  class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:outline-none focus:border-[#f27a1a] transition-colors"
                  :class="{ 'border-red-500': form.errors.email }"
                />
                <p v-if="form.errors.email" class="text-red-500 text-sm mt-1">{{ form.errors.email }}</p>
              </div>

              <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Numéro de téléphone <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.phone"
                  type="tel"
                  required
                  placeholder="+229 XX XX XX XX"
                  class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:outline-none focus:border-[#f27a1a] transition-colors"
                  :class="{ 'border-red-500': form.errors.phone }"
                />
                <p v-if="form.errors.phone" class="text-red-500 text-sm mt-1">{{ form.errors.phone }}</p>
              </div>
            </div>
          </div>

          <!-- Adresse de livraison -->
          <div class="bg-white rounded-lg p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
              <i class="fas fa-map-marker-alt text-[#f27a1a]"></i>
              Adresse de livraison
            </h2>
            <div class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Adresse <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.address"
                  type="text"
                  required
                  placeholder="123 Rue Principale"
                  class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:outline-none focus:border-[#f27a1a] transition-colors"
                  :class="{ 'border-red-500': form.errors.address }"
                />
                <p v-if="form.errors.address" class="text-red-500 text-sm mt-1">{{ form.errors.address }}</p>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    Ville <span class="text-red-500">*</span>
                  </label>
                  <input
                    v-model="form.city"
                    type="text"
                    required
                    placeholder="Cotonou"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:outline-none focus:border-[#f27a1a] transition-colors"
                    :class="{ 'border-red-500': form.errors.city }"
                  />
                  <p v-if="form.errors.city" class="text-red-500 text-sm mt-1">{{ form.errors.city }}</p>
                </div>

                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">
                    Code postal <span class="text-red-500">*</span>
                  </label>
                  <input
                    v-model="form.postal_code"
                    type="text"
                    required
                    placeholder="00229"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:outline-none focus:border-[#f27a1a] transition-colors"
                    :class="{ 'border-red-500': form.errors.postal_code }"
                  />
                  <p v-if="form.errors.postal_code" class="text-red-500 text-sm mt-1">{{ form.errors.postal_code }}</p>
                </div>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Pays <span class="text-red-500">*</span>
                </label>
                <select
                  v-model="form.country"
                  required
                  class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:outline-none focus:border-[#f27a1a] transition-colors"
                  :class="{ 'border-red-500': form.errors.country }"
                >
                  <option value="Benin">Bénin</option>
                  <option value="Togo">Togo</option>
                  <option value="Nigeria">Nigeria</option>
                  <option value="Ghana">Ghana</option>
                  <option value="Burkina Faso">Burkina Faso</option>
                  <option value="Senegal">Sénégal</option>
                  <option value="Ivory Coast">Côte d'Ivoire</option>
                </select>
                <p v-if="form.errors.country" class="text-red-500 text-sm mt-1">{{ form.errors.country }}</p>
              </div>
            </div>
          </div>

          <!-- Notes complémentaires -->
          <div class="bg-white rounded-lg p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
              <i class="fas fa-comment text-[#f27a1a]"></i>
              Notes complémentaires <span class="text-sm font-normal text-gray-500">(optionnel)</span>
            </h2>
            <textarea
              v-model="form.notes"
              rows="4"
              placeholder="Ajoutez des instructions particulières pour votre commande…"
              class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:outline-none focus:border-[#f27a1a] transition-colors resize-none"
            ></textarea>
          </div>

          <!-- Mode de paiement -->
          <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-lg p-6">
            <div class="flex items-start gap-3">
              <i class="fas fa-info-circle text-blue-600 text-xl mt-1"></i>
              <div>
                <h3 class="font-bold text-blue-900 mb-2">Mode de paiement : Virement bancaire</h3>
                <p class="text-sm text-blue-800 leading-relaxed">
                  Après avoir passé votre commande, vous recevrez les coordonnées bancaires et votre numéro de commande unique.
                  Veuillez effectuer le virement dans les 48 heures pour confirmer votre commande.
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Colonne droite : récapitulatif -->
        <div class="lg:col-span-1">
          <div class="bg-white rounded-lg p-6 sticky top-24 space-y-6">
            <h2 class="text-xl font-bold text-gray-900">Récapitulatif</h2>

            <!-- Articles -->
            <div class="space-y-3 max-h-64 overflow-y-auto pr-2">
              <div
                v-for="item in cartItems"
                :key="item.id"
                class="flex gap-3 pb-3 border-b border-gray-200 last:border-0"
              >
                <img
                  :src="getProductImage(item)"
                  :alt="item.name"
                  class="w-16 h-20 object-cover rounded-lg"
                />
                <div class="flex-1 min-w-0">
                  <h4 class="text-sm font-medium text-gray-900 line-clamp-2 mb-1">{{ item.name }}</h4>
                  <div class="text-xs text-gray-600 space-y-0.5">
                    <p v-if="item.size">Taille : {{ item.size }}</p>
                    <p v-if="item.color">Couleur : {{ item.color }}</p>
                    <p>Qté : {{ item.quantity }} × {{ formatPrice(item.price) }}</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Code promo -->
            <div class="pt-4 border-t border-gray-200">
              <div
                v-if="activePromoCode && !promoState.applied && form.promo_code"
                class="mb-3 flex items-center gap-2 bg-orange-50 border border-orange-200
                       rounded-lg px-3 py-2 text-xs text-orange-700"
              >
                <i class="fas fa-tag text-orange-500 flex-shrink-0"></i>
                <span>
                  Code <strong>{{ activePromoCode.code }}</strong> pré-rempli —
                  <template v-if="activePromoCode.type === 'percentage'">
                    économisez {{ activePromoCode.value }}%
                  </template>
                  <template v-else>
                    économisez {{ formatPrice(activePromoCode.value) }}
                  </template>
                </span>
              </div>

              <label class="block text-sm font-medium text-gray-700 mb-2">Code promo</label>

              <div v-if="!promoState.applied" class="flex gap-2">
                <input
                  v-model="form.promo_code"
                  type="text"
                  placeholder="Entrer un code"
                  class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm
                         focus:outline-none focus:border-[#f27a1a]"
                  :disabled="promoState.applying"
                />
                <button
                  @click="applyPromoCode"
                  :disabled="!form.promo_code.trim() || promoState.applying"
                  class="px-4 py-2 bg-gray-900 text-white rounded-lg text-sm font-medium
                         hover:bg-gray-800 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  {{ promoState.applying ? 'Application…' : 'Appliquer' }}
                </button>
              </div>

              <div v-else class="bg-green-50 border border-green-200 rounded-lg p-3 flex items-center justify-between">
                <div class="flex items-center gap-2 text-sm">
                  <i class="fas fa-check-circle text-green-600"></i>
                  <span class="text-green-800 font-medium">{{ form.promo_code }}</span>
                </div>
                <button @click="removePromoCode" class="text-red-600 hover:text-red-700 text-sm">
                  <i class="fas fa-times"></i>
                </button>
              </div>

              <p v-if="promoState.error" class="text-red-500 text-sm mt-2">{{ promoState.error }}</p>
              <p v-if="promoState.message" class="text-green-600 text-sm mt-2">{{ promoState.message }}</p>
            </div>

            <!-- Détail des montants -->
            <div class="space-y-3 pt-4 border-t border-gray-200">
              <div class="flex justify-between text-sm">
                <span class="text-gray-600">Sous-total</span>
                <span class="font-medium text-gray-900">{{ formatPrice(summary.subtotal) }}</span>
              </div>
              <div class="flex justify-between text-sm">
                <span class="text-gray-600">Livraison</span>
                <span class="font-medium" :class="summary.shipping === 0 ? 'text-green-600' : 'text-gray-900'">
                  {{ summary.shipping === 0 ? 'GRATUITE' : formatPrice(summary.shipping) }}
                </span>
              </div>
              <div class="flex justify-between text-sm">
                <span class="text-gray-600">TVA (20%)</span>
                <span class="font-medium text-gray-900">{{ formatPrice(summary.tax) }}</span>
              </div>
              <div v-if="promoState.discount > 0" class="flex justify-between text-sm">
                <span class="text-gray-600">Remise</span>
                <span class="font-medium text-green-600">-{{ formatPrice(promoState.discount) }}</span>
              </div>
            </div>

            <!-- Total -->
            <div class="flex justify-between items-center pt-4 border-t-2 border-gray-900">
              <span class="text-lg font-bold text-gray-900">Total</span>
              <span class="text-2xl font-bold" style="color: #f27a1a;">{{ formatPrice(finalTotal) }}</span>
            </div>

            <!-- Bouton commander -->
            <button
              @click="submitOrder"
              :disabled="form.processing"
              class="w-full bg-[#f27a1a] text-white py-3 rounded-lg font-semibold hover:bg-[#e06910]
                     transition-colors disabled:opacity-50 disabled:cursor-not-allowed
                     flex items-center justify-center gap-2"
            >
              <i v-if="form.processing" class="fas fa-spinner fa-spin"></i>
              <i v-else class="fas fa-lock"></i>
              <span>{{ form.processing ? 'Traitement en cours…' : 'Confirmer la commande' }}</span>
            </button>

            <!-- ─── Mention CGV avec lien ───────────────────────────────────── -->
            <p class="text-xs text-gray-500 text-center leading-relaxed">
              En confirmant votre commande, vous acceptez nos
              <Link
                :href="route('conditions')"
                class="underline hover:text-[#f27a1a] transition-colors font-medium"
                target="_blank"
              >
                conditions générales de vente
              </Link>.
            </p>
            <!-- ─────────────────────────────────────────────────────────────── -->

            <!-- Badges de confiance -->
            <div class="pt-4 border-t border-gray-200 space-y-2">
              <div class="flex items-center gap-2 text-sm text-gray-600">
                <i class="fas fa-lock text-green-600"></i>
                <span>Paiement sécurisé</span>
              </div>
              <div class="flex items-center gap-2 text-sm text-gray-600">
                <i class="fas fa-shield-alt text-blue-600"></i>
                <span>Vos données sont protégées</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.overflow-y-auto::-webkit-scrollbar { width: 6px; }
.overflow-y-auto::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
.overflow-y-auto::-webkit-scrollbar-thumb { background: #888; border-radius: 10px; }
.overflow-y-auto::-webkit-scrollbar-thumb:hover { background: #555; }
</style>