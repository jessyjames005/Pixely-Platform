import{t as e}from"./PixelySymbol-f2wE8fgS.js";var t={title:`Design System / PixelySymbol`,component:e,tags:[`autodocs`],argTypes:{variant:{control:{type:`select`},options:[`color`,`white`,`monochrome`]},size:{control:`text`}}},n={args:{variant:`color`,size:`48`}},r={render:()=>({components:{PixelySymbol:e},template:`
      <div style="background-color: #101B3A; padding: 2rem; border-radius: 8px;">
        <PixelySymbol variant="white" size="48" />
      </div>
    `})},i={args:{variant:`monochrome`,size:`48`}};n.parameters={...n.parameters,docs:{...n.parameters?.docs,source:{originalSource:`{
  args: {
    variant: 'color',
    size: '48'
  }
}`,...n.parameters?.docs?.source}}},r.parameters={...r.parameters,docs:{...r.parameters?.docs,source:{originalSource:`{
  render: () => ({
    components: {
      PixelySymbol
    },
    template: \`
      <div style="background-color: #101B3A; padding: 2rem; border-radius: 8px;">
        <PixelySymbol variant="white" size="48" />
      </div>
    \`
  })
}`,...r.parameters?.docs?.source}}},i.parameters={...i.parameters,docs:{...i.parameters?.docs,source:{originalSource:`{
  args: {
    variant: 'monochrome',
    size: '48'
  }
}`,...i.parameters?.docs?.source}}};var a=[`Color`,`White`,`Monochrome`];export{n as Color,i as Monochrome,r as White,a as __namedExportsOrder,t as default};