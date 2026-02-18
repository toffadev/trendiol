<script setup>
import MainLayout from '@client/Layouts/MainLayout.vue'
import { Link } from '@inertiajs/vue3'

defineOptions({ layout: MainLayout })

const contactEmail = 'contact@trendyol.com'
const supportEmail = 'support@trendyol.com'

const openMailClient = (email = contactEmail, subject = '', body = '') => {
  const params = new URLSearchParams()
  if (subject) params.set('subject', subject)
  if (body) params.set('body', body)
  const query = params.toString()
  window.location.href = `mailto:${email}${query ? '?' + query : ''}`
}

const channels = [
  {
    icon: 'fas fa-envelope',
    title: 'Email général',
    description: 'Pour toute demande de renseignement ou question générale.',
    email: contactEmail,
    subject: 'Demande de renseignement',
    body: 'Bonjour,\n\nJe souhaite obtenir des informations concernant...\n\nCordialement,',
    cta: 'Envoyer un email',
    color: '#f27a1a',
  },
  {
    icon: 'fas fa-headset',
    title: 'Support client',
    description: 'Un problème avec une commande ? Notre équipe support vous aide.',
    email: supportEmail,
    subject: 'Demande de support — Commande',
    body: 'Bonjour,\n\nJ\'ai besoin d\'aide concernant ma commande...\n\nNuméro de commande (si applicable) :\n\nDescription du problème :\n\nCordialement,',
    cta: 'Contacter le support',
    color: '#0f3460',
  },
  {
    icon: 'fas fa-handshake',
    title: 'Partenariats',
    description: 'Vous souhaitez vendre sur Trendyol ou proposer un partenariat ?',
    email: contactEmail,
    subject: 'Proposition de partenariat',
    body: 'Bonjour,\n\nJe souhaite vous soumettre une proposition de partenariat...\n\nNom de la société :\nSecteur d\'activité :\nDescription :\n\nCordialement,',
    cta: 'Proposer un partenariat',
    color: '#10b981',
  },
]

const faqs = [
  {
    question: 'Où est ma commande ?',
    answer: 'Vous pouvez suivre votre commande depuis votre espace compte. Un numéro de suivi vous est envoyé par email dès l\'expédition.'
  },
  {
    question: 'Comment retourner un article ?',
    answer: 'Vous disposez de 30 jours après réception pour retourner un article. Contactez notre support en indiquant votre numéro de commande.'
  },
  {
    question: 'Quels sont les délais de livraison ?',
    answer: 'Les délais varient de 3 à 7 jours ouvrés selon votre localisation. La livraison est gratuite dès 50€ d\'achat.'
  },
  {
    question: 'Comment utiliser un code promo ?',
    answer: 'Lors du paiement, saisissez votre code dans le champ prévu à cet effet et cliquez sur "Appliquer" pour voir la remise s\'appliquer automatiquement.'
  },
]
</script>

<template>
  <div class="bg-gray-50 min-h-screen">

    <!-- Hero -->
    <div class="relative overflow-hidden" style="background: linear-gradient(135deg, #0f3460 0%, #16213e 100%);">
      <div class="absolute inset-0 opacity-10">
        <div class="absolute top-0 right-0 w-96 h-96 rounded-full" style="background: #f27a1a; filter: blur(100px);"></div>
      </div>

      <div class="relative max-w-[1400px] mx-auto px-4 md:px-6 py-20 text-center">
        <div class="inline-flex items-center gap-2 bg-white/10 border border-white/20 rounded-full px-4 py-1.5 mb-6">
          <span class="text-xs font-semibold text-white/80 uppercase tracking-widest">On est là pour vous</span>
        </div>
        <h1 class="text-4xl md:text-5xl font-black text-white mb-4">
          Contactez-nous
        </h1>
        <p class="text-lg text-white/70 max-w-xl mx-auto">
          Choisissez le canal adapté à votre besoin. Notre équipe vous répond sous 24h ouvrées.
        </p>
      </div>

      <div class="absolute bottom-0 left-0 right-0">
        <svg viewBox="0 0 1440 60" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full">
          <path d="M0 60L60 50C120 40 240 20 360 15C480 10 600 20 720 28C840 36 960 40 1080 38C1200 36 1320 28 1380 24L1440 20V60H0Z" fill="#f9fafb"/>
        </svg>
      </div>
    </div>

    <!-- Canaux de contact -->
    <section class="max-w-[1400px] mx-auto px-4 md:px-6 py-16">
      <div class="grid md:grid-cols-3 gap-6">
        <div
          v-for="channel in channels"
          :key="channel.title"
          class="bg-white rounded-2xl p-8 border border-gray-100 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 flex flex-col"
        >
          <!-- Icône -->
          <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-6 flex-shrink-0"
               :style="`background: ${channel.color}18;`">
            <i :class="channel.icon" class="text-xl" :style="`color: ${channel.color};`"></i>
          </div>

          <h3 class="text-xl font-bold text-gray-900 mb-2">{{ channel.title }}</h3>
          <p class="text-gray-500 text-sm leading-relaxed mb-6 flex-1">{{ channel.description }}</p>

          <!-- Adresse visible -->
          <div class="flex items-center gap-2 text-sm text-gray-400 mb-6 font-mono bg-gray-50 rounded-lg px-3 py-2 border border-gray-200">
            <i class="fas fa-at text-xs"></i>
            <span class="truncate">{{ channel.email }}</span>
          </div>

          <!-- Bouton principal -->
          <button
            @click="openMailClient(channel.email, channel.subject, channel.body)"
            class="w-full flex items-center justify-center gap-2 py-3.5 px-5 rounded-xl font-semibold text-white transition-all hover:opacity-90 hover:shadow-md active:scale-95"
            :style="`background: ${channel.color};`"
          >
            <i class="fas fa-paper-plane text-sm"></i>
            {{ channel.cta }}
          </button>
        </div>
      </div>

      <!-- Note explicative -->
      <div class="mt-8 bg-blue-50 border border-blue-200 rounded-2xl p-5 flex items-start gap-4">
        <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center flex-shrink-0 mt-0.5">
          <i class="fas fa-info text-blue-600 text-sm"></i>
        </div>
        <div>
          <p class="font-semibold text-blue-900 mb-1">Comment ça fonctionne ?</p>
          <p class="text-sm text-blue-700 leading-relaxed">
            En cliquant sur l'un des boutons ci-dessus, votre application email par défaut s'ouvrira automatiquement
            (Outlook, Apple Mail, Gmail, etc.) avec l'adresse et le sujet déjà renseignés.
            Il ne vous reste plus qu'à compléter votre message et l'envoyer !
          </p>
        </div>
      </div>
    </section>

    <!-- FAQ -->
    <section class="bg-white py-16">
      <div class="max-w-[1400px] mx-auto px-4 md:px-6">
        <div class="max-w-2xl mx-auto">
          <div class="text-center mb-10">
            <span class="text-sm font-bold uppercase tracking-widest mb-3 block" style="color: #f27a1a;">Avant de nous écrire</span>
            <h2 class="text-3xl font-black text-gray-900">Questions fréquentes</h2>
          </div>

          <div class="space-y-4">
            <details
              v-for="faq in faqs"
              :key="faq.question"
              class="group bg-gray-50 rounded-xl border border-gray-200 overflow-hidden"
            >
              <summary class="flex items-center justify-between px-5 py-4 cursor-pointer font-semibold text-gray-900 select-none list-none hover:bg-gray-100 transition-colors">
                <span>{{ faq.question }}</span>
                <i class="fas fa-chevron-down text-gray-400 text-sm transition-transform group-open:rotate-180 flex-shrink-0 ml-3"></i>
              </summary>
              <div class="px-5 pb-4 text-sm text-gray-600 leading-relaxed border-t border-gray-200 pt-4">
                {{ faq.answer }}
              </div>
            </details>
          </div>

          <div class="text-center mt-10">
            <p class="text-gray-500 text-sm mb-4">Vous ne trouvez pas la réponse à votre question ?</p>
            <button
              @click="openMailClient(contactEmail, 'Question — FAQ')"
              class="inline-flex items-center gap-2 font-semibold text-white px-6 py-3 rounded-xl transition-all hover:opacity-90"
              style="background: #f27a1a;"
            >
              <i class="fas fa-envelope"></i>
              Nous poser votre question par email
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Informations pratiques -->
    <section class="max-w-[1400px] mx-auto px-4 md:px-6 py-16">
      <div class="grid md:grid-cols-3 gap-6 text-center">
        <div class="p-6">
          <div class="w-12 h-12 rounded-full mx-auto mb-3 flex items-center justify-center" style="background: #fff7f0;">
            <i class="fas fa-clock" style="color: #f27a1a;"></i>
          </div>
          <h4 class="font-bold text-gray-900 mb-1">Horaires de support</h4>
          <p class="text-sm text-gray-500">Lundi – Vendredi : 8h – 20h<br>Samedi : 9h – 17h</p>
        </div>
        <div class="p-6">
          <div class="w-12 h-12 rounded-full mx-auto mb-3 flex items-center justify-center" style="background: #fff7f0;">
            <i class="fas fa-reply" style="color: #f27a1a;"></i>
          </div>
          <h4 class="font-bold text-gray-900 mb-1">Délai de réponse</h4>
          <p class="text-sm text-gray-500">Nous répondons sous 24h ouvrées en moyenne, souvent bien plus vite.</p>
        </div>
        <div class="p-6">
          <div class="w-12 h-12 rounded-full mx-auto mb-3 flex items-center justify-center" style="background: #fff7f0;">
            <i class="fas fa-language" style="color: #f27a1a;"></i>
          </div>
          <h4 class="font-bold text-gray-900 mb-1">Langues</h4>
          <p class="text-sm text-gray-500">Nous répondons en Français et en Anglais selon votre préférence.</p>
        </div>
      </div>
    </section>

  </div>
</template>

<style scoped>
details summary::-webkit-details-marker { display: none; }
</style>