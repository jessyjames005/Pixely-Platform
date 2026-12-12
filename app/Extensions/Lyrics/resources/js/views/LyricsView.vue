<script setup lang="ts">
import { ref, onMounted } from 'vue'

const items = ref<any[]>([])
const loading = ref(false)

async function fetchLyrics(): Promise<void> {
  loading.value = true
  try {
    const res = await fetch('/api/v1/lyrics?artist=Coldplay&song=Yellow', {
      headers: { 'Accept': 'application/vnd.api+json' }
    })
    if (res.ok) {
      const data = await res.json()
      items.value = [data.data ?? data]
    }
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchLyrics()
})
</script>

<template>
  <div class="pa-4">
    <h1 class="text-h5 font-weight-bold mb-4">
      {{ $t('lyrics.ui.title.administration_lyrics_lyrica_engine', 'Administration - Lyrics (Lyrica Engine)') }}
    </h1>
    <v-card class="pa-4">
      <v-card-title>{{ $t('lyrics.ui.title.cached_aggregated_lyrics', 'Paroles en cache / agrégées') }}</v-card-title>
      <v-card-text>
        <p v-if="loading">
          {{ $t('lyrics.ui.msg.loading', 'Chargement...') }}
        </p>
        <div
          v-for="(item, idx) in items"
          :key="idx"
          class="mb-4"
        >
          <h3>{{ $t('lyrics.ui.title.title_artist_source_source', ':title - :artist (Source: :source)', { title: item.title, artist: item.artist, source: item.source }) }}</h3>
          <pre style="white-space: pre-wrap; font-family: inherit;">{{ item.lyrics }}</pre>
        </div>
      </v-card-text>
    </v-card>
  </div>
</template>
