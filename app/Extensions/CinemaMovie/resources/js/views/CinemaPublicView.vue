<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useApi } from '@shared/composables/useApi'
import { translate as t } from '@shared/plugins/i18n'
import { useCinemaMovieStore } from '../store/cinema-movie.store'

const router = useRouter()
const store = useCinemaMovieStore()
const { loading, execute: fetchPublished } = useApi(store.fetchPublishedMovies ?? store.fetchItems)
const selectedDate = ref(new Date().toISOString().slice(0, 10))

onMounted(async () => {
  await fetchPublished(1, 50)
})
</script>

<template>
  <section class="pa-4 pa-md-8">
    <div class="d-flex align-center justify-space-between mb-8 flex-wrap ga-4">
      <div>
        <h1
          class="text-h4 font-weight-bold mb-1"
          style="color: rgb(var(--v-theme-on-background));"
        >
          {{ t('cinema-movie.cinema-movie.public.title', 'Public Cinema & Screening Agenda') }}
        </h1>
        <p class="text-body-2 text-medium-emphasis">
          {{ $t('cinema-movie.ui.msg.explore_upcoming_movie_screenings_and_reserve', 'Explore upcoming movie screenings and reserve your seats across available theaters.') }}
        </p>
      </div>
      <div class="d-flex align-center ga-3 flex-wrap">
        <v-text-field
          v-model="selectedDate"
          type="date"
          density="compact"
          hide-details
          style="max-width: 220px;"
          :label="t('cinema-movie.cinema-movie.public.filter_date', 'Screening date')"
        />
        <v-btn
          variant="outlined"
          size="small"
          @click="router.push({ name: 'cinema.login' })"
        >
          {{ $t('cinema-movie.ui.action.sign_in', 'Connexion') }}
        </v-btn>
        <v-btn
          color="primary"
          variant="flat"
          size="small"
          @click="router.push({ name: 'cinema.register' })"
        >
          {{ $t('cinema-movie.ui.action.sign_up', 'S\'inscrire') }}
        </v-btn>
      </div>
    </div>

    <v-row>
      <v-col
        v-for="movie in store.items"
        :key="movie.id"
        cols="12"
        sm="6"
        md="4"
      >
        <v-card
          class="h-100 d-flex flex-column cinema-movie-card"
          elevation="1"
        >
          <v-img
            :src="movie.poster?.url || 'https://picsum.photos/400/600'"
            height="320"
            cover
          />
          <v-card-item class="pb-2">
            <v-card-title class="font-weight-bold text-truncate">
              {{ movie.originalTitle }}
            </v-card-title>
            <v-card-subtitle class="text-medium-emphasis">
              {{ movie.releaseDate || 'Upcoming' }} • {{ movie.runtimeMinutes ? `${movie.runtimeMinutes} min` : '' }}
            </v-card-subtitle>
          </v-card-item>
          <v-card-text class="flex-grow-1 pt-0">
            <div class="d-flex flex-wrap ga-1 mb-3">
              <v-chip
                v-for="genre in movie.genres"
                :key="genre.id"
                size="small"
                variant="outlined"
                color="primary"
              >
                {{ genre.slug }}
              </v-chip>
            </div>
            <div class="text-body-2 text-medium-emphasis">
              {{ $t('cinema-movie.ui.msg.status', 'Status:') }} <span class="font-weight-medium text-capitalize">{{ movie.publicationStatus }}</span>
            </div>
          </v-card-text>
          <v-divider />
          <v-card-actions class="pa-4">
            <v-btn
              color="primary"
              variant="tonal"
              block
              prepend-icon="mdi-calendar-clock"
            >
              {{ t('cinema-movie.cinema-movie.public.book_screening', 'View Screenings') }}
            </v-btn>
          </v-card-actions>
        </v-card>
      </v-col>
    </v-row>
  </section>
</template>

<style scoped>
.cinema-movie-card {
  border-radius: 12px;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.cinema-movie-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 25px rgba(112, 41, 232, 0.12) !important;
}
</style>
