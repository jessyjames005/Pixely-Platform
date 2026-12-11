import{t as e}from"./PixelyCalendar-bpOtNVBT.js";var t={title:`Design System / PixelyCalendar`,component:e,tags:[`autodocs`]},n={render:t=>({components:{PixelyCalendar:e},setup:()=>({args:t}),template:`<PixelyCalendar v-bind="args" />`}),parameters:{controls:{sortBy:`required`}},args:{initialView:`month`,initialDate:`2024-01-15`,events:[{id:`1`,title:`Team Meeting`,start:`2024-01-15T09:00:00`,end:`2024-01-15T10:00:00`,category:`business`},{id:`2`,title:`Lunch`,start:`2024-01-15T12:00:00`,allDay:!0,category:`personal`}],categories:[{id:`business`,label:`Business`,color:`rgb(var(--v-theme-primary))`},{id:`personal`,label:`Personal`,color:`rgb(var(--v-theme-success))`}]}},r={args:{initialView:`week`,initialDate:`2024-01-15`,events:[{id:`1`,title:`Team Meeting`,start:`2024-01-15T09:00:00`,end:`2024-01-15T10:00:00`,category:`business`}],categories:[{id:`business`,label:`Business`,color:`rgb(var(--v-theme-primary))`},{id:`personal`,label:`Personal`,color:`rgb(var(--v-theme-success))`}]}},i={args:{initialView:`day`,initialDate:`2024-01-15`,events:[{id:`1`,title:`Team Meeting`,start:`2024-01-15T09:00:00`,end:`2024-01-15T10:00:00`,category:`business`}],categories:[{id:`business`,label:`Business`,color:`rgb(var(--v-theme-primary))`},{id:`personal`,label:`Personal`,color:`rgb(var(--v-theme-success))`}]}},a={args:{initialView:`agenda`,initialDate:`2024-01-15`,events:[{id:`1`,title:`Team Meeting`,start:`2024-01-15T09:00:00`,end:`2024-01-15T10:00:00`,category:`business`},{id:`2`,title:`Client Call`,start:`2024-01-15T14:00:00`,end:`2024-01-15T15:00:00`,category:`personal`}],categories:[{id:`business`,label:`Business`,color:`rgb(var(--v-theme-primary))`},{id:`personal`,label:`Personal`,color:`rgb(var(--v-theme-success))`},{id:`family`,label:`Family`,color:`rgb(var(--v-theme-info))`}]}};n.parameters={...n.parameters,docs:{...n.parameters?.docs,source:{originalSource:`{
  render: args => ({
    components: {
      PixelyCalendar
    },
    setup: () => ({
      args
    }),
    template: '<PixelyCalendar v-bind="args" />'
  }),
  parameters: {
    controls: {
      sortBy: 'required'
    }
  },
  args: {
    initialView: 'month',
    initialDate: '2024-01-15',
    events: [{
      id: '1',
      title: 'Team Meeting',
      start: '2024-01-15T09:00:00',
      end: '2024-01-15T10:00:00',
      category: 'business'
    }, {
      id: '2',
      title: 'Lunch',
      start: '2024-01-15T12:00:00',
      allDay: true,
      category: 'personal'
    }],
    categories: [{
      id: 'business',
      label: 'Business',
      color: 'rgb(var(--v-theme-primary))'
    }, {
      id: 'personal',
      label: 'Personal',
      color: 'rgb(var(--v-theme-success))'
    }]
  }
}`,...n.parameters?.docs?.source}}},r.parameters={...r.parameters,docs:{...r.parameters?.docs,source:{originalSource:`{
  args: {
    initialView: 'week',
    initialDate: '2024-01-15',
    events: [{
      id: '1',
      title: 'Team Meeting',
      start: '2024-01-15T09:00:00',
      end: '2024-01-15T10:00:00',
      category: 'business'
    }],
    categories: [{
      id: 'business',
      label: 'Business',
      color: 'rgb(var(--v-theme-primary))'
    }, {
      id: 'personal',
      label: 'Personal',
      color: 'rgb(var(--v-theme-success))'
    }]
  }
}`,...r.parameters?.docs?.source}}},i.parameters={...i.parameters,docs:{...i.parameters?.docs,source:{originalSource:`{
  args: {
    initialView: 'day',
    initialDate: '2024-01-15',
    events: [{
      id: '1',
      title: 'Team Meeting',
      start: '2024-01-15T09:00:00',
      end: '2024-01-15T10:00:00',
      category: 'business'
    }],
    categories: [{
      id: 'business',
      label: 'Business',
      color: 'rgb(var(--v-theme-primary))'
    }, {
      id: 'personal',
      label: 'Personal',
      color: 'rgb(var(--v-theme-success))'
    }]
  }
}`,...i.parameters?.docs?.source}}},a.parameters={...a.parameters,docs:{...a.parameters?.docs,source:{originalSource:`{
  args: {
    initialView: 'agenda',
    initialDate: '2024-01-15',
    events: [{
      id: '1',
      title: 'Team Meeting',
      start: '2024-01-15T09:00:00',
      end: '2024-01-15T10:00:00',
      category: 'business'
    }, {
      id: '2',
      title: 'Client Call',
      start: '2024-01-15T14:00:00',
      end: '2024-01-15T15:00:00',
      category: 'personal'
    }],
    categories: [{
      id: 'business',
      label: 'Business',
      color: 'rgb(var(--v-theme-primary))'
    }, {
      id: 'personal',
      label: 'Personal',
      color: 'rgb(var(--v-theme-success))'
    }, {
      id: 'family',
      label: 'Family',
      color: 'rgb(var(--v-theme-info))'
    }]
  }
}`,...a.parameters?.docs?.source}}};var o=[`Default`,`WeekView`,`DayView`,`AgendaView`];export{a as AgendaView,i as DayView,n as Default,r as WeekView,o as __namedExportsOrder,t as default};