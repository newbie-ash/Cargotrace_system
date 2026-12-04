import 'maplibre-gl/dist/maplibre-gl.css';
import './globals.css';

export const metadata = {
  title: 'Delixie — Lacak perjalanan kargomu',
  description: 'Lacak status kargo darat, udara, dan laut serta jelajahi jaringan hub Delixie.',
};

export const viewport = { viewportFit: 'cover' };

export default function RootLayout({ children }) {
  return <html lang="id"><body>{children}</body></html>;
}
