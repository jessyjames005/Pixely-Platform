import{K as e,L as t,S as n,_ as r,b as i,g as a,h as o,m as s,mt as c,p as l,pt as u,x as d}from"./vue.esm-bundler-Byl6sioA.js";import{t as f}from"./VAvatar-DuNAHdME.js";import{t as p}from"./VCard-MYwuf0zA.js";import{t as m}from"./VChip-DCJdOf7I.js";import{t as h}from"./VIcon-DEKK5ZzX.js";var g={class:`d-flex align-center ga-3`},_={class:`d-flex flex-column`},v={class:`text-caption text-medium-emphasis text-uppercase font-weight-medium`},y={class:`text-h5 font-weight-bold mt-1`},b={key:0,class:`text-body-2 text-medium-emphasis mt-1`},x=n({__name:`PixelyStatCardBig`,props:{label:{default:`Metric`},value:{default:`0`},subtitle:{},icon:{default:`mdi-chart-line`},iconColor:{default:`primary`},iconBackground:{default:`rgb(var(--v-theme-primary-light))`},trend:{},trendDirection:{default:`up`}},setup(n){let x=n,S=l(()=>x.trendDirection===`down`?`rgb(var(--v-theme-error))`:x.trendDirection===`flat`?`rgb(var(--v-theme-on-surface-variant))`:`rgb(var(--v-theme-success))`),C=l(()=>`color-mix(in srgb, ${S.value} 12%, transparent)`),w=l(()=>x.trendDirection===`down`?`mdi-arrow-down`:x.trendDirection===`flat`?`mdi-minus`:`mdi-arrow-up`);return(l,x)=>(t(),o(p,{class:`d-flex align-start justify-space-between py-6 px-6`,style:{borderRadius:`var(--px-radius-lg)`,padding:`24px`,backgroundColor:`rgb(var(--v-theme-surface))`},elevation:`0`,border:``},{default:e(()=>[s(`div`,g,[d(f,{rounded:`lg`,size:`44`,style:u({backgroundColor:n.iconBackground})},{default:e(()=>[d(h,{icon:n.icon,color:n.iconColor},null,8,[`icon`,`color`])]),_:1},8,[`style`]),s(`div`,_,[s(`span`,v,c(n.label),1),s(`div`,y,c(n.value),1),n.subtitle?(t(),r(`div`,b,c(n.subtitle),1)):a(``,!0)])]),n.trend?(t(),o(m,{key:0,size:`small`,variant:`flat`,style:u({backgroundColor:C.value,color:`rgb(var(--v-theme-on-surface))`,fontWeight:600})},{default:e(()=>[d(h,{icon:w.value,color:S.value,size:`14`,start:``},null,8,[`icon`,`color`]),i(` `+c(n.trend),1)]),_:1},8,[`style`])):a(``,!0)]),_:1}))}}),S=x;x.__docgenInfo={exportName:`default`,displayName:`PixelyStatCardBig`,description:``,tags:{},props:[{name:`label`,required:!0,type:{name:`string`},defaultValue:{func:!1,value:`'Metric'`}},{name:`value`,required:!0,type:{name:`union`,elements:[{name:`string`},{name:`number`}]},defaultValue:{func:!1,value:`'0'`}},{name:`subtitle`,required:!1,type:{name:`string`}},{name:`icon`,required:!1,type:{name:`string`},defaultValue:{func:!1,value:`'mdi-chart-line'`}},{name:`iconColor`,required:!1,type:{name:`string`},defaultValue:{func:!1,value:`'primary'`}},{name:`iconBackground`,required:!1,type:{name:`string`},defaultValue:{func:!1,value:`'rgb(var(--v-theme-primary-light))'`}},{name:`trend`,required:!1,type:{name:`string`}},{name:`trendDirection`,required:!1,type:{name:`TrendDirection`},defaultValue:{func:!1,value:`'up'`}}],sourceFiles:[`/var/www/resources/js/design-system/components/crm/PixelyStatCardBig.vue`]};var C={title:`CRM / PixelyStatCardBig`,component:S,tags:[`autodocs`]},w={render:()=>({components:{PixelyStatCardBig:S},template:`
      <PixelyStatCardBig
        label="Total Orders"
        value="155k"
        subtitle="Last 4 Month"
        trend="+22%"
        trendDirection="up"
        icon="mdi-cart-outline"
        iconColor="primary"
        iconBackground="rgba(var(--v-theme-primary), 0.12)"
      />
    `})},T={render:()=>({components:{PixelyStatCardBig:S},template:`
      <PixelyStatCardBig
        label="New Customers"
        value="2,856"
        subtitle="Down from last week"
        trend="-8.1%"
        trendDirection="down"
        icon="mdi-account-group-outline"
        iconColor="error"
        iconBackground="rgba(var(--v-theme-error), 0.12)"
      />
    `})};w.parameters={...w.parameters,docs:{...w.parameters?.docs,source:{originalSource:`{
  render: () => ({
    components: {
      PixelyStatCardBig
    },
    template: \`
      <PixelyStatCardBig
        label="Total Orders"
        value="155k"
        subtitle="Last 4 Month"
        trend="+22%"
        trendDirection="up"
        icon="mdi-cart-outline"
        iconColor="primary"
        iconBackground="rgba(var(--v-theme-primary), 0.12)"
      />
    \`
  })
}`,...w.parameters?.docs?.source}}},T.parameters={...T.parameters,docs:{...T.parameters?.docs,source:{originalSource:`{
  render: () => ({
    components: {
      PixelyStatCardBig
    },
    template: \`
      <PixelyStatCardBig
        label="New Customers"
        value="2,856"
        subtitle="Down from last week"
        trend="-8.1%"
        trendDirection="down"
        icon="mdi-account-group-outline"
        iconColor="error"
        iconBackground="rgba(var(--v-theme-error), 0.12)"
      />
    \`
  })
}`,...T.parameters?.docs?.source}}};var E=[`Default`,`Declining`];export{T as Declining,w as Default,E as __namedExportsOrder,C as default};