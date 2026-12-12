<script setup lang="ts">
/** Public directory of the Pixely sites that currently have a dedicated public route. */
import PixelyLogo from '@design-system/components/PixelyLogo.vue'
import { RouterLink } from 'vue-router'
import { translate as t } from '@shared/plugins/i18n'

// Keep this catalog aligned with public routes in resources/js/router/index.ts.
const publicSites = [
  {
    name: 'Pixely Movies',
    description: t('core.home.movies.desc', 'Explorez le cinéma, découvrez des films et composez votre prochaine séance.'),
    path: '/pixely-movies',
    logo: '/brand/extensions/movies/logo-light.svg',
    icon: 'mdi-movie-open',
    accent: '#01b4e4',
    tone: 'movies',
    category: t('core.home.movies.category', 'Cinéma & découvertes'),
    previewTitle: t('core.home.movies.preview', 'Le cinéma à découvrir'),
    previewText: t('core.home.movies.subpreview', 'Films, sélections et prochaines séances'),
  },
  {
    name: 'Pixely Music',
    description: t('core.home.music.desc', 'Écoutez, explorez de nouveaux artistes et retrouvez vos titres favoris.'),
    path: '/pixely-music',
    logo: '/brand/extensions/music/logo-light.svg',
    icon: 'mdi-music-note',
    accent: '#7029e8',
    tone: 'music',
    category: t('core.home.music.category', 'Musique & playlists'),
    previewTitle: t('core.home.music.preview', 'À écouter maintenant'),
    previewText: t('core.home.music.subpreview', 'Vos prochains morceaux préférés'),
  },
  {
    name: 'Pixely Converter',
    description: t('core.home.converter.desc', 'Convertissez et téléchargez vos médias en MP3 ou MP4 instantanément.'),
    path: '/pixely-converter',
    logo: '/brand/extensions/media-converter/logo-light.svg',
    icon: 'mdi-file-refresh',
    accent: '#e11d48',
    tone: 'converter',
    category: t('core.home.converter.category', 'Multimédia & conversion'),
    previewTitle: t('core.home.converter.preview', 'Convertisseur rapide'),
    previewText: t('core.home.converter.subpreview', 'MP3 & MP4 sans publicité'),
  },
]
</script>

<template>
  <main class="site-directory">
    <header class="site-directory__header">
      <RouterLink
        class="site-directory__brand"
        to="/"
        :aria-label="$t('core.ui_home.msg.pixely_platform_home', 'Pixely Platform, accueil')"
      >
        <PixelyLogo
          width="176"
          height="48"
          alt="Pixely Platform"
        />
      </RouterLink>
      <nav
        class="site-directory__nav"
        :aria-label="$t('core.ui_home.msg.main_navigation', 'Navigation principale')"
      >
        <a href="#sites">{{ t('core.home.nav.public_sites', 'Sites publics') }}</a>
        <RouterLink to="/login">
          {{ t('core.auth.action.sign_in', 'Connexion') }}
        </RouterLink>
        <RouterLink
          class="site-directory__admin"
          to="/admin/login"
        >
          {{ t('core.nav.title.administration', 'Administration') }} <span aria-hidden="true">↗</span>
        </RouterLink>
      </nav>
    </header>

    <section
      class="site-directory__intro"
      aria-labelledby="directory-title"
    >
      <p class="site-directory__eyebrow">
        <span /> {{ t('core.home.eyebrow', 'L’UNIVERS PIXELY') }}
      </p>
      <h1 id="directory-title">
        {{ t('core.home.title.start', 'Un point de départ.') }}<br><span>{{ t('core.home.title.universes', 'Plusieurs univers.') }}</span>
      </h1>
      <p class="site-directory__lead">
        {{ t('core.home.lead', 'Retrouvez ici les expériences publiques Pixely et choisissez votre prochaine destination.') }}
      </p>
      <div class="site-directory__count">
        <strong>{{ publicSites.length }}</strong> {{ t('core.home.count.available', 'sites publics disponibles') }} <span aria-hidden="true">·</span> {{ t('core.home.count.explore', 'de nouveaux univers à explorer') }}
      </div>
      <div
        class="site-directory__orb site-directory__orb--one"
        aria-hidden="true"
      />
      <div
        class="site-directory__orb site-directory__orb--two"
        aria-hidden="true"
      />
    </section>

    <section
      id="sites"
      class="site-directory__sites"
      aria-labelledby="sites-title"
    >
      <div class="site-directory__section-heading">
        <div>
          <p class="site-directory__eyebrow">
            {{ t('core.home.section.choose', 'CHOISISSEZ VOTRE UNIVERS') }}
          </p>
          <h2 id="sites-title">
            {{ t('core.home.section.public_sites', 'Les sites publics') }}
          </h2>
        </div>
        <span class="site-directory__available"><i /> {{ publicSites.length }} {{ t('core.home.section.online', 'expériences en ligne') }}</span>
      </div>

      <div class="site-directory__grid">
        <RouterLink
          v-for="(site, index) in publicSites"
          :key="site.path"
          class="site-card"
          :class="`site-card--${site.tone}`"
          :to="site.path"
          :style="{ '--site-accent': site.accent }"
          :aria-label="`Ouvrir ${site.name} — ${site.description}`"
        >
          <div class="site-card__copy">
            <div class="site-card__identity">
              <span class="site-card__mark"><img
                :src="site.logo"
                :alt="`Logo ${site.name}`"
              ></span>
              <span class="site-card__category">{{ site.category }}</span>
            </div>
            <h3>{{ site.name }}</h3>
            <p>{{ site.description }}</p>
          </div>

          <div
            class="site-card__preview"
            aria-hidden="true"
          >
            <div class="site-card__preview-topbar">
              <span class="site-card__preview-dots"><i /><i /><i /></span>
              <span class="site-card__preview-url">pixely.local{{ site.path }}</span>
              <v-icon
                icon="mdi-arrow-top-right"
                size="15"
              />
            </div>
            <div class="site-card__preview-content">
              <div class="site-card__preview-brand">
                <img
                  :src="site.logo"
                  alt=""
                ><span class="site-card__preview-menu"><i /><i /><i /></span>
              </div>
              <div class="site-card__preview-hero">
                <div class="site-card__preview-text">
                  <span class="site-card__preview-kicker">{{ site.category }}</span>
                  <strong>{{ site.previewTitle }}</strong>
                  <span>{{ site.previewText }}</span>
                  <b>{{ t('core.home.action.explore', 'Explorer') }} <span aria-hidden="true">→</span></b>
                </div>
                <div class="site-card__preview-art">
                  <v-icon
                    :icon="site.icon"
                    size="58"
                  />
                  <span class="site-card__preview-art-orb" />
                </div>
              </div>
              <div class="site-card__preview-shelf">
                <i /><i /><i /><i />
              </div>
            </div>
            <span class="site-card__preview-number">0{{ index + 1 }}</span>
          </div>

          <div class="site-card__footer">
            <span><i /> {{ t('core.home.card.available', 'Site public disponible') }}</span><strong>{{ t('core.home.card.visit', 'Visiter le site') }} <span aria-hidden="true">↗</span></strong>
          </div>
        </RouterLink>
      </div>
    </section>

    <footer class="site-directory__footer">
      <PixelyLogo
        width="138"
        height="38"
        alt="Pixely Platform"
      />
      <span>{{ t('core.home.footer.slogan', 'Créez. Étendez. Partagez.') }}</span>
      <RouterLink to="/admin/login">
        {{ t('core.home.footer.access', 'Accéder à votre espace') }} <span aria-hidden="true">↗</span>
      </RouterLink>
    </footer>
  </main>
</template>

<style scoped>
.site-directory{--ink:#101b3a;--muted:#607092;--line:#e4e9f5;min-height:100vh;padding:0 clamp(1.25rem,5vw,5rem);overflow:hidden;color:var(--ink);background:radial-gradient(ellipse at 82% 8%,#e9edff 0,transparent 32rem),#fafbff;font-family:var(--px-font-family)}
.site-directory__header,.site-directory__nav,.site-directory__section-heading,.site-directory__footer{display:flex;align-items:center}.site-directory__header{min-height:84px;justify-content:space-between;gap:2rem;max-width:1380px;margin:auto}.site-directory__brand{display:inline-flex}.site-directory__brand :deep(img){display:block}.site-directory__nav{gap:clamp(1rem,2.4vw,2.2rem)}.site-directory__nav a,.site-directory__footer a{color:var(--ink);font-size:.88rem;font-weight:650;text-decoration:none}.site-directory__nav a:hover,.site-directory__footer a:hover{color:#1768f5}.site-directory__admin{padding:.68rem 1rem;border:1px solid #dfe6f8;border-radius:999px;background:#fff}.site-directory__admin span,.site-directory__footer a span{margin-left:.3rem;color:#1768f5}
.site-directory__intro{position:relative;max-width:1380px;min-height:335px;margin:auto;padding:4.2rem clamp(1.4rem,5vw,4.6rem);overflow:hidden;border:1px solid #e8ecf8;border-radius:1.75rem;background:linear-gradient(112deg,#fff 8%,#f0f3ff 70%,#e8eaff);box-shadow:0 20px 60px #293e7510}.site-directory__eyebrow{display:flex;align-items:center;gap:.55rem;margin:0 0 .8rem;color:#1768f5;font-size:.7rem;font-weight:800;letter-spacing:.14em}.site-directory__eyebrow>span{width:7px;height:7px;border-radius:50%;background:#08b9f2;box-shadow:0 0 0 4px #08b9f21c}.site-directory__intro h1{position:relative;z-index:1;margin:0;font-size:clamp(2.6rem,5.4vw,4.65rem);font-weight:760;letter-spacing:-.07em;line-height:1.04}.site-directory__intro h1 span{color:#1768f5}.site-directory__lead{position:relative;z-index:1;max-width:36rem;margin:1rem 0 1.3rem;color:var(--muted);font-size:1.05rem;line-height:1.6}.site-directory__count{position:relative;z-index:1;color:#647291;font-size:.82rem}.site-directory__count strong{color:var(--ink)}.site-directory__count span{padding:0 .4rem;color:#aab5cd}.site-directory__orb{position:absolute;border-radius:50%;pointer-events:none}.site-directory__orb--one{top:-125px;right:7%;width:410px;height:410px;border:1px solid #1768f51e;box-shadow:0 0 0 42px #1768f508,0 0 0 88px #7029e806}.site-directory__orb--two{top:38px;right:17%;width:220px;height:220px;background:linear-gradient(135deg,#08b9f20d,#7029e815);filter:blur(1px)}
.site-directory__sites{max-width:1380px;margin:3.2rem auto 4rem}.site-directory__section-heading{justify-content:space-between;gap:1rem;margin-bottom:1.35rem}.site-directory__section-heading .site-directory__eyebrow{margin-bottom:.35rem}.site-directory__section-heading h2{margin:0;font-size:clamp(1.5rem,3vw,2rem);letter-spacing:-.045em}.site-directory__available{display:flex;align-items:center;gap:.5rem;padding:.55rem .8rem;border:1px solid var(--line);border-radius:999px;color:#53658b;background:#fff;font-size:.78rem}.site-directory__available i,.site-card__footer>span i{width:7px;height:7px;border-radius:50%;background:#18b982;box-shadow:0 0 0 3px #18b9821a}.site-directory__grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1.2rem}
.site-card{display:flex;min-width:0;flex-direction:column;overflow:hidden;border:1px solid #e2e8f5;border-radius:1.25rem;color:inherit;background:#fff;box-shadow:0 12px 35px #243a7410;text-decoration:none;transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease}.site-card:hover{transform:translateY(-5px);border-color:color-mix(in srgb,var(--site-accent) 35%,#e2e8f5);box-shadow:0 22px 48px #243a741c}.site-card:focus-visible{outline:3px solid color-mix(in srgb,var(--site-accent) 65%,white);outline-offset:3px}.site-card__copy{padding:1.25rem 1.35rem .85rem}.site-card__identity{display:flex;align-items:center;justify-content:space-between;gap:1rem}.site-card__mark{display:flex;width:174px;height:42px;align-items:center}.site-card__mark img{display:block;max-width:100%;max-height:100%}.site-card__category{padding:.42rem .65rem;border:1px solid color-mix(in srgb,var(--site-accent) 17%,white);border-radius:999px;color:var(--site-accent);background:color-mix(in srgb,var(--site-accent) 7%,white);font-size:.68rem;font-weight:700;white-space:nowrap}.site-card__copy h3{margin:.75rem 0 .25rem;font-size:1.28rem;letter-spacing:-.035em}.site-card__copy p{max-width:37rem;min-height:2.6em;margin:0;color:var(--muted);font-size:.87rem;line-height:1.55}
.site-card__preview{position:relative;margin:0 1rem;overflow:hidden;border:1px solid #e8ebf3;border-radius:.9rem;background:#f4f6fb}.site-card__preview-topbar{display:flex;height:30px;align-items:center;gap:.6rem;padding:0 .65rem;border-bottom:1px solid #e6eaf2;background:#fff}.site-card__preview-dots{display:flex;gap:3px}.site-card__preview-dots i{width:5px;height:5px;border-radius:50%;background:#cbd4e6}.site-card__preview-url{flex:1;color:#8792a9;font-size:.55rem}.site-card__preview-topbar :deep(.v-icon){color:#9aa6bd}.site-card__preview-content{min-height:198px;padding:1rem 1.15rem .8rem;background:radial-gradient(ellipse at 84% 48%,color-mix(in srgb,var(--site-accent) 19%,transparent),transparent 42%),linear-gradient(120deg,#fff,#f2f5ff)}.site-card__preview-brand{display:flex;height:30px;align-items:center;justify-content:space-between}.site-card__preview-brand img{max-width:130px;max-height:28px}.site-card__preview-menu{display:flex;gap:4px}.site-card__preview-menu i{width:23px;height:5px;border-radius:5px;background:#d9e0ef}.site-card__preview-hero{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1rem 0 .6rem}.site-card__preview-text{display:flex;max-width:58%;flex-direction:column;align-items:flex-start}.site-card__preview-kicker{color:var(--site-accent);font-size:.56rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase}.site-card__preview-text strong{margin:.22rem 0;color:#101b3a;font-size:clamp(1rem,2vw,1.45rem);letter-spacing:-.05em}.site-card__preview-text>span:not(.site-card__preview-kicker){color:#71809d;font-size:.62rem}.site-card__preview-text b{margin-top:.7rem;padding:.42rem .7rem;border-radius:999px;color:#fff;background:var(--site-accent);font-size:.57rem}.site-card__preview-text b span{margin-left:.3rem}.site-card__preview-art{position:relative;display:grid;width:130px;height:115px;flex:0 0 34%;place-items:center;overflow:hidden;border-radius:1rem;color:#fff;background:linear-gradient(145deg,color-mix(in srgb,var(--site-accent) 76%,white),var(--site-accent));box-shadow:0 12px 25px color-mix(in srgb,var(--site-accent) 23%,transparent)}.site-card--movies .site-card__preview-art{background:linear-gradient(145deg,#032541,#01b4e4)}.site-card--music .site-card__preview-art{background:linear-gradient(145deg,#391188,#7029e8 60%,#08b9f2)}.site-card__preview-art :deep(.v-icon){position:relative;z-index:1;filter:drop-shadow(0 5px 8px #1115)}.site-card__preview-art-orb{position:absolute;top:-35px;right:-20px;width:110px;height:110px;border:1px solid #ffffff3d;border-radius:50%;box-shadow:0 0 0 15px #ffffff12,0 0 0 31px #ffffff0c}.site-card__preview-shelf{display:grid;grid-template-columns:repeat(4,1fr);gap:.5rem}.site-card__preview-shelf i{height:22px;border:1px solid #e9edf6;border-radius:.35rem;background:#fff}.site-card__preview-number{position:absolute;right:.7rem;bottom:.6rem;color:#7a89a833;font-size:1.4rem;font-weight:800}.site-card__footer{display:flex;min-height:50px;align-items:center;justify-content:space-between;gap:1rem;margin-top:auto;padding:.75rem 1.3rem;border-top:1px solid #eef0f6;color:#7885a0;font-size:.72rem}.site-card__footer>span{display:inline-flex;align-items:center;gap:.45rem}.site-card__footer>span i{width:6px;height:6px}.site-card__footer strong{color:var(--ink);font-size:.75rem}.site-card__footer strong span{margin-left:.25rem;color:var(--site-accent)}
.site-directory__footer{flex-wrap:wrap;justify-content:space-between;gap:1rem;max-width:1380px;margin:auto;padding:1.3rem 0;border-top:1px solid var(--line)}.site-directory__footer>span{color:#34456b;font-size:1rem;font-weight:650}.site-directory__footer a{color:#53658b;font-size:.8rem}
@media(max-width:850px){.site-directory__intro{min-height:300px;padding-block:3.2rem}.site-directory__orb--one{right:-18%;opacity:.6}.site-directory__orb--two{right:0;opacity:.5}.site-directory__grid{grid-template-columns:1fr}.site-card__preview-content{min-height:210px}}
@media(max-width:560px){.site-directory{padding-inline:1rem}.site-directory__header{min-height:72px}.site-directory__brand :deep(img){width:145px;height:auto}.site-directory__nav{gap:.65rem}.site-directory__nav>a:first-child{display:none}.site-directory__nav a{font-size:.76rem}.site-directory__admin{padding:.55rem .7rem}.site-directory__intro{min-height:290px;padding:2.8rem 1.25rem;border-radius:1.2rem}.site-directory__intro h1{font-size:clamp(2.45rem,12vw,3.55rem)}.site-directory__lead{max-width:27rem;font-size:.94rem}.site-directory__orb--one{top:3%;right:-65%;width:340px;height:340px}.site-directory__orb--two{right:-38%;width:190px;height:190px}.site-directory__sites{margin:2.4rem auto}.site-directory__section-heading{align-items:flex-start;flex-direction:column}.site-directory__available{font-size:.72rem}.site-card__copy{padding:1rem 1rem .75rem}.site-card__mark{width:140px}.site-card__category{font-size:.59rem}.site-card__preview{margin-inline:.65rem}.site-card__preview-content{min-height:188px;padding:.8rem}.site-card__preview-art{width:100px;height:100px;flex-basis:37%}.site-card__footer{padding-inline:1rem}.site-directory__footer{justify-content:flex-start}.site-directory__footer>span{font-size:.87rem}}
@media(prefers-reduced-motion:reduce){.site-card{transition:none}.site-card:hover{transform:none}}
</style>
