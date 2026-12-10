import{t as e}from"./PixelyPasswordField-BR1jN62T.js";var t={title:`Design System / PixelyPasswordField`,component:e,tags:[`autodocs`]},n={render:()=>({components:{PixelyPasswordField:e},template:`
      <PixelyPasswordField label="Password" modelValue="Secret123" />
    `})},r={render:()=>({components:{PixelyPasswordField:e},template:`
      <PixelyPasswordField
        label="Password"
        modelValue=""
        :error-messages="['Password is required.']"
      />
    `})};n.parameters={...n.parameters,docs:{...n.parameters?.docs,source:{originalSource:`{
  render: () => ({
    components: {
      PixelyPasswordField
    },
    template: \`
      <PixelyPasswordField label="Password" modelValue="Secret123" />
    \`
  })
}`,...n.parameters?.docs?.source}}},r.parameters={...r.parameters,docs:{...r.parameters?.docs,source:{originalSource:`{
  render: () => ({
    components: {
      PixelyPasswordField
    },
    template: \`
      <PixelyPasswordField
        label="Password"
        modelValue=""
        :error-messages="['Password is required.']"
      />
    \`
  })
}`,...r.parameters?.docs?.source}}};var i=[`Default`,`WithError`];export{n as Default,r as WithError,i as __namedExportsOrder,t as default};