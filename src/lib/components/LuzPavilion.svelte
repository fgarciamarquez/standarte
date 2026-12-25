<script>
  // Bloque discreto de LuzPavilion (textos y reglas en $lib/luzpavilion.js).
  export let bloque = null;
</script>

{#if bloque}
  <aside class="luz" aria-label="LuzPavilion">
    {#if bloque.titulo}<p class="luz-titulo">{bloque.titulo}</p>{/if}
    <p>{bloque.texto}</p>
    <p class="luz-links">
      {#each bloque.links as l}<a href={l.href} target="_blank" rel="noopener">{l.label}</a>{/each}
    </p>
  </aside>
{/if}

<style>
  .luz { max-width: 1100px; margin: 36px auto; padding: 22px 24px; border: 1px solid #ddd3bf; border-radius: 10px; background: #fbf6ea; color: #2a2622; text-align: left; }
  .luz p { margin: 0 0 10px; font-size: 16px; line-height: 1.6; color: #2a2622; }
  .luz .luz-titulo { font-family: 'Roboto', sans-serif; font-weight: 900; font-size: 20px; line-height: 1.3; }
  .luz .luz-links { display: flex; flex-wrap: wrap; gap: 8px 22px; margin: 0; }
  .luz a { color: #8a3416; text-decoration: underline; text-underline-offset: 3px; }
  .luz a:hover { color: #5f220d; }
</style>
