<script setup lang="ts">
/**
 * Theme-aware SVG illustrations for 404, 500 errors and empty-data states.
 */
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    type?: '404' | '500' | 'empty' | 'error'
    title?: string
    description?: string
    actionLabel?: string
  }>(),
  {
    type: 'empty',
    title: '',
    description: '',
    actionLabel: '',
  },
)

const emit = defineEmits<{ (e: 'action'): void }>()

const defaultTitle = computed(() => {
  if (props.title) return props.title
  switch (props.type) {
    case '404': return 'Page introuvable (404)'
    case '500': return 'Erreur serveur (500)'
    case 'error': return 'Une erreur est survenue'
    case 'empty': default: return 'Aucune donnée disponible'
  }
})

const defaultDescription = computed(() => {
  if (props.description) return props.description
  switch (props.type) {
    case '404': return 'La page que vous recherchez n\'existe pas ou a été déplacée.'
    case '500': return 'Nos serveurs rencontrent un problème technique momentané.'
    case 'error': return 'Impossible de charger le contenu demandé pour le moment.'
    case 'empty': default: return 'Il n\'y a aucun élément à afficher pour le moment.'
  }
})
</script>

<template>
  <div class="pixely-chromablue-state text-center py-12 px-6">
    <div class="chromablue-illustration-container mb-6 mx-auto">
      <!-- Theme-colored SVG illustration selected by the current state type. -->
      <svg
        v-if="type === '404'"
        viewBox="0 0 320 220"
        class="chromablue-svg"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
      >
        <defs>
          <linearGradient
            id="cb-blue"
            x1="0"
            y1="0"
            x2="320"
            y2="220"
            gradientUnits="userSpaceOnUse"
          >
            <stop
              offset="0%"
              stop-color="rgb(var(--v-theme-primary-hover))"
            />
            <stop
              offset="50%"
              stop-color="rgb(var(--v-theme-primary))"
            />
            <stop
              offset="100%"
              stop-color="rgb(var(--v-theme-primary-light))"
            />
          </linearGradient>
          <linearGradient
            id="cb-glow"
            x1="160"
            y1="40"
            x2="160"
            y2="180"
            gradientUnits="userSpaceOnUse"
          >
            <stop
              offset="0%"
              stop-color="rgb(var(--v-theme-primary-light))"
              stop-opacity="0.4"
            />
            <stop
              offset="100%"
              stop-color="rgb(var(--v-theme-primary-hover))"
              stop-opacity="0.05"
            />
          </linearGradient>
        </defs>
        <!-- Background Glow -->
        <ellipse
          cx="160"
          cy="120"
          rx="110"
          ry="70"
          fill="url(#cb-glow)"
        />
        <!-- Tech Server / Monitor frame -->
        <rect
          x="70"
          y="50"
          width="180"
          height="120"
          rx="12"
          fill="url(#cb-blue)"
          opacity="0.92"
        />
        <rect
          x="85"
          y="65"
          width="150"
          height="85"
          rx="6"
          fill="#0f172a"
        />
        <!-- 404 Text inside monitor -->
        <text
          x="160"
          y="122"
          font-family="system-ui, sans-serif"
          font-weight="900"
          font-size="38"
          fill="rgb(var(--v-theme-primary-light))"
          text-anchor="middle"
        >404</text>
        <circle
          cx="105"
          cy="80"
          r="4"
          fill="rgb(var(--v-theme-error))"
        />
        <circle
          cx="118"
          cy="80"
          r="4"
          fill="rgb(var(--v-theme-warning))"
        />
        <circle
          cx="131"
          cy="80"
          r="4"
          fill="rgb(var(--v-theme-success))"
        />
        <!-- Stand -->
        <path
          d="M130 170H190L205 195H115L130 170Z"
          fill="url(#cb-blue)"
          opacity="0.8"
        />
        <rect
          x="110"
          y="195"
          width="100"
          height="8"
          rx="4"
          fill="rgb(var(--v-theme-primary-hover))"
        />
        <!-- Floating Nodes -->
        <circle
          cx="50"
          cy="70"
          r="14"
          fill="rgb(var(--v-theme-primary))"
          opacity="0.3"
        />
        <circle
          cx="270"
          cy="140"
          r="18"
          fill="rgb(var(--v-theme-primary-light))"
          opacity="0.25"
        />
        <path
          d="M64 70H85"
          stroke="rgb(var(--v-theme-primary))"
          stroke-width="2"
          stroke-dasharray="4 4"
        />
      </svg>

      <svg
        v-else-if="type === '500'"
        viewBox="0 0 320 220"
        class="chromablue-svg"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
      >
        <defs>
          <linearGradient
            id="cb-blue-500"
            x1="0"
            y1="0"
            x2="320"
            y2="220"
            gradientUnits="userSpaceOnUse"
          >
            <stop
              offset="0%"
              stop-color="rgb(var(--v-theme-primary-hover))"
            />
            <stop
              offset="100%"
              stop-color="rgb(var(--v-theme-primary))"
            />
          </linearGradient>
        </defs>
        <ellipse
          cx="160"
          cy="120"
          rx="100"
          ry="65"
          fill="rgb(var(--v-theme-primary))"
          fill-opacity="0.1"
        />
        <!-- Server Racks -->
        <rect
          x="90"
          y="40"
          width="140"
          height="140"
          rx="10"
          fill="url(#cb-blue-500)"
        />
        <rect
          x="105"
          y="55"
          width="110"
          height="30"
          rx="6"
          fill="#0f172a"
        />
        <rect
          x="105"
          y="95"
          width="110"
          height="30"
          rx="6"
          fill="#0f172a"
        />
        <rect
          x="105"
          y="135"
          width="110"
          height="30"
          rx="6"
          fill="#0f172a"
        />
        <!-- Lights -->
        <circle
          cx="120"
          cy="70"
          r="5"
          fill="rgb(var(--v-theme-error))"
        />
        <circle
          cx="135"
          cy="70"
          r="4"
          fill="rgb(var(--v-theme-primary))"
        />
        <circle
          cx="120"
          cy="110"
          r="5"
          fill="rgb(var(--v-theme-success))"
        />
        <circle
          cx="135"
          cy="110"
          r="4"
          fill="rgb(var(--v-theme-primary))"
        />
        <circle
          cx="120"
          cy="150"
          r="5"
          fill="rgb(var(--v-theme-warning))"
        />
        <circle
          cx="135"
          cy="150"
          r="4"
          fill="rgb(var(--v-theme-primary))"
        />
      </svg>

      <svg
        v-else
        viewBox="0 0 320 220"
        class="chromablue-svg"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
      >
        <defs>
          <linearGradient
            id="cb-empty"
            x1="0"
            y1="0"
            x2="320"
            y2="220"
            gradientUnits="userSpaceOnUse"
          >
            <stop
              offset="0%"
              stop-color="rgb(var(--v-theme-primary))"
            />
            <stop
              offset="100%"
              stop-color="rgb(var(--v-theme-primary-light))"
            />
          </linearGradient>
        </defs>
        <ellipse
          cx="160"
          cy="130"
          rx="90"
          ry="45"
          fill="rgb(var(--v-theme-primary-light))"
          opacity="0.6"
        />
        <!-- Empty Folder / Box -->
        <path
          d="M100 80H140L155 100H220V150H100V80Z"
          fill="rgb(var(--v-theme-primary-hover))"
          opacity="0.85"
        />
        <path
          d="M110 110H210V160H110V110Z"
          fill="rgb(var(--v-theme-primary))"
          opacity="0.9"
        />
        <circle
          cx="160"
          cy="135"
          r="16"
          fill="#ffffff"
          opacity="0.9"
        />
        <path
          d="M152 135H168"
          stroke="rgb(var(--v-theme-primary-hover))"
          stroke-width="3"
          stroke-linecap="round"
        />
        <path
          d="M160 127V143"
          stroke="rgb(var(--v-theme-primary-hover))"
          stroke-width="3"
          stroke-linecap="round"
        />
      </svg>
    </div>

    <h3 class="text-h6 font-weight-bold mb-2 text-primary">
      {{ defaultTitle }}
    </h3>
    <p
      class="text-body-2 text-medium-emphasis mb-6 mx-auto"
      style="max-width: 380px;"
    >
      {{ defaultDescription }}
    </p>

    <v-btn
      v-if="actionLabel"
      color="primary"
      class="font-weight-bold px-6"
      elevation="1"
      @click="emit('action')"
    >
      {{ actionLabel }}
    </v-btn>
  </div>
</template>

<style scoped>
.pixely-chromablue-state {
  width: 100%;
}
.chromablue-illustration-container {
  width: 240px;
  max-width: 100%;
}
.chromablue-svg {
  width: 100%;
  height: auto;
  filter: drop-shadow(0 10px 15px rgba(var(--v-theme-primary-hover), 0.1));
}
</style>
