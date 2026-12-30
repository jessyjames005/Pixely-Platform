<script setup lang="ts">
import { ref } from 'vue'
import { translate as t } from '@shared/plugins/i18n'
import MusicBlindTest from './MusicBlindTest.vue'
import MusicKaraoke from './MusicKaraoke.vue'

type Game = 'karaoke' | 'blindtest'

const emit = defineEmits<{ start: [] }>()
const game = ref<Game | null>(null)
const karaoke = ref<InstanceType<typeof MusicKaraoke> | null>(null)
const blindTest = ref<InstanceType<typeof MusicBlindTest> | null>(null)

const games = [
  {
    id: 'blindtest' as Game, icon: 'mdi-headphones', title: t('music.ui.title.blindtest', 'Blind test'),
    text: t('music.ui.msg.games_blindtest', 'Testez vos connaissances musicales.'),
    action: t('music.ui.action.games_blindtest', 'Jouer au blind test'),
  },
  {
    id: 'karaoke' as Game, icon: 'mdi-microphone-variant', title: t('music.ui.title.karaoke', 'Karaoké'),
    text: t('music.ui.msg.games_karaoke', 'Prenez le micro, seul ou à plusieurs.'),
    action: t('music.ui.action.games_karaoke', 'Faire un karaoké'),
  },
]

function halt(): void {
  karaoke.value?.halt()
  blindTest.value?.halt()
}

function back(): void {
  halt()
  game.value = null
}

defineExpose({ halt })
</script>

<template>
  <v-theme-provider theme="dark" with-background class="mx">
    <template v-if="!game">
      <h2 class="mx-title">{{ $t('music.ui.title.games_choose', 'Choisissez le jeu') }}</h2>
      <p class="mx-slogan">{{ $t('music.ui.msg.games_slogan', 'La musique, c’est encore mieux à plusieurs.') }}</p>
      <div class="mx-cards">
        <button v-for="item in games" :key="item.id" type="button" class="mx-card" :class="item.id" @click="game = item.id">
          <v-icon :icon="item.icon" size="96" class="mx-card-icon" />
          <span class="mx-card-title">{{ item.title }}</span>
          <span class="mx-card-action">{{ item.action }}</span>
          <span class="mx-card-text">{{ item.text }}</span>
        </button>
      </div>
    </template>
    <template v-else>
      <v-btn variant="text" prepend-icon="mdi-arrow-left" class="mb-3" @click="back">
        {{ $t('music.ui.action.games_back', 'Tous les jeux') }}
      </v-btn>
      <MusicKaraoke v-if="game === 'karaoke'" ref="karaoke" @start="emit('start')" />
      <MusicBlindTest v-else ref="blindTest" @start="emit('start')" />
    </template>
  </v-theme-provider>
</template>

<style scoped>
/* Music semantic tokens: the game screens reuse the shared variables with party values. */
.mx {
  --mx-night: #17102b;
  --mx-violet: #8b2cf5;
  --mx-pink: #e0246f;
  --mx-cyan: #22d3ee;
  --ytm-text: #f5f3ff;
  --ytm-muted: #b9b0d6;
  --ytm-surface: #241a40;
  --ytm-hover: #33255a;
  --ytm-border: #4a3a78;
  --music-accent: var(--mx-pink);
  min-height: 100%;
  padding: 24px;
  border-radius: 16px;
  color: var(--ytm-text);
  background: radial-gradient(circle at top, #2d1665, var(--mx-night) 70%);
}
.mx-title { text-align: center; font-size: 2rem; font-weight: 900; text-transform: uppercase; text-shadow: 0 0 16px var(--mx-violet); }
.mx-slogan { text-align: center; color: var(--ytm-muted); margin-bottom: 24px; }
.mx-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(280px, 100%), 1fr)); gap: 24px; max-width: 900px; margin: 0 auto; }
.mx-card { display: flex; flex-direction: column; align-items: center; justify-content: flex-end; gap: 12px; min-height: 380px; padding: 24px; border-radius: 16px; color: #fff; transition: transform .2s, box-shadow .2s; }
.mx-card.blindtest { background: linear-gradient(160deg, #0891d1, #10d99a); }
.mx-card.karaoke { background: linear-gradient(160deg, var(--mx-violet), var(--mx-pink)); }
.mx-card:hover, .mx-card:focus-visible { transform: translateY(-4px); box-shadow: 0 0 32px var(--mx-cyan); }
.mx-card-icon { margin: auto; }
.mx-card-title { font-size: 2rem; font-weight: 900; text-transform: uppercase; }
.mx-card-action { background: #fff; color: #b4135a; font-weight: 800; text-transform: uppercase; padding: 10px 24px; border-radius: 999px; }
.mx-card-text { font-weight: 600; text-shadow: 0 1px 4px rgba(0, 0, 0, .6); }
@media (prefers-reduced-motion: reduce) { .mx-card { transition: none; } .mx-card:hover { transform: none; } }
</style>
