<script setup>
import MainLayout from '@client/Layouts/MainLayout.vue'
import { Link } from '@inertiajs/vue3'
import { ref } from 'vue'

defineOptions({ layout: MainLayout })

const lastUpdated = '18 février 2026'

const sections = [
  {
    id: 'acceptation',
    icon: 'fas fa-file-signature',
    title: '1. Acceptation des conditions',
    content: `En accédant à notre site et en utilisant nos services, vous acceptez sans réserve les présentes conditions générales d'utilisation et de vente. Si vous n'acceptez pas ces conditions, veuillez ne pas utiliser notre site.

Ces conditions s'appliquent à toutes les visites et utilisations du site Trendyol, ainsi qu'à toutes les transactions effectuées via notre plateforme. Nous nous réservons le droit de modifier ces conditions à tout moment. Les modifications entrent en vigueur dès leur publication sur le site. Il vous appartient de les consulter régulièrement.`
  },
  {
    id: 'compte',
    icon: 'fas fa-user-circle',
    title: '2. Création de compte',
    content: `Pour effectuer des achats sur Trendyol, vous pouvez commander en tant qu'invité ou créer un compte personnel. En créant un compte, vous vous engagez à :

— Fournir des informations exactes, complètes et à jour lors de votre inscription.
— Préserver la confidentialité de votre mot de passe et assumer l'entière responsabilité des activités effectuées depuis votre compte.
— Nous notifier immédiatement de toute utilisation non autorisée de votre compte.

Nous nous réservons le droit de suspendre ou supprimer tout compte dont les informations seraient inexactes, frauduleuses ou qui violerait ces conditions.`
  },
  {
    id: 'commandes',
    icon: 'fas fa-shopping-bag',
    title: '3. Commandes et prix',
    content: `Toutes les commandes passées sur Trendyol constituent une offre d'achat ferme de votre part. La vente n'est définitivement conclue qu'après confirmation de notre part par email.

Les prix affichés sont en Euros (EUR), toutes taxes comprises (TTC), sauf indication contraire. Les frais de livraison sont indiqués séparément avant la validation de votre commande. Nous nous réservons le droit de modifier nos prix à tout moment, mais les produits vous seront facturés au tarif en vigueur au moment de la validation de votre commande.

En cas d'erreur manifeste de prix (prix aberrant par rapport au prix habituel du marché), nous nous réservons le droit d'annuler la commande concernée, même après confirmation, et d'en informer le client.`
  },
  {
    id: 'paiement',
    icon: 'fas fa-credit-card',
    title: '4. Paiement',
    content: `Le règlement des commandes s'effectue par virement bancaire. Après validation de votre commande, vous recevrez par email les coordonnées bancaires nécessaires ainsi que votre numéro de commande unique.

Le paiement doit être effectué dans un délai de 48 heures suivant la réception de ces informations. Au-delà de ce délai, votre commande sera automatiquement annulée. Votre commande sera traitée et expédiée dès réception et confirmation de votre virement par notre service comptable, ce qui peut prendre 1 à 3 jours ouvrés supplémentaires.

Trendyol ne stocke aucune information bancaire personnelle.`
  },
  {
    id: 'livraison',
    icon: 'fas fa-truck',
    title: '5. Livraison',
    content: `Nous livrons actuellement dans les pays suivants : Bénin, Togo, Nigeria, Ghana, Burkina Faso, Sénégal et Côte d'Ivoire. Les délais de livraison varient de 3 à 7 jours ouvrés selon votre localisation et peuvent être allongés lors de périodes de forte activité.

La livraison est offerte pour toute commande d'un montant supérieur ou égal à 50€. En dessous de ce seuil, des frais de livraison s'appliquent et vous sont communiqués lors du passage de commande.

Trendyol ne peut être tenu responsable des retards de livraison dus à des événements indépendants de sa volonté (grèves, catastrophes naturelles, blocages douaniers, etc.).`
  },
  {
    id: 'retours',
    icon: 'fas fa-undo',
    title: '6. Retours et remboursements',
    content: `Vous disposez d'un délai de 30 jours à compter de la réception de votre commande pour retourner un article, à condition que celui-ci soit dans son état d'origine, non utilisé, non lavé, et accompagné de son emballage d'origine.

Pour initier un retour, contactez notre service client en précisant votre numéro de commande et la raison du retour. Les frais de retour sont à votre charge, sauf en cas d'erreur de notre part (mauvais article, article défectueux).

Le remboursement sera effectué dans un délai de 14 jours suivant la réception et vérification de l'article retourné, par virement bancaire sur votre compte.`
  },
  {
    id: 'propriete-intellectuelle',
    icon: 'fas fa-copyright',
    title: '7. Propriété intellectuelle',
    content: `L'ensemble du contenu du site Trendyol (textes, images, logos, graphismes, icônes, sons, logiciels, etc.) est la propriété exclusive de Trendyol ou de ses partenaires et est protégé par les lois nationales et internationales relatives à la propriété intellectuelle.

Toute reproduction, représentation, modification, publication, adaptation ou exploitation de tout ou partie des éléments du site, quel que soit le moyen ou le procédé utilisé, est interdite sans l'autorisation écrite préalable de Trendyol. Toute utilisation non autorisée du site ou de son contenu constitue une contrefaçon et est susceptible d'entraîner des poursuites judiciaires.`
  },
  {
    id: 'donnees-personnelles',
    icon: 'fas fa-shield-alt',
    title: '8. Données personnelles',
    content: `Trendyol s'engage à protéger la vie privée de ses utilisateurs conformément aux réglementations applicables en matière de protection des données personnelles.

Les informations collectées lors de votre utilisation de notre site (nom, adresse email, adresse de livraison, téléphone) sont utilisées exclusivement pour le traitement de vos commandes, l'amélioration de nos services et, avec votre consentement, pour vous envoyer des communications commerciales.

Vous disposez d'un droit d'accès, de rectification, de suppression et de portabilité de vos données. Pour exercer ces droits, contactez-nous à l'adresse indiquée dans la rubrique Contact. Nous ne vendons ni ne partageons vos données avec des tiers à des fins commerciales.`
  },
  {
    id: 'cookies',
    icon: 'fas fa-cookie-bite',
    title: '9. Cookies',
    content: `Notre site utilise des cookies pour améliorer votre expérience de navigation, mémoriser vos préférences, analyser notre trafic et personnaliser les contenus qui vous sont présentés.

Les cookies strictement nécessaires au fonctionnement du site sont déposés sans votre consentement préalable. Pour les cookies analytiques et de personnalisation, votre accord est requis. Vous pouvez paramétrer vos préférences à tout moment via le lien "Paramètres des cookies" en bas de page.

La désactivation de certains cookies peut affecter votre expérience de navigation sur notre site.`
  },
  {
    id: 'responsabilite',
    icon: 'fas fa-balance-scale',
    title: '10. Limitation de responsabilité',
    content: `Trendyol s'efforce de maintenir son site accessible et fonctionnel en permanence, mais ne peut garantir une disponibilité continue. Nous nous réservons le droit d'interrompre l'accès au site pour des raisons de maintenance, de mise à jour ou pour toute autre raison technique.

Dans les limites autorisées par la loi applicable, Trendyol ne peut être tenu responsable des dommages indirects, accessoires ou consécutifs découlant de l'utilisation ou de l'impossibilité d'utiliser nos services.

La responsabilité de Trendyol ne saurait en tout état de cause excéder le montant de la commande à l'origine du litige.`
  },
  {
    id: 'droit-applicable',
    icon: 'fas fa-gavel',
    title: '11. Droit applicable et litiges',
    content: `Les présentes conditions générales sont régies par le droit béninois. En cas de litige relatif à leur interprétation ou à leur exécution, les parties s'engagent à rechercher une solution amiable avant tout recours judiciaire.

À défaut d'accord amiable dans un délai de 30 jours, tout litige sera soumis à la compétence exclusive des tribunaux compétents de Cotonou, Bénin.

Pour toute réclamation, vous pouvez nous contacter via la page Contact ou directement par email à notre adresse de support.`
  },
]

const activeSection = ref(null)

const scrollTo = (id) => {
  const el = document.getElementById(id)
  if (el) {
    el.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}
</script>

<template>
  <div class="bg-gray-50 min-h-screen">

    <!-- Hero -->
    <div class="relative overflow-hidden bg-gray-900">
      <div class="absolute inset-0 opacity-5">
        <div class="absolute top-0 left-0 w-full h-full" style="background-image: repeating-linear-gradient(45deg, #f27a1a 0, #f27a1a 1px, transparent 0, transparent 50%); background-size: 20px 20px;"></div>
      </div>

      <div class="relative max-w-[1400px] mx-auto px-4 md:px-6 py-16 md:py-20">
        <div class="flex items-start gap-6">
          <div class="w-16 h-16 rounded-2xl flex-shrink-0 flex items-center justify-center hidden md:flex" style="background: #f27a1a;">
            <i class="fas fa-file-contract text-white text-2xl"></i>
          </div>
          <div>
            <div class="inline-flex items-center gap-2 border border-white/20 rounded-full px-4 py-1.5 mb-4">
              <span class="text-xs font-semibold text-white/60 uppercase tracking-widest">Document officiel</span>
            </div>
            <h1 class="text-3xl md:text-5xl font-black text-white mb-3">Conditions Générales</h1>
            <p class="text-white/60">
              Dernière mise à jour : <span class="text-white/80 font-medium">{{ lastUpdated }}</span>
            </p>
          </div>
        </div>
      </div>
    </div>

    <!-- Contenu principal -->
    <div class="max-w-[1400px] mx-auto px-4 md:px-6 py-10">
      <div class="flex gap-8 items-start">

        <!-- Sommaire desktop -->
        <aside class="hidden xl:block w-64 flex-shrink-0 sticky top-24">
          <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
            <h3 class="text-xs font-bold uppercase tracking-widest text-gray-500 mb-4">Sommaire</h3>
            <nav class="space-y-1">
              <button
                v-for="section in sections"
                :key="section.id"
                @click="scrollTo(section.id)"
                class="w-full text-left text-xs text-gray-600 hover:text-[#f27a1a] py-1.5 px-2 rounded-lg hover:bg-orange-50 transition-colors flex items-center gap-2"
              >
                <i :class="section.icon" class="text-[10px] flex-shrink-0" style="color: #f27a1a;"></i>
                <span class="line-clamp-1">{{ section.title }}</span>
              </button>
            </nav>
          </div>
        </aside>

        <!-- Corps du document -->
        <div class="flex-1 min-w-0">

          <!-- Avertissement intro -->
          <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 mb-8 flex items-start gap-4">
            <i class="fas fa-exclamation-triangle text-amber-500 text-xl flex-shrink-0 mt-0.5"></i>
            <div>
              <p class="font-semibold text-amber-900 mb-1">Veuillez lire attentivement ce document</p>
              <p class="text-sm text-amber-700 leading-relaxed">
                En utilisant le site Trendyol et en passant une commande, vous acceptez les conditions décrites ci-dessous.
                Pour toute question, n'hésitez pas à <Link :href="route('contact')" class="underline font-semibold">nous contacter</Link>.
              </p>
            </div>
          </div>

          <!-- Sections -->
          <div class="space-y-6">
            <div
              v-for="section in sections"
              :key="section.id"
              :id="section.id"
              class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden scroll-mt-28"
            >
              <!-- En-tête de section -->
              <div class="flex items-center gap-4 p-6 border-b border-gray-100">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background: #fff7f0;">
                  <i :class="section.icon" style="color: #f27a1a;"></i>
                </div>
                <h2 class="font-bold text-gray-900 text-lg">{{ section.title }}</h2>
              </div>

              <!-- Contenu -->
              <div class="p-6">
                <div class="text-sm text-gray-600 leading-relaxed whitespace-pre-line">{{ section.content }}</div>
              </div>
            </div>
          </div>

          <!-- Pied de document -->
          <div class="mt-8 bg-gray-900 rounded-2xl p-8 text-center">
            <i class="fas fa-check-circle text-3xl mb-4" style="color: #f27a1a;"></i>
            <h3 class="text-white font-bold text-xl mb-2">Des questions sur nos conditions ?</h3>
            <p class="text-white/60 text-sm mb-6">Notre équipe est disponible pour clarifier tout point de ce document.</p>
            <Link
              :href="route('contact')"
              class="inline-flex items-center gap-2 text-white font-semibold px-6 py-3 rounded-xl transition-all hover:opacity-90"
              style="background: #f27a1a;"
            >
              <i class="fas fa-envelope"></i>
              Nous contacter
            </Link>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.line-clamp-1 {
  display: -webkit-box;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>