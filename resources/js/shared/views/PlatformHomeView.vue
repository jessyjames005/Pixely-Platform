<script setup lang="ts">
/**
 * Public platform overview that presents the Pixely brand and its extension ecosystem.
 */
import { extensionAccents } from '@design-system/tokens/design-tokens'
import PixelyLogo from '@design-system/components/PixelyLogo.vue'
import { RouterLink } from 'vue-router'

const extensions = [
  { name: 'Gallery', description: 'Vos médias, sans limites', icon: 'mdi-image-multiple', color: extensionAccents.light.gallery.primary },
  { name: 'Blog', description: 'Partagez vos idées', icon: 'mdi-text-box-multiple', color: extensionAccents.light.blog.primary },
  { name: 'Store', description: 'Vendez en toute simplicité', icon: 'mdi-cart-outline', color: extensionAccents.light.store.primary },
  { name: 'Music', description: 'Écoutez, découvrez', icon: 'mdi-music-note', color: extensionAccents.light.music.primary },
  { name: 'Movies', description: 'Explorez le cinéma', icon: 'mdi-movie-open', color: extensionAccents.light.movies.accent },
  { name: 'Extensions', description: 'Étendez votre plateforme', icon: 'mdi-puzzle', color: '#1768F5' },
  { name: 'Intégrations', description: 'Connectez vos outils', icon: 'mdi-cloud-upload-outline', color: '#08B9F2' },
  { name: 'Traduction', description: 'Un site multilingue', icon: 'mdi-translate', color: '#7029E8' },
]
</script>

<template>
  <main class="platform-home">
    <header class="platform-home__header">
      <a
        class="platform-home__brand"
        href="/"
        aria-label="Pixely Platform, accueil"
      >
        <PixelyLogo
          width="190"
          height="52"
          alt="Pixely Platform"
        />
      </a>
      <nav
        class="platform-home__nav"
        aria-label="Navigation principale"
      >
        <a href="#extensions">Extensions</a>
        <a href="#plateforme">La plateforme</a>
        <RouterLink to="/login">
          Connexion
        </RouterLink>
        <RouterLink
          class="platform-home__nav-cta"
          to="/admin"
        >
          Administration
        </RouterLink>
      </nav>
    </header>

    <section
      id="plateforme"
      class="platform-home__hero"
    >
      <div class="platform-home__hero-copy">
        <p class="platform-home__eyebrow">
          UNE PLATEFORME MODULAIRE
        </p>
        <h1>Créez. Étendez.<br><span>Partagez.</span></h1>
        <p class="platform-home__lead">
          Un seul espace pour construire votre site, enrichir vos contenus et faire grandir votre univers numérique.
        </p>
        <div class="platform-home__actions">
          <RouterLink
            class="platform-home__button platform-home__button--primary"
            to="/login"
          >
            Découvrir la plateforme <span aria-hidden="true">→</span>
          </RouterLink>
          <a
            class="platform-home__button platform-home__button--quiet"
            href="#extensions"
          >Explorer les extensions</a>
        </div>
        <div class="platform-home__promises">
          <span><v-icon icon="mdi-lightning-bolt-outline" /> Modulaire</span>
          <span><v-icon icon="mdi-translate" /> Multilingue</span>
          <span><v-icon icon="mdi-shield-check-outline" /> Sécurisée</span>
        </div>
      </div>
      <div
        class="platform-home__hero-art"
        aria-hidden="true"
      >
        <div class="platform-home__orbit platform-home__orbit--one" />
        <div class="platform-home__orbit platform-home__orbit--two" />
        <div class="platform-home__art-card platform-home__art-card--main">
          <PixelyLogo
            width="182"
            height="49"
            alt=""
          />
          <div class="platform-home__art-window">
            <div class="platform-home__art-window-bar">
              <i /><i /><i />
            </div>
            <div class="platform-home__art-window-body">
              <span class="platform-home__art-image"><v-icon icon="mdi-image-multiple" /></span>
              <span class="platform-home__art-lines"><i /><i /><i /></span>
            </div>
          </div>
        </div>
        <span class="platform-home__pixel platform-home__pixel--cyan" />
        <span class="platform-home__pixel platform-home__pixel--violet" />
      </div>
    </section>

    <section
      id="extensions"
      class="platform-home__extensions"
    >
      <div class="platform-home__section-heading">
        <div>
          <p class="platform-home__eyebrow">
            UN ÉCOSYSTÈME QUI GRANDIT AVEC VOUS
          </p>
          <h2>Les extensions Pixely</h2>
        </div>
        <RouterLink
          to="/admin/extensions"
          class="platform-home__all-link"
        >
          Voir l’administration <span aria-hidden="true">→</span>
        </RouterLink>
      </div>
      <div class="platform-home__extension-grid">
        <article
          v-for="extension in extensions"
          :key="extension.name"
          class="platform-home__extension-card"
          :style="{ '--extension-color': extension.color }"
        >
          <span class="platform-home__extension-icon"><v-icon
            :icon="extension.icon"
            size="29"
          /></span>
          <strong>{{ extension.name }}</strong>
          <span class="platform-home__extension-description">{{ extension.description }}</span>
        </article>
      </div>
    </section>

    <footer class="platform-home__footer">
      <PixelyLogo
        width="154"
        height="42"
        alt="Pixely Platform"
      />
      <span>Créez. Étendez. Partagez.</span>
      <span class="platform-home__footer-note">Une plateforme. Des possibilités infinies.</span>
    </footer>
  </main>
</template>

<style scoped>
.platform-home {
  --home-navy: #101b3a;
  --home-muted: #53658b;
  min-height: 100vh;
  padding: 0 clamp(1.25rem, 5vw, 5rem);
  overflow: hidden;
  color: var(--home-navy);
  background: radial-gradient(ellipse at 68% 24%, #e8ecff 0, transparent 34rem), #fbfcff;
  font-family: var(--px-font-family);
}

.platform-home__header,
.platform-home__nav,
.platform-home__actions,
.platform-home__promises,
.platform-home__section-heading,
.platform-home__footer {
  display: flex;
  align-items: center;
}

.platform-home__header {
  min-height: 88px;
  justify-content: space-between;
  gap: 2rem;
  max-width: 1440px;
  margin: 0 auto;
}

.platform-home__brand { display: inline-flex; align-items: center; }
.platform-home__brand img { display: block; }
.platform-home__nav { gap: clamp(1rem, 2.2vw, 2rem); }
.platform-home__nav a,
.platform-home__all-link { color: var(--home-navy); font-size: .9rem; font-weight: 600; text-decoration: none; }
.platform-home__nav a:hover,
.platform-home__all-link:hover { color: #1768f5; }
.platform-home__nav .platform-home__nav-cta { padding: .72rem 1.15rem; color: white; border-radius: 999px; background: linear-gradient(110deg, #08b9f2, #1768f5 58%, #7029e8); }

.platform-home__hero {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(320px, .95fr);
  align-items: center;
  gap: 3rem;
  max-width: 1440px;
  min-height: 470px;
  margin: 0 auto;
  padding: 3rem 0 4rem;
}

.platform-home__eyebrow { margin: 0 0 .8rem; color: #1768f5; font-size: .75rem; font-weight: 800; letter-spacing: .14em; }
.platform-home__hero h1 { margin: 0; font-size: clamp(3.2rem, 6vw, 5.6rem); font-weight: 750; letter-spacing: -.075em; line-height: .99; }
.platform-home__hero h1 span { color: #1768f5; }
.platform-home__lead { max-width: 36rem; margin: 1.4rem 0 1.8rem; color: var(--home-muted); font-size: 1.12rem; line-height: 1.65; }
.platform-home__actions { flex-wrap: wrap; gap: .75rem; }
.platform-home__button { display: inline-flex; min-height: 46px; align-items: center; justify-content: center; gap: .6rem; padding: 0 1.2rem; border-radius: 999px; font-size: .9rem; font-weight: 700; text-decoration: none; }
.platform-home__button--primary { color: white; background: linear-gradient(110deg, #08b9f2, #1768f5 58%, #7029e8); box-shadow: 0 9px 22px #1768f538; }
.platform-home__button--quiet { color: var(--home-navy); background: #eef2ff; }
.platform-home__promises { flex-wrap: wrap; gap: 1.6rem; margin-top: 2.2rem; color: var(--home-muted); font-size: .82rem; font-weight: 600; }
.platform-home__promises span { display: inline-flex; align-items: center; gap: .35rem; }
.platform-home__promises :deep(.v-icon) { color: #1768f5; }

.platform-home__hero-art { position: relative; display: grid; min-height: 350px; place-items: center; isolation: isolate; }
.platform-home__hero-art::before { position: absolute; z-index: -1; width: min(34vw, 460px); aspect-ratio: 1; border-radius: 50%; background: linear-gradient(145deg, #08b9f222, #7029e822); content: ''; filter: blur(2px); }
.platform-home__orbit { position: absolute; z-index: -1; width: 430px; max-width: 95%; aspect-ratio: 1; border: 1px solid #1768f51c; border-radius: 50%; transform: rotate(-24deg) scaleY(.55); }
.platform-home__orbit--two { width: 520px; transform: rotate(28deg) scaleY(.42); }
.platform-home__art-card { border: 1px solid #e3e8fb; border-radius: 1.35rem; background: #fff; box-shadow: 0 25px 70px #243a741f; }
.platform-home__art-card--main { width: min(390px, 85%); padding: 1.25rem; transform: rotate(-4deg); }
.platform-home__art-window { margin-top: 1.1rem; overflow: hidden; border: 1px solid #e5e9f4; border-radius: .9rem; background: #f6f8ff; }
.platform-home__art-window-bar { display: flex; gap: .3rem; padding: .6rem .75rem; border-bottom: 1px solid #e5e9f4; }
.platform-home__art-window-bar i { width: 7px; height: 7px; border-radius: 50%; background: #bbc8e8; }
.platform-home__art-window-body { display: flex; align-items: center; gap: 1rem; padding: 1rem; }
.platform-home__art-image { display: grid; width: 125px; height: 94px; place-items: center; border-radius: .7rem; color: white; background: linear-gradient(145deg, #08b9f2, #1768f5 60%, #7029e8); font-size: 2rem; }
.platform-home__art-lines { display: grid; flex: 1; gap: .65rem; }
.platform-home__art-lines i { height: 8px; border-radius: 999px; background: #dce4f7; }
.platform-home__art-lines i:first-child { width: 76%; background: #bbc9e9; }
.platform-home__pixel { position: absolute; width: 20px; height: 20px; border-radius: 6px; }
.platform-home__pixel--cyan { top: 16%; right: 12%; background: #08b9f2; }
.platform-home__pixel--violet { bottom: 13%; left: 10%; width: 14px; height: 14px; background: #7029e8; }

.platform-home__extensions { max-width: 1440px; margin: 0 auto; padding: 1rem 0 4.5rem; }
.platform-home__section-heading { justify-content: space-between; gap: 1rem; margin-bottom: 1.5rem; }
.platform-home__section-heading .platform-home__eyebrow { margin-bottom: .35rem; }
.platform-home__section-heading h2 { margin: 0; font-size: clamp(1.6rem, 3vw, 2.2rem); letter-spacing: -.045em; }
.platform-home__all-link { display: inline-flex; align-items: center; gap: .45rem; color: #1768f5; }
.platform-home__extension-grid { display: grid; grid-template-columns: repeat(8, minmax(0, 1fr)); gap: .85rem; }
.platform-home__extension-card { display: flex; min-height: 168px; align-items: center; flex-direction: column; justify-content: center; padding: 1rem .75rem; border: 1px solid #e6eaf7; border-radius: 1rem; color: var(--home-navy); background: #fff; box-shadow: 0 8px 22px #273c7510; text-align: center; text-decoration: none; transition: transform .18s ease, box-shadow .18s ease; }
.platform-home__extension-card:hover { transform: translateY(-4px); box-shadow: 0 14px 28px #273c751c; }
.platform-home__extension-icon { display: grid; width: 58px; height: 58px; margin-bottom: .8rem; place-items: center; border-radius: 16px; color: var(--extension-color); background: color-mix(in srgb, var(--extension-color) 12%, white); }
.platform-home__extension-card strong { font-size: .95rem; }
.platform-home__extension-description { margin-top: .35rem; color: var(--home-muted); font-size: .76rem; line-height: 1.35; }

.platform-home__footer { flex-wrap: wrap; justify-content: space-between; gap: 1rem; max-width: 1440px; margin: 0 auto; padding: 1.5rem 0; border-top: 1px solid #e1e6f4; color: var(--home-muted); }
.platform-home__footer > span:nth-child(2) { color: var(--home-navy); font-size: clamp(1rem, 2vw, 1.4rem); font-weight: 600; }
.platform-home__footer-note { font-size: .85rem; }

@media (max-width: 1000px) {
  .platform-home__extension-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
  .platform-home__hero { gap: 1rem; }
}
@media (max-width: 700px) {
  .platform-home { padding-inline: 1rem; }
  .platform-home__header { min-height: 72px; }
  .platform-home__brand :deep(img) { width: 150px; height: auto; }
  .platform-home__nav { gap: .65rem; }
  .platform-home__nav a:not(.platform-home__nav-cta) { display: none; }
  .platform-home__nav .platform-home__nav-cta { padding: .65rem .85rem; font-size: .8rem; }
  .platform-home__hero { grid-template-columns: 1fr; gap: .5rem; padding: 3rem 0 2.5rem; }
  .platform-home__hero h1 { font-size: clamp(3rem, 15vw, 4.8rem); }
  .platform-home__lead { font-size: 1rem; }
  .platform-home__hero-art { min-height: 270px; }
  .platform-home__art-card--main { width: min(360px, 82%); }
  .platform-home__extension-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .platform-home__section-heading { align-items: flex-start; flex-direction: column; }
  .platform-home__footer { justify-content: flex-start; }
}
</style>
