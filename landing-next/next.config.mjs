import { fileURLToPath } from 'node:url';

const backendUrl = process.env.DELIXIE_BACKEND_URL || 'http://127.0.0.1:8000';

export default {
  turbopack: { root: fileURLToPath(new URL('..', import.meta.url)) },
  async rewrites() {
    return [{
      source: '/tracking-result',
      destination: new URL('/track-public', backendUrl).href,
    }];
  },
};
