// Vue Router configuration for public, user, and administration surfaces.
import {
  createRouter,
  createWebHistory,
  type RouteRecordRaw,
} from "vue-router";
import AdminLayout from "@shared/layouts/AdminLayout.vue";
import DashboardView from "@shared/views/DashboardView.vue";
import LoginView from "@core/auth/views/LoginView.vue";
import ForgotPasswordView from "@core/auth/views/ForgotPasswordView.vue";
import ResetPasswordView from "@core/auth/views/ResetPasswordView.vue";
import UsersView from "@core/users/views/UsersView.vue";
import RolesView from "@core/roles/views/RolesView.vue";
import PermissionsView from "@core/roles/views/PermissionsView.vue";
import SettingsView from "@core/settings/views/SettingsView.vue";
import ExtensionsView from "@core/extensions/views/ExtensionsView.vue";
import MarketplaceView from "@core/extensions/views/MarketplaceView.vue";
import ProfileView from '@core/users/views/ProfileView.vue'
import WebsitePagesView from "@core/websites/views/WebsitePagesView.vue";
import WebsiteMenusView from "@core/websites/views/WebsiteMenusView.vue";
import PublicPageView from "@core/websites/views/PublicPageView.vue";
import PlatformHomeView from "@shared/views/PlatformHomeView.vue";
import UserLayout from "@core/users/layouts/UserLayout.vue";
import UserDashboardView from "@core/users/views/UserDashboardView.vue";
import UserPreferencesView from "@core/users/views/UserPreferencesView.vue";
import UserFavoritesView from "@core/users/views/UserFavoritesView.vue";
import UserHistoryView from "@core/users/views/UserHistoryView.vue";
import { createRouteGuard } from "./routeGuard";

const routes: RouteRecordRaw[] = [
  {
    path: "/login",
    name: "login",
    component: LoginView,
  },
  {
    path: "/forgot-password",
    name: "forgot-password",
    component: ForgotPasswordView,
  },
  {
    path: "/reset-password",
    name: "reset-password",
    component: ResetPasswordView,
  },
  {
    path: "/admin",
    name: "admin.layout",
    component: AdminLayout,
    meta: { requiresAuth: true, requiresPermission: 'system.admin.access', surface: 'admin' as const },
    children: [
      { path: "", name: "admin.dashboard", component: DashboardView },
      { path: "users", name: "admin.users", component: UsersView, meta: { requiresPermission: 'users.view' } },
      { path: "roles", name: "admin.roles", component: RolesView, meta: { requiresPermission: 'roles.view' } },
      { path: "permissions", name: "admin.permissions", component: PermissionsView, meta: { requiresPermission: 'roles.view' } },
      { path: "settings", name: "admin.settings", component: SettingsView },
      {
        path: "extensions",
        name: "admin.extensions",
        component: ExtensionsView,
      },
      {
        path: "extensions/marketplace",
        name: "admin.extensions.marketplace",
        component: MarketplaceView,
        meta: { requiresPermission: 'system.extensions.view' },
      },
      { path: 'profile', name: 'admin.profile', component: ProfileView, meta: { breadcrumbTitle: 'core.profile.action.my_profile' } },
      { path: 'website/pages', name: 'admin.website.pages', component: WebsitePagesView, meta: { requiresPermission: 'website.pages.view' } },
      { path: 'website/menus', name: 'admin.website.menus', component: WebsiteMenusView, meta: { requiresPermission: 'website.menus.view' } },
    ],
  },
  {
    path: "/account",
    component: UserLayout,
    meta: { requiresAuth: true, surface: 'user' as const },
    children: [
      { path: "", name: "account.dashboard", component: UserDashboardView, meta: { surface: 'user' as const } },
      { path: "profile", name: "account.profile", component: ProfileView, meta: { surface: 'user' as const } },
      { path: "preferences", name: "account.preferences", component: UserPreferencesView, meta: { surface: 'user' as const } },
      { path: "favorites", name: "account.favorites", component: UserFavoritesView, meta: { surface: 'user' as const } },
      { path: "history", name: "account.history", component: UserHistoryView, meta: { surface: 'user' as const } },
    ],
  },
  {
    path: "/",
    name: "public.home",
    component: PlatformHomeView,
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  {
    path: "/pixely-movies",
    name: "pixely-movies.home",
    component: PublicPageView,
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  {
    path: "/pixely-music",
    name: "pixely-music.home",
    component: () => import('@extensions/music/views/MusicPublicView.vue'),
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  {
    path: "/pixely-music/mic",
    name: "pixely-music.mic",
    component: () => import('@extensions/music/views/MusicMicView.vue'),
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  {
    path: "/pixely-converter",
    name: "pixely-converter.home",
    component: () => import('@extensions/media-converter/views/MediaConverterPublicView.vue'),
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  {
    path: "/pixely-music/login",
    name: "music.login",
    component: () => import('@extensions/music/views/MusicLoginView.vue'),
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  {
    // Pixely Music account: favorites, playlists, history and conversions.
    path: "/pixely-music/account",
    component: () => import("@extensions/music/layouts/MusicAccountLayout.vue"),
    meta: { requiresAuth: true, loginRoute: "music.login", surface: "user" },
    children: [
      { path: "", redirect: { name: "music.account.favorites" } },
      {
        path: "favorites",
        name: "music.account.favorites",
        component: () => import("@extensions/music/views/account/MusicAccountFavoritesView.vue"),
      },
      {
        path: "playlists",
        name: "music.account.playlists",
        component: () => import("@extensions/music/views/account/MusicAccountPlaylistsView.vue"),
      },
      {
        path: "playlists/:id(\\d+)",
        name: "music.account.playlist",
        component: () => import("@extensions/music/views/account/MusicAccountPlaylistView.vue"),
      },
      {
        path: "history",
        name: "music.account.history",
        component: () => import("@extensions/music/views/account/MusicAccountHistoryView.vue"),
      },
      {
        path: "conversions",
        name: "music.account.conversions",
        component: () => import("@extensions/music/views/account/MusicAccountConversionsView.vue"),
      },
    ],
  },
  {
    path: "/pixely-music/register",
    name: "music.register",
    component: () => import('@extensions/music/views/MusicRegisterView.vue'),
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  {
    path: "/pixely-movies/login",
    name: "cinema.login",
    component: () => import('@extensions/cinema-movie/views/CinemaLoginView.vue'),
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  {
    path: "/pixely-converter/login",
    name: "converter.login",
    component: () => import('@extensions/media-converter/views/MediaConverterLoginView.vue'),
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  {
    path: "/pixely-converter/register",
    name: "converter.register",
    component: () => import('@extensions/media-converter/views/MediaConverterRegisterView.vue'),
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  {
    path: "/pixely-movies/register",
    name: "cinema.register",
    component: () => import('@extensions/cinema-movie/views/CinemaRegisterView.vue'),
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  // Keep the historical short routes working while all public links use one site prefix.
  { path: '/music/login', redirect: { name: 'music.login' } },
  { path: '/music/register', redirect: { name: 'music.register' } },
  { path: '/music', redirect: { name: 'pixely-music.home' } },
  { path: '/cinema-movie/login', redirect: { name: 'cinema.login' } },
  { path: '/cinema-movie/register', redirect: { name: 'cinema.register' } },
  {
    path: '/:pathMatch(.*)*',
    name: 'public.page',
    component: PublicPageView,
    meta: { requiresAuth: false, surface: 'public' as const },
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

router.beforeEach(createRouteGuard(router));

router.afterEach((to) => {
  let title = 'Pixely Platform';
  let favicon = '/brand/favicons/favicon.svg';

  if (to.path.startsWith('/pixely-music')) {
    title = 'Pixely Music — Streaming & Audio Platform';
    favicon = '/brand/extensions/music/favicon.svg';
  } else if (to.path.startsWith('/pixely-movies')) {
    title = 'Pixely Movies — Cinema & Video Library';
    favicon = '/brand/extensions/movies/favicon.svg';
  } else if (to.path.startsWith('/pixely-converter')) {
    title = 'Pixely Converter — Media Conversion Platform';
    favicon = '/brand/extensions/media-converter/favicon.svg';
  } else if (to.path.startsWith('/admin')) {
    title = 'Pixely Administration';
  } else if (to.path.startsWith('/account')) {
    title = 'Pixely Account';
  } else if (to.name === 'public.home') {
    title = 'Pixely Platform — Modular Platform & Extensions';
  }

  document.title = title;

  let link: HTMLLinkElement | null = document.querySelector("link[rel*='icon']");
  if (!link) {
    link = document.createElement('link');
    link.rel = 'icon';
    document.head.appendChild(link);
  }
  link.href = favicon;
});

export default router;
