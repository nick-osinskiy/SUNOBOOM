// Production and development share the same single-root startup.
const localDev=/^(localhost|127\.0\.0\.1)$/.test(location.hostname);
const enabled=!!document.querySelector('meta[name="sunoboom-vue-nav"][content="enabled"]');
// Read the same release URL as the preload. Two independent query versions
// can make the new HTML launch an older cached component bundle.
const bundled=document.querySelector('link[rel="modulepreload"][data-sb-vue-entry]')?.href;
const moduleUrl=enabled?(bundled||'../../dist/vue/sunoboom-vue.js'):localDev?'./entry.js':null;
if(moduleUrl&&window.SUNOBOOM_LEGACY_NAV){
 import(moduleUrl).then(({startApplication})=>startApplication()).catch(error=>{
  console.warn('[SUNOBOOM] Vue navigation unavailable; native interface retained.',error);
 });
}
