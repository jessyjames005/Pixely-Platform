import type { RouteRecordRaw } from 'vue-router'

/** Frontend routes owned by the Music extension. */
const routes: RouteRecordRaw[] = [
  {
    path: 'music',
    name: 'admin.music',
    component: () => import('./views/MusicView.vue'),
    meta: { requiresPermission: 'music.tracks.view' },
  },
  {
    path: 'music/login',
    name: 'music.login',
    component: () => import('./views/MusicLoginView.vue'),
  },
  {
    path: 'music/register',
    name: 'music.register',
    component: () => import('./views/MusicRegisterView.vue'),
  },
]

export default routes
