<script setup>
import { ref, watch, computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const page = usePage()
const show = ref(false)
const message = ref('')
const type = ref('success')
const progressKey = ref(0)

const DURATION = 5000 // ms

const flashMessage = computed(() => {
  const flash = page.props.flash
  if (flash?.success) return { message: flash.success, type: 'success' }
  if (flash?.error)   return { message: flash.error,   type: 'error' }
  if (flash?.warning) return { message: flash.warning, type: 'warning' }
  if (flash?.info)    return { message: flash.info,    type: 'info' }
  return null
})

let autoHideTimer = null

watch(flashMessage, (newFlash) => {
  if (newFlash) {
    // Reset pour permettre une nouvelle animation si plusieurs flashes
    show.value = false
    clearTimeout(autoHideTimer)

    requestAnimationFrame(() => {
      message.value = newFlash.message
      type.value    = newFlash.type
      progressKey.value++
      show.value    = true

      autoHideTimer = setTimeout(() => {
        show.value = false
      }, DURATION)
    })
  }
}, { immediate: true })

const close = () => {
  show.value = false
  clearTimeout(autoHideTimer)
}

// Config par type : icône + couleurs
const typeConfig = computed(() => {
  const configs = {
    success: {
      icon: 'fas fa-check',
      iconBg: '#22c55e',
      borderColor: '#bbf7d0',
      progressColor: '#22c55e',
      label: 'Succès',
    },
    error: {
      icon: 'fas fa-xmark',
      iconBg: '#ef4444',
      borderColor: '#fecaca',
      progressColor: '#ef4444',
      label: 'Erreur',
    },
    warning: {
      icon: 'fas fa-triangle-exclamation',
      iconBg: '#f59e0b',
      borderColor: '#fde68a',
      progressColor: '#f59e0b',
      label: 'Attention',
    },
    info: {
      icon: 'fas fa-info',
      iconBg: '#3b82f6',
      borderColor: '#bfdbfe',
      progressColor: '#3b82f6',
      label: 'Information',
    },
  }
  return configs[type.value] ?? configs.info
})
</script>

<template>
  <Transition name="toast">
    <div
      v-if="show"
      class="toast-wrapper"
      role="alert"
      aria-live="assertive"
    >
      <!-- Carte principale -->
      <div class="toast-card" :style="{ '--border-color': typeConfig.borderColor }">

        <!-- Icône ronde colorée -->
        <div
          class="toast-icon-circle"
          :style="{ backgroundColor: typeConfig.iconBg }"
        >
          <i :class="typeConfig.icon" class="text-white text-sm"></i>
        </div>

        <!-- Contenu textuel -->
        <div class="toast-content">
          <span class="toast-label">{{ typeConfig.label }}</span>
          <p class="toast-message">{{ message }}</p>
        </div>

        <!-- Bouton fermer -->
        <button class="toast-close" @click="close" aria-label="Fermer">
          <i class="fas fa-xmark text-xs"></i>
        </button>

        <!-- Barre de progression -->
        <div class="toast-progress-track">
          <div
            :key="progressKey"
            class="toast-progress-bar"
            :style="{
              '--progress-color': typeConfig.progressColor,
              '--duration': DURATION + 'ms'
            }"
          ></div>
        </div>
      </div>
    </div>
  </Transition>
</template>

<style scoped>
/* ─── Positionnement ─────────────────────────────── */
.toast-wrapper {
  position: fixed;
  top: 1.25rem;
  right: 1.25rem;
  z-index: 9999;
  width: 360px;
  max-width: calc(100vw - 2rem);
}

/* ─── Carte ──────────────────────────────────────── */
.toast-card {
  position: relative;
  display: flex;
  align-items: flex-start;
  gap: 0.875rem;
  padding: 1rem 1rem 1.25rem;
  background: rgba(255, 255, 255, 0.97);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  border: 1px solid var(--border-color);
  border-radius: 14px;
  box-shadow:
    0 4px 6px -1px rgba(0, 0, 0, 0.07),
    0 10px 25px -5px rgba(0, 0, 0, 0.1),
    0 0 0 1px rgba(255, 255, 255, 0.8) inset;
  overflow: hidden;
}

/* ─── Icône ──────────────────────────────────────── */
.toast-icon-circle {
  flex-shrink: 0;
  width: 2rem;
  height: 2rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-top: 1px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

/* ─── Texte ──────────────────────────────────────── */
.toast-content {
  flex: 1;
  min-width: 0;
}

.toast-label {
  display: block;
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #9ca3af;
  margin-bottom: 0.2rem;
}

.toast-message {
  font-size: 0.875rem;
  font-weight: 500;
  color: #111827;
  line-height: 1.45;
  margin: 0;
  word-break: break-word;
}

/* ─── Bouton fermer ──────────────────────────────── */
.toast-close {
  flex-shrink: 0;
  width: 1.5rem;
  height: 1.5rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: transparent;
  color: #9ca3af;
  border: none;
  cursor: pointer;
  transition: background 0.15s, color 0.15s;
  margin-top: -1px;
}

.toast-close:hover {
  background: #f3f4f6;
  color: #374151;
}

/* ─── Barre de progression ───────────────────────── */
.toast-progress-track {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: #f3f4f6;
}

.toast-progress-bar {
  height: 100%;
  width: 100%;
  background: var(--progress-color);
  transform-origin: left center;
  animation: progress-shrink var(--duration) linear forwards;
  border-radius: 0 2px 2px 0;
}

@keyframes progress-shrink {
  from { transform: scaleX(1); }
  to   { transform: scaleX(0); }
}

/* ─── Animation entrée / sortie ──────────────────── */
.toast-enter-active {
  transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.toast-leave-active {
  transition: all 0.25s cubic-bezier(0.4, 0, 1, 1);
}
.toast-enter-from {
  opacity: 0;
  transform: translateX(calc(100% + 1.5rem)) scale(0.92);
}
.toast-leave-to {
  opacity: 0;
  transform: translateX(calc(100% + 1.5rem)) scale(0.95);
}
</style>