<script setup lang="ts">
// Shared, branded shell keeps sign-in, recovery, reset, and 2FA on one visual path.
import PixelyLogo from '@design-system/components/PixelyLogo.vue'
import PixelySymbol from '@design-system/components/PixelySymbol.vue'
import '../styles/auth-shell.scss'

const props = withDefaults(defineProps<{
  title: string
  subtitle?: string
}>(), {
  subtitle: '',
})
</script>

<template>
  <main class="auth-shell">
    <div class="auth-shell__frame">
      <aside class="auth-shell__brand-panel">
        <PixelyLogo
          class="auth-shell__brand-logo"
          variant="white"
          width="176"
          height="48"
          alt="Pixely Platform"
        />

        <div class="auth-shell__brand-copy">
          <p class="auth-shell__eyebrow">
            {{ $t('core.auth.msg.auth_brand_eyebrow', 'PLATEFORME MODULAIRE') }}
          </p>
          <h2>
            {{ $t('core.auth.msg.auth_brand_title', 'Un espace clair pour faire grandir vos projets.') }}
          </h2>
          <p class="auth-shell__brand-description">
            {{ $t('core.auth.msg.auth_brand_copy', 'Retrouvez vos contenus, vos extensions et vos outils dans un espace Pixely pensé pour évoluer avec vous.') }}
          </p>

          <div class="auth-shell__features">
            <div class="auth-shell__feature">
              <v-icon
                icon="mdi-view-grid-plus-outline"
                aria-hidden="true"
              />
              <span>{{ $t('core.auth.msg.auth_brand_feature_one', 'Un compte, tous vos espaces') }}</span>
            </div>
            <div class="auth-shell__feature">
              <v-icon
                icon="mdi-shield-check-outline"
                aria-hidden="true"
              />
              <span>{{ $t('core.auth.msg.auth_brand_feature_two', 'Vos accès restent protégés') }}</span>
            </div>
          </div>
        </div>

        <div
          class="auth-shell__watermark"
          aria-hidden="true"
        >
          <PixelySymbol
            variant="white"
            size="252"
          />
        </div>

        <p class="auth-shell__brand-footer">
          {{ $t('core.auth.msg.auth_brand_footer', 'La plateforme modulaire par Pixely.') }}
        </p>
      </aside>

      <section
        class="auth-shell__content"
        aria-labelledby="auth-title"
      >
        <v-card
          class="auth-shell__card"
          variant="flat"
        >
          <div class="auth-shell__mobile-brand">
            <PixelyLogo
              variant="color"
              width="156"
              height="44"
              alt="Pixely Platform"
            />
          </div>

          <header class="auth-shell__heading">
            <p class="auth-shell__form-eyebrow">
              {{ $t('core.auth.msg.auth_form_eyebrow', 'VOTRE ESPACE PIXELY') }}
            </p>
            <h1 id="auth-title">
              {{ props.title }}
            </h1>
            <p>{{ props.subtitle || $t('core.auth.msg.sign_in_subtitle', 'Connectez-vous pour retrouver votre espace de travail.') }}</p>
          </header>

          <div class="auth-shell__form">
            <slot />
          </div>

          <div class="auth-shell__assurance">
            <v-icon
              icon="mdi-lock-check-outline"
              size="18"
              aria-hidden="true"
            />
            <span>{{ $t('core.auth.msg.auth_brand_footer', 'La plateforme modulaire par Pixely.') }}</span>
          </div>
        </v-card>

        <a
          class="auth-shell__home-link"
          href="/"
        >
          <v-icon
            icon="mdi-arrow-left"
            size="16"
            aria-hidden="true"
          />
          {{ $t('core.auth.action.back_to_platform', 'Retour à Pixely Platform') }}
        </a>
      </section>
    </div>
  </main>
</template>
