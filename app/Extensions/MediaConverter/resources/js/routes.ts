import type { RouteRecordRaw } from 'vue-router'

/** Frontend routes owned by the MediaConverter extension. */
const routes: RouteRecordRaw[] = [
  {
    path: 'media-converter',
    name: 'admin.media-converter',
    component: () => import('./views/MediaConverterView.vue'),
    meta: { requiresPermission: 'media-converter.items.view' },
  },
]

export default routes