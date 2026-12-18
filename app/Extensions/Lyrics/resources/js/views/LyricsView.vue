<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { PixelyPageHeader, PixelyCard, PixelyEmptyState } from '@design-system'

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
  <div>
    <PixelyPageHeader
      :title="$t('lyrics.ui.title.administration_lyrics_lyrica_engine', 'Administration - Lyrics (Lyrica Engine)')"
    />

    <PixelyCard accent="core">
      <div class="text-subtitle-1 font-weight-bold mb-3">{{ $t('lyrics.ui.title.cached_aggregated_lyrics', 'Paroles en cache / agrégées') }}</div>
      <p v-if="loading" class="text-medium-emphasis py-4 text-center">
        {{ $t('lyrics.ui.msg.loading', 'Chargement...') }}
      </p>
      <PixelyEmptyState
        v-else-if="items.length === 0"
        icon="mdi-music-note-outline"
        title="No cached lyrics found"
      />
      <div
        v-else
        v-for="(item, idx) in items"
        :key="idx"
        class="mb-4"
      >
        <h3 class="text-subtitle-2 font-weight-bold mb-2">{{ $t('lyrics.ui.title.title_artist_source_source', ':title - :artist (Source: :source)', { title: item.title, artist: item.artist, source: item.source }) }}</h3>
        <pre style="white-space: pre-wrap; font-family: inherit;" class="text-body-2">{{ item.lyrics }}</pre>
      </div>
    </PixelyCard>
  </div>
</template>
