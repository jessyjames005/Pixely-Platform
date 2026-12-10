import{t as e}from"./design-tokens-CxB344M9.js";var t=[{slug:`movies`,name:`Pixely Movies`,accent:e.light.movies.accent},{slug:`music`,name:`Pixely Music`,accent:e.light.music.primary},{slug:`gallery`,name:`Pixely Gallery`,accent:e.light.gallery.primary},{slug:`blog`,name:`Pixely Blog`,accent:e.light.blog.primary},{slug:`store`,name:`Pixely Store`,accent:e.light.store.primary}],n={title:`Brand / Official extension identities`,tags:[`autodocs`],parameters:{layout:`fullscreen`}},r={render:()=>({setup:()=>({identities:t}),template:`
      <main style="display: grid; gap: 1.5rem; padding: 2rem; background: #f5f7fb; color: #101b3a; font-family: Inter, sans-serif;">
        <header>
          <p style="margin: 0 0 .4rem; color: #667085; font-size: .75rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase;">P13.2A · Brand assets</p>
          <h1 style="margin: 0; font-size: 1.75rem;">Pixely extension identities</h1>
          <p style="margin: .5rem 0 0; color: #53658b;">Shared Pixely geometry, distinct extension pictograms and token-based accent colors.</p>
        </header>
        <section style="overflow: hidden; border: 1px solid #dfe5f2; border-radius: 1rem; background: #fff;">
          <img src="/brand/extensions/p13-brand-preview.svg" alt="Pixely brand board with extension identities, public site and administration examples" style="display: block; width: 100%; height: auto;">
        </section>
        <section style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
          <article v-for="identity in identities" :key="identity.slug" style="display: grid; gap: .75rem; padding: 1rem; border: 1px solid #dfe5f2; border-radius: 1rem; background: #fff;">
            <h2 :style="{ margin: 0, color: identity.accent, fontSize: '1rem' }">{{ identity.name }}</h2>
            <div style="display: grid; min-height: 5.5rem; place-items: center; padding: .5rem; border: 1px solid #e4e6ef; border-radius: .75rem; background: #fff;">
              <img :src="'/brand/extensions/' + identity.slug + '/logo-light.svg'" :alt="identity.name + ' logo for light backgrounds'" style="display: block; width: 100%; max-height: 4.5rem; object-fit: contain;">
            </div>
            <div style="display: grid; min-height: 5.5rem; place-items: center; padding: .5rem; border-radius: .75rem; background: #101b3a;">
              <img :src="'/brand/extensions/' + identity.slug + '/logo-dark.svg'" :alt="identity.name + ' logo for dark backgrounds'" style="display: block; width: 100%; max-height: 4.5rem; object-fit: contain;">
            </div>
            <div style="display: flex; align-items: center; gap: 1rem;">
              <img :src="'/brand/extensions/' + identity.slug + '/symbol.svg'" :alt="identity.name + ' compact symbol'" width="56" height="56">
              <img :src="'/brand/extensions/' + identity.slug + '/favicon.svg'" :alt="identity.name + ' favicon'" width="40" height="40">
              <span style="color: #667085; font-size: .8125rem;">Symbol · Favicon</span>
            </div>
          </article>
        </section>
      </main>
    `})};r.parameters={...r.parameters,docs:{...r.parameters?.docs,source:{originalSource:`{
  render: () => ({
    setup: () => ({
      identities
    }),
    template: \`
      <main style="display: grid; gap: 1.5rem; padding: 2rem; background: #f5f7fb; color: #101b3a; font-family: Inter, sans-serif;">
        <header>
          <p style="margin: 0 0 .4rem; color: #667085; font-size: .75rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase;">P13.2A · Brand assets</p>
          <h1 style="margin: 0; font-size: 1.75rem;">Pixely extension identities</h1>
          <p style="margin: .5rem 0 0; color: #53658b;">Shared Pixely geometry, distinct extension pictograms and token-based accent colors.</p>
        </header>
        <section style="overflow: hidden; border: 1px solid #dfe5f2; border-radius: 1rem; background: #fff;">
          <img src="/brand/extensions/p13-brand-preview.svg" alt="Pixely brand board with extension identities, public site and administration examples" style="display: block; width: 100%; height: auto;">
        </section>
        <section style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
          <article v-for="identity in identities" :key="identity.slug" style="display: grid; gap: .75rem; padding: 1rem; border: 1px solid #dfe5f2; border-radius: 1rem; background: #fff;">
            <h2 :style="{ margin: 0, color: identity.accent, fontSize: '1rem' }">{{ identity.name }}</h2>
            <div style="display: grid; min-height: 5.5rem; place-items: center; padding: .5rem; border: 1px solid #e4e6ef; border-radius: .75rem; background: #fff;">
              <img :src="'/brand/extensions/' + identity.slug + '/logo-light.svg'" :alt="identity.name + ' logo for light backgrounds'" style="display: block; width: 100%; max-height: 4.5rem; object-fit: contain;">
            </div>
            <div style="display: grid; min-height: 5.5rem; place-items: center; padding: .5rem; border-radius: .75rem; background: #101b3a;">
              <img :src="'/brand/extensions/' + identity.slug + '/logo-dark.svg'" :alt="identity.name + ' logo for dark backgrounds'" style="display: block; width: 100%; max-height: 4.5rem; object-fit: contain;">
            </div>
            <div style="display: flex; align-items: center; gap: 1rem;">
              <img :src="'/brand/extensions/' + identity.slug + '/symbol.svg'" :alt="identity.name + ' compact symbol'" width="56" height="56">
              <img :src="'/brand/extensions/' + identity.slug + '/favicon.svg'" :alt="identity.name + ' favicon'" width="40" height="40">
              <span style="color: #667085; font-size: .8125rem;">Symbol · Favicon</span>
            </div>
          </article>
        </section>
      </main>
    \`
  })
}`,...r.parameters?.docs?.source}}};var i=[`OfficialAssets`];export{r as OfficialAssets,i as __namedExportsOrder,n as default};