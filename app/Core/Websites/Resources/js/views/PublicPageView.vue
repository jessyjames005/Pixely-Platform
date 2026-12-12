<script setup lang="ts">
/**
 * Public Page View component rendering website pages or Pixely Movies cinema views
 * (home, movie detail by TMDB id, people listing, person detail, and movie add wizard).
 */
import { computed, ref, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useWebsitePublicPage } from '../composables/useWebsitePublicPage'
import WebsiteLayout from '../components/WebsiteLayout.vue'
import TmdbNavbar from '@extensions/cinema-movie/components/TmdbNavbar.vue'
import TmdbHomeContent from '@extensions/cinema-movie/components/TmdbHomeContent.vue'
import TmdbMovieDetailContent from '@extensions/cinema-movie/components/TmdbMovieDetailContent.vue'
import TmdbSearchView from '@extensions/cinema-movie/components/TmdbSearchView.vue'
import TmdbPeopleView from '@extensions/cinema-movie/components/TmdbPeopleView.vue'
import TmdbPersonDetailView from '@extensions/cinema-movie/components/TmdbPersonDetailView.vue'
import TmdbMovieWizard from '@extensions/cinema-movie/components/TmdbMovieWizard.vue'

const route = useRoute()
const slug = computed(() => {
  // "/pixely-movies" is a dedicated route without a catch-all parameter.
  if (route.name === 'pixely-movies.home') return 'pixely-movies'
  const value = route.params.pathMatch
  if (Array.isArray(value)) return value.join('/')
  return typeof value === 'string' && value !== '' ? value : 'home'
})

const isCinemaHome = computed(() => slug.value === 'pixely-movies')
const isCinemaSearch = computed(() => slug.value === 'pixely-movies/search')
const isCinemaPeople = computed(() => slug.value === 'pixely-movies/people')
const isCinemaPerson = computed(() => slug.value.startsWith('pixely-movies/person/'))
const isCinemaMovie = computed(() => slug.value.startsWith('pixely-movies/movie/'))

// Extract the TMDB movie id from a /pixely-movies/movie/{id} path.
const tmdbMovieId = computed(() => {
  if (!isCinemaMovie.value) return ''
  return slug.value.replace('pixely-movies/movie/', '').split('/')[0] ?? ''
})

const isCinemaRoute = computed(() =>
  isCinemaHome.value || isCinemaSearch.value || isCinemaPeople.value || isCinemaPerson.value || isCinemaMovie.value,
)

const wizardOpen = ref(false)
const { page, loading, notFound, load } = useWebsitePublicPage()

async function refresh(): Promise<void> {
  // Pixely Movies views fetch their own data (TMDB) and do not need a website page.
  if (isCinemaRoute.value) {
    return
  }
  await load(slug.value)
}

onMounted(refresh)
watch(slug, refresh)

watch(page, (value) => {
  if (!value) return
  document.title = typeof value.seo.title === 'string' && value.seo.title !== ''
    ? value.seo.title
    : value.title

  const description = typeof value.seo.description === 'string' ? value.seo.description : ''
  let meta = document.head.querySelector<HTMLMetaElement>('meta[name="description"]')
  if (!meta) {
    meta = document.createElement('meta')
    meta.name = 'description'
    document.head.appendChild(meta)
  }
  meta.content = description
})
</script>

<template>
  <div class="public-page-wrapper">
    <!-- Pixely Movies Header with Wizard trigger -->
    <TmdbNavbar
      v-if="isCinemaRoute"
      @open-wizard="wizardOpen = true"
    />

    <!-- Movie Addition 5-Step Wizard Modal -->
    <TmdbMovieWizard
      v-if="wizardOpen"
      @close="wizardOpen = false"
      @saved="refresh"
    />

    <!-- Pixely Movies Home View -->
    <template v-if="isCinemaHome">
      <TmdbHomeContent />
    </template>

    <!-- Pixely Movies Search Results View -->
    <template v-else-if="isCinemaSearch">
      <TmdbSearchView />
    </template>

    <!-- Pixely Movies People / Artists Listing View -->
    <template v-else-if="isCinemaPeople">
      <TmdbPeopleView />
    </template>

    <!-- Pixely Movies Person Detail Profile View -->
    <template v-else-if="isCinemaPerson">
      <TmdbPersonDetailView />
    </template>

    <!-- Pixely Movies Movie Detail View (real TMDB data) -->
    <template v-else-if="isCinemaMovie">
      <TmdbMovieDetailContent :tmdb-id="tmdbMovieId" />
    </template>

    <!-- Loading / 404 / Default Page View -->
    <template v-else>
      <WebsiteLayout>
        <div
          class="website-shell mx-auto px-6 py-8"
          style="max-width: 1120px; min-height: 60vh;"
        >
          <v-card
            v-if="loading"
            elevation="0"
            border
            class="pa-12 text-center"
          >
            <v-progress-circular
              indeterminate
              color="primary"
              size="48"
              class="mb-4"
            />
            <div class="text-body-1 text-medium-emphasis">
              {{ $t('core.ui_website.msg.loading_page_content', 'Loading page content…') }}
            </div>
          </v-card>

          <v-card
            v-else-if="notFound"
            elevation="0"
            border
            class="pa-12 text-center"
          >
            <div class="text-h1 font-weight-bold text-primary mb-2">
              404
            </div>
            <h1 class="text-h5 font-weight-bold mb-2">
              {{ $t('core.ui_website.title.page_not_found', 'Page not found') }}
            </h1>
            <p class="text-body-1 text-medium-emphasis mb-6">
              {{ $t('core.ui_website.msg.the_page_you_requested_does_not', 'The page you requested does not exist or is not published.') }}
            </p>
            <v-btn
              color="primary"
              to="/"
              variant="flat"
            >
              {{ $t('core.ui_website.action.return_home', 'Return Home') }}
            </v-btn>
          </v-card>

          <article
            v-else-if="page"
            class="website-page py-6"
          >
            <header class="website-page__header mb-8 pb-4 border-bottom">
              <span class="text-caption text-uppercase text-primary font-weight-bold tracking-wider mb-2 d-block">Pixely Platform</span>
              <h1 class="text-h3 font-weight-bold mb-3">
                {{ page.title }}
              </h1>
            </header>

            <section class="website-page__content d-flex flex-column ga-4">
              <template
                v-for="(block, index) in page.blocks"
                :key="index"
              >
                <h2
                  v-if="block.type === 'heading'"
                  class="text-h5 font-weight-bold mt-4 mb-2"
                >
                  {{ block.text }}
                </h2>
                <p
                  v-else-if="block.type === 'paragraph'"
                  class="text-body-1 text-medium-emphasis lh-relaxed"
                >
                  {{ block.text }}
                </p>
                <div
                  v-else-if="block.type === 'cta' && typeof block.href === 'string'"
                  class="my-4"
                >
                  <v-btn
                    color="primary"
                    variant="flat"
                    :href="block.href"
                    size="large"
                  >
                    {{ block.text || 'Click here' }}
                  </v-btn>
                </div>
                <div
                  v-else-if="block.type === 'image' && typeof block.src === 'string'"
                  class="my-6"
                >
                  <v-img
                    :src="block.src"
                    :alt="block.text || 'Page image'"
                    max-height="450"
                    class="rounded-lg border"
                    cover
                  />
                </div>
              </template>
            </section>
          </article>
        </div>
      </WebsiteLayout>
    </template>
  </div>
</template>
