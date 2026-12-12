<template>
  <footer class="website-footer border-top py-8 mt-16 bg-surface text-center text-medium-emphasis text-body-2">
    <div
      class="website-shell mx-auto"
      style="max-width: 1120px;"
    >
      <p class="mb-1">
        {{ $t('core.ui_website.msg.value_pixely_platform_all_rights_reserved', '© :value Pixely Platform. All rights reserved.', { value: new Date().getFullYear() }) }}
      </p>
      <p class="text-caption">
        {{ $t('core.ui_website.msg.powered_by_laravel_13_vue_3', 'Powered by Laravel 13 & Vue 3 Website Engine') }}
      </p>
    </div>
  </footer>
</template>
