import { defineConfig } from 'astro/config';

// When this goes to GitHub Pages at /MPGSTSA/, set BASE_PATH=/MPGSTSA/ for the build.
export default defineConfig({
  base: process.env.BASE_PATH || '/',
  trailingSlash: 'always',
  devToolbar: { enabled: false },
});
