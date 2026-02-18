<script setup>
import { ref, computed } from 'vue'
import { useForm, Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import MainLayout from '@client/Layouts/MainLayout.vue'

defineOptions({ layout: MainLayout })

// Inertia form helper — handles CSRF, errors, loading state automatically
const form = useForm({
  pseudo: '',
  email: '',
  password: '',
  password_confirmation: '',
  terms: false,
  newsletter_subscribed: false,
})

// UI state
const showPassword = ref(false)
const showConfirmPassword = ref(false)

// Password strength
const passwordStrength = computed(() => {
  const pwd = form.password
  if (!pwd) return { score: 0, color: '', width: '0%', label: '' }

  let score = 0
  if (pwd.length >= 8) score++
  if (/[a-z]/.test(pwd) && /[A-Z]/.test(pwd)) score++
  if (/[0-9]/.test(pwd)) score++
  if (/[^a-zA-Z0-9]/.test(pwd)) score++

  const map = [
    { color: '#ef4444', width: '25%', label: 'Very weak' },
    { color: '#f59e0b', width: '50%', label: 'Weak' },
    { color: '#eab308', width: '75%', label: 'Good' },
    { color: '#22c55e', width: '100%', label: 'Strong' },
  ]

  return { score, ...map[score - 1] ?? map[0] }
})

const passwordsMatch = computed(() => {
  return form.password_confirmation
    ? form.password === form.password_confirmation
    : null
})

const handleSubmit = () => {
  form.post(route('auth.register.store'), {
    onFinish: () => form.reset('password', 'password_confirmation'),
  })
}

const signUpWithGoogle = () => {
  window.location.href = route('auth.google')
}
</script>

<template>
  <div class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-md mx-auto px-4">
      <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">

        <!-- Header -->
        <div class="p-8 text-white text-center" style="background: linear-gradient(to right, #f27a1a, #ea580c);">
          <h1 class="text-3xl font-bold mb-2">Inscription</h1>
          <p class="text-orange-100 text-sm">Créez votre compte et commencez à faire du shopping</p>
        </div>

        <!-- Form Body -->
        <div class="p-8">

          <!-- Google Sign Up -->
          <button
            type="button"
            @click="signUpWithGoogle"
            class="w-full flex items-center justify-center gap-3 border-2 border-gray-200 rounded-lg py-3 px-4 font-medium text-gray-700 hover:bg-gray-50 hover:shadow-md hover:-translate-y-px transition-all duration-200"
          >
            <svg width="20" height="20" viewBox="0 0 20 20">
              <path fill="#4285F4" d="M19.6 10.23c0-.82-.1-1.42-.25-2.05H10v3.72h5.5c-.15.96-.74 2.31-2.04 3.22v2.45h3.16c1.89-1.73 2.98-4.3 2.98-7.34z"/>
              <path fill="#34A853" d="M13.46 15.13c-.83.59-1.96 1-3.46 1-2.64 0-4.88-1.74-5.68-4.15H1.07v2.52C2.72 17.75 6.09 20 10 20c2.7 0 4.96-.89 6.62-2.42l-3.16-2.45z"/>
              <path fill="#FBBC05" d="M3.99 10c0-.69.12-1.35.32-1.97V5.51H1.07A9.973 9.973 0 000 10c0 1.61.39 3.14 1.07 4.49l3.24-2.52c-.2-.62-.32-1.28-.32-1.97z"/>
              <path fill="#EA4335" d="M10 3.88c1.88 0 3.13.81 3.85 1.48l2.84-2.76C14.96.99 12.7 0 10 0 6.09 0 2.72 2.25 1.07 5.51l3.24 2.52C5.12 5.62 7.36 3.88 10 3.88z"/>
            </svg>
            S'inscrire avec Google
          </button>

          <!-- Divider -->
          <div class="flex items-center gap-4 my-6">
            <hr class="flex-1 border-gray-200" />
            <span class="text-sm text-gray-500">ou</span>
            <hr class="flex-1 border-gray-200" />
          </div>

          <!-- Registration Form -->
          <form @submit.prevent="handleSubmit" novalidate>

            <!-- Pseudo -->
            <div class="mb-4">
              <label for="pseudo" class="block text-sm font-medium text-gray-700 mb-2">
                Pseudonyme
              </label>
              <div class="relative">
                <i class="fas fa-user absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                <input
                  id="pseudo"
                  v-model="form.pseudo"
                  type="text"
                  autocomplete="pseudo"
                  placeholder=" Dupont"
                  :class="[
                    'w-full pl-11 pr-4 py-3 border rounded-lg text-sm focus:outline-none transition-all duration-200',
                    form.errors.pseudo
                      ? 'border-red-400 focus:ring-2 focus:ring-red-100'
                      : 'border-gray-300 focus:border-[#f27a1a] focus:ring-2 focus:ring-orange-100'
                  ]"
                />
              </div>
              <p v-if="form.errors.pseudo" class="text-xs text-red-500 mt-1">{{ form.errors.pseudo }}</p>
            </div>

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
                  autocomplete="new-password"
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
                  class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                >
                  <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                </button>
              </div>

              <!-- Strength bar -->
              <div class="h-1 bg-gray-200 rounded-full mt-2 overflow-hidden">
                <div
                  class="h-full rounded-full transition-all duration-300"
                  :style="{ width: passwordStrength.width, backgroundColor: passwordStrength.color }"
                ></div>
              </div>
              <p v-if="form.password && passwordStrength.label" class="text-xs mt-1" :style="{ color: passwordStrength.color }">
                {{ passwordStrength.label }}
              </p>
              <p v-if="form.errors.password" class="text-xs text-red-500 mt-1">{{ form.errors.password }}</p>
            </div>

            <!-- Confirm Password -->
            <div class="mb-4">
              <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-2">
                Confirmer le mot de passe
              </label>
              <div class="relative">
                <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                <input
                  id="password_confirmation"
                  v-model="form.password_confirmation"
                  :type="showConfirmPassword ? 'text' : 'password'"
                  autocomplete="new-password"
                  placeholder="••••••••"
                  :class="[
                    'w-full pl-11 pr-11 py-3 border rounded-lg text-sm focus:outline-none transition-all duration-200',
                    form.password_confirmation && !passwordsMatch
                      ? 'border-red-400 focus:ring-2 focus:ring-red-100'
                      : 'border-gray-300 focus:border-[#f27a1a] focus:ring-2 focus:ring-orange-100'
                  ]"
                />
                <button
                  type="button"
                  @click="showConfirmPassword = !showConfirmPassword"
                  class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                >
                  <i :class="showConfirmPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                </button>
              </div>
              <p v-if="form.password_confirmation && !passwordsMatch" class="text-xs text-red-500 mt-1">
                Les mots de passe ne correspondent pas
              </p>
            </div>

            <!-- Terms -->
            <div class="mb-4">
              <label class="flex items-start gap-3 cursor-pointer">
                <input
                  v-model="form.terms"
                  type="checkbox"
                  class="mt-0.5 w-4 h-4 rounded accent-[#f27a1a] cursor-pointer"
                />
                <span class="text-sm text-gray-600">
                  J'accepte les
                  <a href="#" class="font-medium hover:underline" style="color: #f27a1a;">conditions d'utilisation</a>
                  et la
                  <a href="#" class="font-medium hover:underline" style="color: #f27a1a;">politique de confidentialité</a>
                </span>
              </label>
            </div>

            <!-- Newsletter -->
            <div class="mb-6">
              <label class="flex items-start gap-3 cursor-pointer">
                <input
                  v-model="form.newsletter_subscribed"
                  type="checkbox"
                  class="mt-0.5 w-4 h-4 rounded accent-[#f27a1a] cursor-pointer"
                />
                <span class="text-sm text-gray-600">
                  Je souhaite recevoir des offres exclusives et des newsletters
                </span>
              </label>
            </div>

            <!-- Submit -->
            <button
              type="submit"
              :disabled="form.processing || !form.terms"
              class="w-full text-white font-semibold py-3 rounded-lg shadow-lg transition-all duration-200 hover:shadow-xl disabled:opacity-50 disabled:cursor-not-allowed"
              style="background-color: #f27a1a;"
              :class="{ 'hover:bg-orange-600': !form.processing && form.terms }"
            >
              <span v-if="form.processing">
                <i class="fas fa-spinner fa-spin mr-2"></i>Création en cours...
              </span>
              <span v-else>Créer mon compte</span>
            </button>
          </form>

          <!-- Login Link -->
          <p class="text-center text-sm text-gray-600 mt-6">
            Vous avez déjà un compte ?
            <Link :href="route('auth.login')" class="font-semibold hover:underline" style="color: #f27a1a;">
              Se connecter
            </Link>
          </p>
        </div>
      </div>
    </div>
  </div>
</template>