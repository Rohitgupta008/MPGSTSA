import { defineConfig } from 'astro/config';
import { cpSync, rmSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

// GitHub Pages: BASE_PATH=/MPGSTSA/ and no SITE_URL.
// mpgstsa.org:  SITE_URL=https://mpgstsa.org adds page addresses for search engines and the files in hosting/.
const site = process.env.SITE_URL || undefined;

const hosting = {
  name: 'hosting',
  hooks: {
    'astro:build:done': ({ dir, pages }) => {
      const out = fileURLToPath(dir);
      const urls = pages.map((p) => p.pathname).filter((p) => !p.startsWith('404')).sort();
      writeFileSync(out + 'sitemap.xml', '<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n'
        + urls.map((p) => `<url><loc>${new URL(p, site).href}</loc></url>\n`).join('') + '</urlset>\n');
      writeFileSync(out + 'robots.txt', `User-agent: *\nAllow: /\nSitemap: ${new URL('sitemap.xml', site).href}\n`);
      cpSync(fileURLToPath(new URL('./hosting/', import.meta.url)), out, { recursive: true });
      rmSync(out + 'mockups', { recursive: true, force: true }); // the first design, not for the official address
    },
  },
};

export default defineConfig({
  site,
  base: process.env.BASE_PATH || '/',
  trailingSlash: 'always',
  devToolbar: { enabled: false },
  integrations: site ? [hosting] : [],
});
