import type { RouteRecordRaw } from 'vue-router'

/** Frontend routes owned by the Lyrics extension. */
const routes: RouteRecordRaw[] = [
  {
    path: 'lyrics',
    name: 'admin.lyrics',
    component: () => import('../views/LyricsView.vue'),
    meta: { requiresPermission: 'lyrics.view' },
  },
]

export default routes
