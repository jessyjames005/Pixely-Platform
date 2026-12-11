import{F as e,K as t,L as n,M as r,S as i,_ as a,b as o,g as s,h as c,m as l,mt as u,nt as d,p as f,pt as p}from"./vue.esm-bundler-A3c_aFSm.js";import{t as m}from"./VCard-BI1JIm3k.js";import{t as h}from"./VChip-DOXNv427.js";var g={class:`d-flex align-center justify-space-between mb-2`},_={class:`text-caption text-medium-emphasis`},v={class:`text-h5 font-weight-bold mb-2`},y={key:0,class:`text-body-2 text-medium-emphasis mb-2`},b=i({__name:`PixelyTrendLine`,props:{label:{default:`Metric`},value:{default:`0`},subtitle:{default:``},icon:{default:`mdi-chart-line`},iconColor:{default:`primary`},iconBackground:{default:`rgba(var(--v-theme-primary), 0.12)`},trend:{default:``},trendDirection:{default:`up`},pointColor:{}},setup(i){let b=i,x=d(null),S=f(()=>b.trendDirection===`down`?`rgb(var(--v-theme-error))`:b.trendDirection===`flat`?`rgb(var(--v-theme-on-surface-variant))`:`rgb(var(--v-theme-success))`),C=f(()=>`color-mix(in srgb, ${S.value} 12%, transparent)`);function w(){let e=x.value;if(!e)return;let t=e.getContext(`2d`);if(!t)return;let n=e.parentElement.clientWidth;e.width=n,e.height=96;let r=b.trendDirection===`down`?`error`:b.trendDirection===`flat`?`on-surface-variant`:`success`,i=b.pointColor||`rgb(${getComputedStyle(e).getPropertyValue(`--v-theme-${r}`).trim()})`,a=[15,45,25,65,35,40,55,20,70,30,85,15];t.clearRect(0,0,n,96),t.beginPath(),t.strokeStyle=i,t.lineWidth=2.5,t.lineCap=`round`,t.lineJoin=`round`;let o=n/(a.length-1);a.forEach((e,n)=>{let r=n*o,i=96-e*1.2;n===0?t.moveTo(r,i):t.lineTo(r,i)}),t.stroke(),a.forEach((e,n)=>{let r=n*o,a=96-e*1.2;t.beginPath(),t.fillStyle=i,t.arc(r,a,3.5,0,Math.PI*2),t.fill()})}let T;return e(()=>{w();let e=x.value?.closest(`.v-application`);e&&(T=new MutationObserver(w),T.observe(e,{attributes:!0,attributeFilter:[`class`]}))}),r(()=>T?.disconnect()),(e,r)=>(n(),c(m,{class:`d-flex flex-column align-start pa-4`,style:{borderRadius:`16px`,padding:`16px`,backgroundColor:`rgb(var(--v-theme-surface))`},elevation:`0`,border:``},{default:t(()=>[l(`div`,g,[l(`span`,_,u(i.label),1),i.trend?(n(),c(h,{key:0,size:`x-small`,variant:`flat`,style:p({backgroundColor:C.value,color:`rgb(var(--v-theme-on-surface))`,border:`1px solid ${S.value}`,fontWeight:600})},{default:t(()=>[o(u(i.trend),1)]),_:1},8,[`style`])):s(``,!0)]),l(`div`,v,u(i.value),1),i.subtitle?(n(),a(`div`,y,u(i.subtitle),1)):s(``,!0),l(`canvas`,{ref_key:`canvasRef`,ref:x,class:`w-full h-16`,style:{borderRadius:`8px`}},null,512)]),_:1}))}}),x=b;b.__docgenInfo={exportName:`default`,displayName:`PixelyTrendLine`,description:``,tags:{},props:[{name:`label`,required:!1,type:{name:`string`},defaultValue:{func:!1,value:`'Metric'`}},{name:`value`,required:!1,type:{name:`union`,elements:[{name:`string`},{name:`number`}]},defaultValue:{func:!1,value:`'0'`}},{name:`subtitle`,required:!1,type:{name:`string`},defaultValue:{func:!1,value:`''`}},{name:`icon`,required:!1,type:{name:`string`},defaultValue:{func:!1,value:`'mdi-chart-line'`}},{name:`iconColor`,required:!1,type:{name:`string`},defaultValue:{func:!1,value:`'primary'`}},{name:`iconBackground`,required:!1,type:{name:`string`},defaultValue:{func:!1,value:`'rgba(var(--v-theme-primary), 0.12)'`}},{name:`trend`,required:!1,type:{name:`string`},defaultValue:{func:!1,value:`''`}},{name:`trendDirection`,required:!1,type:{name:`union`,elements:[{name:`"up"`},{name:`"down"`},{name:`"flat"`}]},defaultValue:{func:!1,value:`'up'`}},{name:`pointColor`,required:!1,type:{name:`string`}}],sourceFiles:[`/var/www/resources/js/design-system/components/crm/PixelyTrendLine.vue`]};var S={title:`CRM / PixelyTrendLine`,component:x,tags:[`autodocs`]},C={render:()=>({components:{PixelyTrendLine:x},template:`
      <PixelyTrendLine
        label="Organic Sessions"
        value="89k"
        subtitle="2022"
        trend="+12%"
        trendDirection="up"
        icon="mdi-chart-line"
        iconColor="success"
        iconBackground="rgba(var(--v-theme-success), 0.12)"
      />
    `})};C.parameters={...C.parameters,docs:{...C.parameters?.docs,source:{originalSource:`{
  render: () => ({
    components: {
      PixelyTrendLine
    },
    template: \`
      <PixelyTrendLine
        label="Organic Sessions"
        value="89k"
        subtitle="2022"
        trend="+12%"
        trendDirection="up"
        icon="mdi-chart-line"
        iconColor="success"
        iconBackground="rgba(var(--v-theme-success), 0.12)"
      />
    \`
  })
}`,...C.parameters?.docs?.source}}};var w=[`Default`];export{C as Default,w as __namedExportsOrder,S as default};