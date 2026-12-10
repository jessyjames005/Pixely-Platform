import{t as e}from"./PixelyWordmark-CIp9LRK6.js";var t={title:`Design System / PixelyWordmark`,component:e,tags:[`autodocs`],argTypes:{variant:{control:{type:`select`},options:[`navy`,`white`,`auto`]},size:{control:`text`}}},n={args:{variant:`navy`,size:`28px`}},r={render:()=>({components:{PixelyWordmark:e},template:`
      <div style="background-color: #101B3A; padding: 2rem; border-radius: 8px;">
        <PixelyWordmark variant="white" size="28px" />
      </div>
    `})},i={args:{variant:`auto`,size:`28px`}};n.parameters={...n.parameters,docs:{...n.parameters?.docs,source:{originalSource:`{
  args: {
    variant: 'navy',
    size: '28px'
  }
}`,...n.parameters?.docs?.source}}},r.parameters={...r.parameters,docs:{...r.parameters?.docs,source:{originalSource:`{
  render: () => ({
    components: {
      PixelyWordmark
    },
    template: \`
      <div style="background-color: #101B3A; padding: 2rem; border-radius: 8px;">
        <PixelyWordmark variant="white" size="28px" />
      </div>
    \`
  })
}`,...r.parameters?.docs?.source}}},i.parameters={...i.parameters,docs:{...i.parameters?.docs,source:{originalSource:`{
  args: {
    variant: 'auto',
    size: '28px'
  }
}`,...i.parameters?.docs?.source}}};var a=[`Navy`,`White`,`AutoTheme`];export{i as AutoTheme,n as Navy,r as White,a as __namedExportsOrder,t as default};