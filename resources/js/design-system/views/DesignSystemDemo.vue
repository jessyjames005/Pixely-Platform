/**
 * Pixely Design System demo page integrating core components.
 *
 * Mirrors the Materialize-style public auth / dashboard layouts:
 * login, dashboard stats, password reset and account verification.
 */

<template>
  <div class="pa-10 text-primary">
    <h1 class="text-h4 font-weight-bold mb-8">
      Pixely Design System
    </h1>

    <PixelyPageHeader
      title="Cinema Dashboard"
      subtitle="Monitor your movies, events and screening agenda"
      icon="mdi-movie-open-outline"
      action-label="New Movie"
    />

    <div class="row no-gutters mb-8">
      <PixelyStatCard
        label="Total Movies"
        value="155k"
        trend="+22%"
        trend-direction="up"
        hint="This quarter"
        icon="mdi-movie-outline"
        icon-color="primary"
        icon-background="rgba(var(--v-theme-primary), 0.12)"
      />
      <PixelyStatCard
        label="Upcoming Screenings"
        value="23"
        trend="+12%"
        trend-direction="up"
        hint="This week"
        icon="mdi-calendar-clock"
        icon-color="success"
        icon-background="rgba(var(--v-theme-success), 0.12)"
      />
      <PixelyStatCard
        label="Pending Approvals"
        value="4"
        trend="+2"
        trend-direction="flat"
        hint="Awaiting review"
        icon="mdi-alert-outline"
        icon-color="warning"
        icon-background="rgba(var(--v-theme-warning), 0.12)"
      />
    </div>

    <PixelyCard
      title="Recent Activity"
      description="Latest actions across the platform"
    >
      <PixelyCodeBlock
        code="const event = await cinemaEventService.create({ title: 'Opening Night', eventType: 'festival_day', ... })"
        language="typescript"
      />
    </PixelyCard>

    <PixelyEmptyState
      title="No campaigns scheduled"
      description="Create your first screening agenda to get started."
      action-label="Schedule Event"
    />

    <div class="mt-8">
      <v-text-field
        label="Password"
        append-inner-icon="mdi-eye-outline"
        class="mx-auto"
        style="max-width: 320px;"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import PixelyPageHeader from './components/PixelyPageHeader.vue'
import PixelyStatCard from './components/PixelyStatCard.vue'
import PixelyCard from './components/PixelyCard.vue'
import PixelyCodeBlock from './components/PixelyCodeBlock.vue'
import PixelyEmptyState from './components/PixelyEmptyState.vue'
</script>