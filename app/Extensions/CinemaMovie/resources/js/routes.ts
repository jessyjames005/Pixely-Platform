import type { RouteRecordRaw } from 'vue-router'

/** Frontend routes owned by the Cinema Movie extension. */
const routes: RouteRecordRaw[] = [
  {
    path: 'cinema-movie',
    name: 'admin.cinema-movie',
    component: () => import('./views/CinemaMovieView.vue'),
    meta: { requiresPermission: 'cinema-movie.movies.view' },
  },
  {
    path: 'cinema-movie/login',
    name: 'cinema.login',
    component: () => import('./views/CinemaLoginView.vue'),
  },
  {
    path: 'cinema-movie/register',
    name: 'cinema.register',
    component: () => import('./views/CinemaRegisterView.vue'),
  },
]

export default routes
