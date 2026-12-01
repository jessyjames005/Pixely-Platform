// Vue Router configuration for the administration area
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
import { useAuthStore } from "@core/auth/store/auth.store";
import { useExtensionsStore } from "@core/extensions/store/extensions.store";
import ExtensionsView from "@core/extensions/views/ExtensionsView.vue";
import ProfileView from '@core/users/views/ProfileView.vue'
import WebsitePagesView from "@core/websites/views/WebsitePagesView.vue";
import WebsiteMenusView from "@core/websites/views/WebsiteMenusView.vue";
import PublicPageView from "@core/websites/views/PublicPageView.vue";
import UserLayout from "@core/users/layouts/UserLayout.vue";
import UserDashboardView from "@core/users/views/UserDashboardView.vue";
import UserPreferencesView from "@core/users/views/UserPreferencesView.vue";
import UserFavoritesView from "@core/users/views/UserFavoritesView.vue";
import UserHistoryView from "@core/users/views/UserHistoryView.vue";
import { syncExtensionRoutes } from "./extensionRouteRegistry";
import { useNotify } from "@shared/composables/useNotify";
import { translate as t } from "@shared/plugins/i18n";
import { isAdminPath } from "@shared/navigation/navigationShell";
import type { NavItem } from "@shared/navigation/types";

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
    redirect: { name: "pixely-movies.home" },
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
    path: "/music/login",
    name: "music.login",
    component: () => import('@extensions/music/views/MusicLoginView.vue'),
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  {
    path: "/music/register",
    name: "music.register",
    component: () => import('@extensions/music/views/MusicRegisterView.vue'),
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  {
    path: "/cinema-movie/login",
    name: "cinema.login",
    component: () => import('@extensions/cinema-movie/views/CinemaLoginView.vue'),
    meta: { requiresAuth: false, surface: 'public' as const },
  },
  {
    path: "/cinema-movie/register",
    name: "cinema.register",
    component: () => import('@extensions/cinema-movie/views/CinemaRegisterView.vue'),
    meta: { requiresAuth: false, surface: 'public' as const },
  },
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

router.beforeEach(async (to) => {
  const authStore = useAuthStore();

  if (!authStore.initialized) {
    await authStore.checkAuth();
  }

  const isAdminDestination = isAdminPath(to.path);
  const requiresAuth = to.meta.requiresAuth === true || isAdminDestination;
  const requiresPermission = to.meta.requiresPermission as string | undefined;
  const surface = to.meta.surface as string | undefined;

  if (requiresAuth && !authStore.user) {
    return { name: "login" };
  }

  if (requiresPermission && authStore.user && !authStore.can(requiresPermission)) {
    return { name: "login" };
  }

  if (isAdminDestination && authStore.user) {
    const extensionsStore = useExtensionsStore();
    let extensionLoadingFailed = false;
    try {
      await extensionsStore.fetchNavigation(false, authStore.user.id);
    } catch (error) {
      // Core routes remain usable when runtime extension metadata is unavailable.
      // This is an operational failure, not an authorization or silent fallback.
      extensionLoadingFailed = true;
      console.error("Extension navigation could not be loaded.", error);
      const notify = useNotify();
      notify.error(t(
        "core.nav.msg.navigation_load_failed",
        "Navigation could not be loaded. Core administration remains available.",
      ));
    }

    const collectExtensionIds = (items: readonly NavItem[]): string[] =>
      items.flatMap((item) => [
        ...(item.extensionId ? [item.extensionId] : []),
        ...(item.children ? collectExtensionIds(item.children) : []),
      ]);

    const extensionIds = extensionsStore.navigationLoaded
      ? [...new Set(collectExtensionIds(extensionsStore.navigation))]
      : [];

    try {
      await syncExtensionRoutes(router, extensionIds);
    } catch (error) {
      // Failed modules must not remove or replace Core routes; report the
      // exact loader/registry failure while allowing the shell to continue.
      extensionLoadingFailed = true;
      console.error("Extension routes could not be loaded.", error);
      const notify = useNotify();
      notify.error(t(
        "core.nav.msg.routes_load_failed",
        "Extension routes could not be loaded. Core administration remains available.",
      ));
    }

    const resolved = router.resolve(to.fullPath);
    if (resolved.name !== to.name) {
      if (resolved.name === "public.page" && !extensionLoadingFailed) {
        const notify = useNotify();
        notify.warning(t(
          "core.nav.msg.extension_page_unavailable",
          "This extension page is unavailable or no longer visible.",
        ));
        return { name: "admin.dashboard", replace: true };
      }
      if (resolved.name === "public.page") {
        return { name: "admin.dashboard", replace: true };
      }
      return { path: to.fullPath, replace: true };
    }

    if (resolved.name === "public.page" && to.path.startsWith("/admin/")) {
      if (!extensionLoadingFailed) {
        const notify = useNotify();
        notify.warning(t(
          "core.nav.msg.extension_page_unavailable",
          "This extension page is unavailable or no longer visible.",
        ));
      }
      return { name: "admin.dashboard", replace: true };
    }
  }

  if (to.name === "login" && authStore.user) {
    return { name: "admin.dashboard" };
  }

  return true;
});

export default router;
