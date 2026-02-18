<script setup>
import { useForm, Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { ref } from 'vue'
import MainLayout from '@client/Layouts/MainLayout.vue'

defineOptions({ layout: MainLayout })

const props = defineProps({
  token: { type: String, required: true },
  email: { type: String, required: true },
})

const showPassword = ref(false)
const showConfirmPassword = ref(false)

const form = useForm({
  token: props.token,
  email: props.email,
  password: '',
  password_confirmation: '',
})

const handleSubmit = () => {
  form.post(route('auth.password.update'), {
    onFinish: () => form.reset('password', 'password_confirmation'),
  })
}
</script>

<template>
  <div class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-md mx-auto px-4">
      <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">

        <!-- Header -->
        <div class="p-8 text-white text-center" style="background: linear-gradient(to right, #f27a1a, #ea580c);">
          <h1 class="text-3xl font-bold mb-2">Nouveau mot de passe</h1>
          <p class="text-orange-100 text-sm">Choisissez un nouveau mot de passe sécurisé</p>
        </div>

        <!-- Body -->
        <div class="p-8">
          <form @submit.prevent="handleSubmit" novalidate>

            <!-- Email (readonly) -->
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
                  readonly
                  class="w-full pl-11 pr-4 py-3 border border-gray-200 rounded-lg text-sm bg-gray-50 text-gray-500 cursor-not-allowed"
                />
              </div>
              <p v-if="form.errors.email" class="text-xs text-red-500 mt-1">{{ form.errors.email }}</p>
            </div>

            <!-- Nouveau mot de passe -->
            <div class="mb-4">
              <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                Nouveau mot de passe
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
              <p v-if="form.errors.password" class="text-xs text-red-500 mt-1">{{ form.errors.password }}</p>
            </div>

            <!-- Confirmer mot de passe -->
            <div class="mb-6">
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
                    form.errors.password_confirmation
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
              <p v-if="form.errors.password_confirmation" class="text-xs text-red-500 mt-1">
                {{ form.errors.password_confirmation }}
              </p>
            </div>

            <!-- Submit -->
            <button
              type="submit"
              :disabled="form.processing"
              class="w-full text-white font-semibold py-3 rounded-lg shadow-lg transition-all duration-200 hover:shadow-xl disabled:opacity-50 disabled:cursor-not-allowed"
              style="background-color: #f27a1a;"
            >
              <span v-if="form.processing">
                <i class="fas fa-spinner fa-spin mr-2"></i>Réinitialisation...
              </span>
              <span v-else>Réinitialiser mon mot de passe</span>
            </button>

          </form>

          <!-- Retour connexion -->
          <p class="text-center text-sm text-gray-600 mt-6">
            <Link :href="route('auth.login')" class="font-semibold hover:underline" style="color: #f27a1a;">
              ← Retour à la connexion
            </Link>
          </p>
        </div>

      </div>
    </div>
  </div>
</template>