<script setup>
import { ref } from 'vue'
import { useForm, Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import MainLayout from '@client/Layouts/MainLayout.vue'


defineOptions({ layout: MainLayout })

// Props Inertia standard (flash messages, status)
const props = defineProps({
  status: String,
})

// Inertia form helper
const form = useForm({
  email: '',
  password: '',
  remember: false,
})

// UI state
const showPassword = ref(false)
const showForgotModal = ref(false)

// Forgot password form (séparé du form principal)
const forgotForm = useForm({
  email: '',
})

// ✅ Après
const handleLogin = () => {
  form.post(route('auth.login.store'), {
    onFinish: () => form.reset('password'),
  })
}

// ✅ Utilise la nouvelle route auth.password.email (hors middleware guest)
// au lieu de password.email qui était dans un groupe guest pouvant
// parfois bloquer la requête selon l'état de la session.
const handleForgotPassword = () => {
    forgotForm.post(route('auth.password.email'), {
        onSuccess: () => {
            showForgotModal.value = false;
            forgotForm.reset();
        },
    });
};

const signInWithGoogle = () => {
  window.location.href = route('auth.google')
}

const features = [
  { icon: 'fas fa-shipping-fast', label: 'Livraison rapide' },
  { icon: 'fas fa-heart', label: 'Listes favorites' },
  { icon: 'fas fa-tags', label: 'Offres exclusives' },
]
</script>

<template>
  <div class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-md mx-auto px-4">
      <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">

        <!-- Header -->
        <div class="p-8 text-white text-center" style="background: linear-gradient(to right, #f27a1a, #ea580c);">
          <h1 class="text-3xl font-bold mb-2">Connexion</h1>
          <p class="text-orange-100 text-sm">Connectez-vous à votre compte</p>
        </div>

        <!-- Form Body -->
        <div class="p-8">

          <!-- Status message (ex: email de réinitialisation envoyé) -->
          <Transition name="slide-down">
            <div
              v-if="status"
              class="flex items-center gap-2 bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3 rounded-lg mb-4"
            >
              <i class="fas fa-check-circle shrink-0"></i>
              <span>{{ status }}</span>
            </div>
          </Transition>

          <!-- Erreur générale (credentials invalides) -->
          <Transition name="slide-down">
            <div
              v-if="form.errors.email && !form.errors.email.includes('@')"
              class="flex items-center gap-2 bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3 rounded-lg mb-4"
            >
              <i class="fas fa-exclamation-circle shrink-0"></i>
              <span>{{ form.errors.email }}</span>
            </div>
          </Transition>

          <!-- Google Sign In -->
          <button
            type="button"
            @click="signInWithGoogle"
            class="w-full flex items-center justify-center gap-3 border-2 border-gray-200 rounded-lg py-3 px-4 font-medium text-gray-700 hover:bg-gray-50 hover:shadow-md hover:-translate-y-px transition-all duration-200"
          >
            <svg width="20" height="20" viewBox="0 0 20 20">
              <path fill="#4285F4" d="M19.6 10.23c0-.82-.1-1.42-.25-2.05H10v3.72h5.5c-.15.96-.74 2.31-2.04 3.22v2.45h3.16c1.89-1.73 2.98-4.3 2.98-7.34z"/>
              <path fill="#34A853" d="M13.46 15.13c-.83.59-1.96 1-3.46 1-2.64 0-4.88-1.74-5.68-4.15H1.07v2.52C2.72 17.75 6.09 20 10 20c2.7 0 4.96-.89 6.62-2.42l-3.16-2.45z"/>
              <path fill="#FBBC05" d="M3.99 10c0-.69.12-1.35.32-1.97V5.51H1.07A9.973 9.973 0 000 10c0 1.61.39 3.14 1.07 4.49l3.24-2.52c-.2-.62-.32-1.28-.32-1.97z"/>
              <path fill="#EA4335" d="M10 3.88c1.88 0 3.13.81 3.85 1.48l2.84-2.76C14.96.99 12.7 0 10 0 6.09 0 2.72 2.25 1.07 5.51l3.24 2.52C5.12 5.62 7.36 3.88 10 3.88z"/>
            </svg>
            Se connecter avec Google
          </button>

          <!-- Divider -->
          <div class="flex items-center gap-4 my-6">
            <hr class="flex-1 border-gray-200" />
            <span class="text-sm text-gray-500">ou</span>
            <hr class="flex-1 border-gray-200" />
          </div>

          <!-- Login Form -->
          <form @submit.prevent="handleLogin" novalidate>

            <!-- Email -->
            <div class="mb-4">
              <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                Adresse email
              </label>
              <div class="relative">
                <i class="fas fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                <input
                  id="email"
                  v-model="form.email"
                  type="email"
                  autocomplete="email"
                  placeholder="exemple@email.com"
                  :class="[
                    'w-full pl-11 pr-4 py-3 border rounded-lg text-sm focus:outline-none transition-all duration-200',
                    form.errors.email
                      ? 'border-red-400 focus:ring-2 focus:ring-red-100'
                      : 'border-gray-300 focus:border-[#f27a1a] focus:ring-2 focus:ring-orange-100'
                  ]"
                />
              </div>
              <p v-if="form.errors.email" class="text-xs text-red-500 mt-1">{{ form.errors.email }}</p>
            </div>

            <!-- Password -->
            <div class="mb-4">
              <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                Mot de passe
              </label>
              <div class="relative">
                <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                <input
                  id="password"
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="current-password"
                  placeholder="••••••••"
                  :class="[
                    'w-full pl-11 pr-11 py-3 border rounded-lg text-sm focus:outline-none transition-all duration-200',
                    form.errors.password
                      ? 'border-red-400 focus:ring-2 focus:ring-red-100'
                      : 'border-gray-300 focus:border-[#f27a1a] focus:ring-2 focus:ring-orange-100'
                  ]"
                />
                <button
                  type="button"
                  @click="showPassword = !showPassword"
                  class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors"
                >
                  <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                </button>
              </div>
              <p v-if="form.errors.password" class="text-xs text-red-500 mt-1">{{ form.errors.password }}</p>
            </div>

            <!-- Remember me & Forgot password -->
            <div class="flex items-center justify-between mb-6">
              <label class="flex items-center gap-2 cursor-pointer">
                <input
                  v-model="form.remember"
                  type="checkbox"
                  class="w-4 h-4 rounded accent-[#f27a1a] cursor-pointer"
                />
                <span class="text-sm text-gray-600">Se souvenir de moi</span>
              </label>

              <button
                type="button"
                @click="showForgotModal = true"
                class="text-sm font-medium hover:underline transition-colors"
                style="color: #f27a1a;"
              >
                Mot de passe oublié ?
              </button>
            </div>

            <!-- Submit -->
            <button
              type="submit"
              :disabled="form.processing"
              class="w-full text-white font-semibold py-3 rounded-lg shadow-lg transition-all duration-200 hover:shadow-xl disabled:opacity-50 disabled:cursor-not-allowed"
              style="background-color: #f27a1a;"
            >
              <span v-if="form.processing">
                <i class="fas fa-spinner fa-spin mr-2"></i>Connexion en cours...
              </span>
              <span v-else>Se connecter</span>
            </button>
          </form>

          <!-- Sign Up Link -->
          <p class="text-center text-sm text-gray-600 mt-6">
            Vous n'avez pas de compte ?
            <Link :href="route('auth.register')" class="font-semibold hover:underline" style="color: #f27a1a;">
              S'inscrire gratuitement
            </Link>
          </p>

          <!-- Features -->
          <div class="mt-8 pt-8 border-t border-gray-200">
            <p class="text-center text-sm text-gray-500 mb-4">Pourquoi créer un compte ?</p>
            <div class="grid grid-cols-3 gap-3">
              <div
                v-for="feature in features"
                :key="feature.label"
                class="bg-gray-50 rounded-xl p-5 text-center transition-all duration-300 hover:bg-gray-100 hover:-translate-y-0.5"
              >
                <div
                  class="w-12 h-12 rounded-xl flex items-center justify-center mx-auto mb-3"
                  style="background: linear-gradient(135deg, #f27a1a, #ff6b35);"
                >
                  <i :class="[feature.icon, 'text-white text-xl']"></i>
                </div>
                <p class="text-xs font-medium text-gray-700">{{ feature.label }}</p>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <!-- ─── Forgot Password Modal ─── -->
  <Transition name="fade">
    <div
      v-if="showForgotModal"
      class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4"
      @click.self="showForgotModal = false"
    >
      <Transition name="scale-up" appear>
        <div
          v-if="showForgotModal"
          class="bg-white rounded-2xl max-w-md w-full p-8 relative shadow-2xl"
        >
          <!-- Close -->
          <button
            @click="showForgotModal = false"
            class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 transition-colors"
          >
            <i class="fas fa-times text-xl"></i>
          </button>

          <!-- Icon + Title -->
          <div class="text-center mb-6">
            <div class="w-16 h-16 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-4">
              <i class="fas fa-key text-2xl" style="color: #f27a1a;"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-900 mb-2">Mot de passe oublié ?</h3>
            <p class="text-sm text-gray-600">Entrez votre email pour recevoir un lien de réinitialisation</p>
          </div>

          <!-- Success inside modal -->
          <Transition name="slide-down">
            <div
              v-if="forgotForm.wasSuccessful"
              class="flex items-center gap-2 bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3 rounded-lg mb-4"
            >
              <i class="fas fa-check-circle shrink-0"></i>
              <span>Email envoyé ! Vérifiez votre boîte de réception.</span>
            </div>
          </Transition>

          <form @submit.prevent="handleForgotPassword" novalidate>
            <div class="mb-4">
              <label for="reset-email" class="block text-sm font-medium text-gray-700 mb-2">
                Adresse email
              </label>
              <div class="relative">
                <i class="fas fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                <input
                  id="reset-email"
                  v-model="forgotForm.email"
                  type="email"
                  autocomplete="email"
                  placeholder="exemple@email.com"
                  :class="[
                    'w-full pl-11 pr-4 py-3 border rounded-lg text-sm focus:outline-none transition-all duration-200',
                    forgotForm.errors.email
                      ? 'border-red-400 focus:ring-2 focus:ring-red-100'
                      : 'border-gray-300 focus:border-[#f27a1a] focus:ring-2 focus:ring-orange-100'
                  ]"
                />
              </div>
              <p v-if="forgotForm.errors.email" class="text-xs text-red-500 mt-1">{{ forgotForm.errors.email }}</p>
            </div>

            <button
              type="submit"
              :disabled="forgotForm.processing"
              class="w-full text-white font-semibold py-3 rounded-lg transition-all duration-200 hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed"
              style="background-color: #f27a1a;"
            >
              <span v-if="forgotForm.processing">
                <i class="fas fa-spinner fa-spin mr-2"></i>Envoi en cours...
              </span>
              <span v-else>Envoyer le lien de réinitialisation</span>
            </button>
          </form>

          <button
            @click="showForgotModal = false"
            class="w-full mt-3 text-gray-600 font-medium py-3 hover:text-gray-800 transition-colors text-sm"
          >
            Retour à la connexion
          </button>
        </div>
      </Transition>
    </div>
  </Transition>
</template>

<style scoped>
/* Fade overlay */
.fade-enter-active, .fade-leave-active { transition: opacity 0.25s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

/* Modal scale-up */
.scale-up-enter-active { transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.2s ease; }
.scale-up-leave-active { transition: transform 0.2s ease, opacity 0.2s ease; }
.scale-up-enter-from { transform: scale(0.9); opacity: 0; }
.scale-up-leave-to  { transform: scale(0.95); opacity: 0; }

/* Slide-down alerts */
.slide-down-enter-active { transition: all 0.3s ease; }
.slide-down-leave-active { transition: all 0.2s ease; }
.slide-down-enter-from  { transform: translateY(-8px); opacity: 0; }
.slide-down-leave-to    { transform: translateY(-4px); opacity: 0; }
</style>