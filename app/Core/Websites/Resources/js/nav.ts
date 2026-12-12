import type { NavItem } from '@shared/navigation/types'
import { translate } from '@shared/plugins/i18n'

export const websiteNavItem: NavItem = {
  label: () => translate('core.ui_website.msg.website', 'Website'),
  to: '/admin/website/pages',
  icon: 'mdi-web',
  permission: 'website.pages.view',
  surfaces: ['admin'],
  children: [
    {
      label: () => translate('core.ui_website.msg.pages', 'Pages'),
      to: '/admin/website/pages',
      icon: 'mdi-file-document-outline',
      permission: 'website.pages.view',
      surfaces: ['admin'],
    },
    {
      label: () => translate('core.ui_website.msg.menus', 'Menus'),
      to: '/admin/website/menus',
      icon: 'mdi-menu',
      permission: 'website.menus.view',
      surfaces: ['admin'],
    },
  ],
}
