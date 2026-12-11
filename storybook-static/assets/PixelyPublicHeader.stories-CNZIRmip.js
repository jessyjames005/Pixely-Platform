import{t as e}from"./PixelyPublicHeader-ByAaXxpw.js";var t={title:`Design System / Components / PixelyPublicHeader`,component:e,tags:[`autodocs`],argTypes:{extensionAccent:{control:`color`},isAuthenticated:{control:`boolean`},showSearch:{control:`boolean`},userLoading:{control:`boolean`}}},n={args:{extensionName:`Cinema`,extensionAccent:`#032541`,showSearch:!0,searchPlaceholder:`Rechercher des films...`,language:`FR`,isAuthenticated:!1,navLinks:[{label:`Accueil`,to:`/`,active:!0},{label:`Films`,to:`/movies`},{label:`Acteurs`,to:`/cast`},{label:`Séries`,to:`/series`}]}},r={args:{extensionName:`Music`,extensionAccent:`#168A58`,showSearch:!0,searchPlaceholder:`Rechercher des artistes ou morceaux...`,language:`EN`,isAuthenticated:!0,userName:`Jean Dupont`,userEmail:`jean.dupont@pixely.test`,navLinks:[{label:`Discover`,to:`/`,active:!0},{label:`Library`,to:`/library`},{label:`Playlists`,to:`/playlists`}]}},i={args:{extensionName:`Gallery`,extensionAccent:`#7c3aed`,showSearch:!1,isAuthenticated:!0,userLoading:!0,userName:``,userEmail:``,navLinks:[{label:`Explore`,to:`/`,active:!0},{label:`Albums`,to:`/albums`}]}},a={args:{extensionName:`Store`,extensionAccent:`#b76e00`,showSearch:!1,isAuthenticated:!1,navLinks:[{label:`Catalog`,to:`/`,active:!0},{label:`Cart`,to:`/cart`},{label:`Orders`,to:`/orders`}]}};n.parameters={...n.parameters,docs:{...n.parameters?.docs,source:{originalSource:`{
  args: {
    extensionName: 'Cinema',
    extensionAccent: '#032541',
    showSearch: true,
    searchPlaceholder: 'Rechercher des films...',
    language: 'FR',
    isAuthenticated: false,
    navLinks: [{
      label: 'Accueil',
      to: '/',
      active: true
    }, {
      label: 'Films',
      to: '/movies'
    }, {
      label: 'Acteurs',
      to: '/cast'
    }, {
      label: 'Séries',
      to: '/series'
    }]
  }
}`,...n.parameters?.docs?.source}}},r.parameters={...r.parameters,docs:{...r.parameters?.docs,source:{originalSource:`{
  args: {
    extensionName: 'Music',
    extensionAccent: '#168A58',
    showSearch: true,
    searchPlaceholder: 'Rechercher des artistes ou morceaux...',
    language: 'EN',
    isAuthenticated: true,
    userName: 'Jean Dupont',
    userEmail: 'jean.dupont@pixely.test',
    navLinks: [{
      label: 'Discover',
      to: '/',
      active: true
    }, {
      label: 'Library',
      to: '/library'
    }, {
      label: 'Playlists',
      to: '/playlists'
    }]
  }
}`,...r.parameters?.docs?.source}}},i.parameters={...i.parameters,docs:{...i.parameters?.docs,source:{originalSource:`{
  args: {
    extensionName: 'Gallery',
    extensionAccent: '#7c3aed',
    showSearch: false,
    isAuthenticated: true,
    userLoading: true,
    userName: '',
    userEmail: '',
    navLinks: [{
      label: 'Explore',
      to: '/',
      active: true
    }, {
      label: 'Albums',
      to: '/albums'
    }]
  }
}`,...i.parameters?.docs?.source}}},a.parameters={...a.parameters,docs:{...a.parameters?.docs,source:{originalSource:`{
  args: {
    extensionName: 'Store',
    extensionAccent: '#b76e00',
    showSearch: false,
    isAuthenticated: false,
    navLinks: [{
      label: 'Catalog',
      to: '/',
      active: true
    }, {
      label: 'Cart',
      to: '/cart'
    }, {
      label: 'Orders',
      to: '/orders'
    }]
  }
}`,...a.parameters?.docs?.source}}};var o=[`Default`,`AuthenticatedUser`,`UserLoading`,`WithoutSearch`];export{r as AuthenticatedUser,n as Default,i as UserLoading,a as WithoutSearch,o as __namedExportsOrder,t as default};