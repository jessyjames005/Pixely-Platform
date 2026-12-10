import{t as e}from"./PixelyLogo-BYQbuzsG.js";var t={title:`Design System / PixelyLogo`,component:e,tags:[`autodocs`],argTypes:{variant:{control:{type:`select`},options:[`color`,`dark-background`,`white`,`monochrome`]},size:{control:`text`}}},n={args:{variant:`color`,size:`180`}},r={render:()=>({components:{PixelyLogo:e},template:`
      <div style="background-color: #101B3A; padding: 2rem; border-radius: 8px;">
        <PixelyLogo variant="dark-background" size="180" />
      </div>
    `})},i={render:()=>({components:{PixelyLogo:e},template:`
      <div style="background-color: #101B3A; padding: 2rem; border-radius: 8px;">
        <PixelyLogo variant="white" size="180" />
      </div>
    `})},a={args:{variant:`monochrome`,size:`180`}};n.parameters={...n.parameters,docs:{...n.parameters?.docs,source:{originalSource:`{
  args: {
    variant: 'color',
    size: '180'
  }
}`,...n.parameters?.docs?.source}}},r.parameters={...r.parameters,docs:{...r.parameters?.docs,source:{originalSource:`{
  render: () => ({
    components: {
      PixelyLogo
    },
    template: \`
      <div style="background-color: #101B3A; padding: 2rem; border-radius: 8px;">
        <PixelyLogo variant="dark-background" size="180" />
      </div>
    \`
  })
}`,...r.parameters?.docs?.source}}},i.parameters={...i.parameters,docs:{...i.parameters?.docs,source:{originalSource:`{
  render: () => ({
    components: {
      PixelyLogo
    },
    template: \`
      <div style="background-color: #101B3A; padding: 2rem; border-radius: 8px;">
        <PixelyLogo variant="white" size="180" />
      </div>
    \`
  })
}`,...i.parameters?.docs?.source}}},a.parameters={...a.parameters,docs:{...a.parameters?.docs,source:{originalSource:`{
  args: {
    variant: 'monochrome',
    size: '180'
  }
}`,...a.parameters?.docs?.source}}};var o=[`Color`,`DarkBackground`,`White`,`Monochrome`];export{n as Color,r as DarkBackground,a as Monochrome,i as White,o as __namedExportsOrder,t as default};