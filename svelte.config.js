import adapter from '@sveltejs/adapter-static';
import { vitePreprocess } from '@sveltejs/vite-plugin-svelte';
import { HIDE_IMAGE_SECTIONS } from './src/lib/imagePolicy.js';

const config = {
  preprocess: vitePreprocess(),
  kit: {
    adapter: adapter({
      pages: 'dist',
      assets: 'dist',
      strict: true
    }),
    paths: {
      relative: false
    },
    prerender: {
      // StandQuote no genera artículos de blog (entries() vacío en /blog/[slug]),
      // así que esa ruta sin páginas es esperada SOLO en esa marca; y con la web sin
      // secciones de imágenes (src/lib/imagePolicy.js) la galería /galeria/[slug] tampoco
      // genera páginas. Cualquier otra ruta prerenderizable no alcanzada sigue rompiendo
      // el build, como siempre.
      handleUnseenRoutes: ({ routes }) => {
        const isStandquote = process.env.PUBLIC_BRAND === 'standquote';
        const rest = routes.filter((r) => !(isStandquote && r === '/blog/[slug]') && !(HIDE_IMAGE_SECTIONS && r === '/galeria/[slug]'));
        if (rest.length) {
          throw new Error(`Rutas prerenderizables no alcanzadas: ${rest.join(', ')}`);
        }
      }
    },
    // Versión FIJA (determinista). Por defecto SvelteKit usa Date.now(), que inyecta un
    // token __sveltekit_<id> distinto en CADA página en cada build → todas las páginas
    // cambiaban de hash en cada build y el despliegue incremental tenía que resubirlas.
    // Con un nombre estable, las páginas no modificadas salen idénticas entre builds y
    // el deploy solo mueve lo que de verdad cambió. (El cache-busting lo dan los nombres
    // de chunk con hash de contenido, no este campo.)
    version: {
      name: 'standarte-static'
    },
    // CSS en fichero aparte (14/12/2026, decisión del usuario): con 102400 cada página llevaba
    // 139 KB del mismo CSS incrustado (el 57 % de una ficha). En fichero, el navegador y
    // Google lo descargan una vez y lo reutilizan en las 7.854 páginas.
    inlineStyleThreshold: 0
  }
};

export default config;
