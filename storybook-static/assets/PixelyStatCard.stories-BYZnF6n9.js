import{t as e}from"./PixelyStatCard-B-PdJBmR.js";var t={title:`Design System / PixelyStatCard`,component:e,tags:[`autodocs`]},n={render:()=>({components:{PixelyStatCard:e},template:`
      <PixelyStatCard
        label="Total Orders"
        value="155k"
        trend="+22%"
        trendDirection="up"
        hint="Last 4 Month"
        icon="mdi-cart-outline"
        iconColor="primary"
        iconBackground="rgba(var(--v-theme-primary), 0.12)"
      />
    `})},r={render:()=>({components:{PixelyStatCard:e},template:`
      <PixelyStatCard
        label="New Customers"
        value="2,856"
        trend="-8.1%"
        trendDirection="down"
        icon="mdi-account-group-outline"
        iconColor="error"
        iconBackground="rgba(var(--v-theme-error), 0.12)"
      />
    `})};n.parameters={...n.parameters,docs:{...n.parameters?.docs,source:{originalSource:`{
  render: () => ({
    components: {
      PixelyStatCard
    },
    template: \`
      <PixelyStatCard
        label="Total Orders"
        value="155k"
        trend="+22%"
        trendDirection="up"
        hint="Last 4 Month"
        icon="mdi-cart-outline"
        iconColor="primary"
        iconBackground="rgba(var(--v-theme-primary), 0.12)"
      />
    \`
  })
}`,...n.parameters?.docs?.source}}},r.parameters={...r.parameters,docs:{...r.parameters?.docs,source:{originalSource:`{
  render: () => ({
    components: {
      PixelyStatCard
    },
    template: \`
      <PixelyStatCard
        label="New Customers"
        value="2,856"
        trend="-8.1%"
        trendDirection="down"
        icon="mdi-account-group-outline"
        iconColor="error"
        iconBackground="rgba(var(--v-theme-error), 0.12)"
      />
    \`
  })
}`,...r.parameters?.docs?.source}}};var i=[`Default`,`Declining`];export{r as Declining,n as Default,i as __namedExportsOrder,t as default};