'use client';

import Image from 'next/image';
import dynamic from 'next/dynamic';
import { MotionConfig, motion, useReducedMotion } from 'framer-motion';
import { ArrowDown, ArrowUpRight, Globe2, Menu, X } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import TrackingForm from './tracking-form';
import { shipmentRoute } from './tracking-route';
import TransportShowcase, { transportModes } from './transport-showcase';

const HubMap = dynamic(() => import('./hub-map'), { ssr: false });

const nav = [
  ['Tentang', '#tentang'],
  ['Layanan Transportasi', '#layanan'],
  ['Jaringan Hub', '#jaringan'],
  ['Lacak Resi', '#lacak'],
];

const stagger = { visible: { transition: { staggerChildren: 0.12 } } };
const rise = {
  hidden: { opacity: 0, y: 20 },
  visible: { opacity: 1, y: 0, transition: { duration: 0.55, ease: [0.22, 1, 0.36, 1] } },
};

function Navbar({ loginUrl }) {
  const [open, setOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 16);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  return (
    <header className="site-header" data-scrolled={scrolled}>
      <div className="frame nav-inner">
        <a href="#beranda" className="wordmark" onClick={() => setOpen(false)}>Delixie<span>.</span></a>
        <button className="menu-toggle" type="button" aria-label={open ? 'Tutup menu' : 'Buka menu'} aria-expanded={open}
          aria-controls="main-nav" onClick={() => setOpen(!open)}>{open ? <X /> : <Menu />}</button>
        <nav id="main-nav" className="nav-links" data-open={open} aria-label="Navigasi utama"
          onKeyDown={(event) => { if (event.key === 'Escape') setOpen(false); }}>
          {nav.map(([label, href]) => <a key={href} href={href} onClick={() => setOpen(false)}>{label}</a>)}
          <a href={loginUrl} className="pill primary">Mulai Sekarang <ArrowUpRight size={16} /></a>
        </nav>
      </div>
    </header>
  );
}

function Hero({ reduced }) {
  return (
    <section id="beranda" className="hero">
      <Image src="/images/sunset-port.webp" alt="" fill preload sizes="100vw" className="hero-background object-cover" />
      <div className="frame hero-layout">
        <motion.div className="hero-copy" variants={stagger} initial={reduced ? false : 'hidden'} animate="visible">
          <motion.h1 className="display hero-title" variants={rise}>
            Ketahui perjalanan <em>kargomu,</em> dari awal hingga tiba
          </motion.h1>
          <motion.p className="lede" variants={rise}>
            Pantau status kargo darat, udara, dan laut. Cukup masukkan nomor resi untuk melihat posisi terakhir dan perkiraan tiba.
          </motion.p>
          <motion.a href="#lacak" className="hero-link" variants={rise}>
            Lacak Resi <ArrowDown size={17} />
          </motion.a>
        </motion.div>
        <div className="hero-visual" aria-hidden="true">
          <div className="orbit-badge" aria-hidden="true">
            <svg viewBox="0 0 120 120" className="orbit-text">
              <defs><path id="badge-circle" d="M60,60 m-43,0 a43,43 0 1,1 86,0 a43,43 0 1,1 -86,0" /></defs>
              <text textLength="267"><textPath href="#badge-circle">GLOBAL NETWORK · 24/7 TRACKING · </textPath></text>
            </svg>
            <Globe2 size={27} className="orbit-icon" strokeWidth={1.5} />
          </div>
        </div>
      </div>
    </section>
  );
}

function About() {
  return (
    <section id="tentang" className="about-section">
      <div className="frame about-layout">
        <div>
          <h2 className="display section-title">Dari pelabuhan hingga tujuan.</h2>
          <p className="lede">Delixie menyatukan informasi pengiriman darat, udara, dan laut. Pengirim dapat melihat status, riwayat perpindahan kargo, dan perkiraan tiba dari satu nomor resi.</p>
        </div>
        <div className="about-photo">
          <Image src="/images/warehouse.webp" alt="Truk kontainer di depan pusat distribusi Delixie" fill sizes="(min-width: 848px) 52vw, 100vw" className="object-cover" />
        </div>
      </div>
    </section>
  );
}

function Network({ hubs }) {
  const countries = new Set(hubs.map(({ country }) => country).filter(Boolean)).size;
  const [shipment, setShipment] = useState(null);
  const route = useMemo(() => shipmentRoute(shipment), [shipment]);
  return (
    <section id="jaringan" className="network-section">
      <div className="frame network-layout">
        <div>
          <h2 className="display section-title">Jaringan Hub &amp; Pelacakan</h2>
          <p className="network-description">Masukkan resi untuk membuka rute pengiriman, atau putar globe untuk menjelajahi hub.</p>
          <TrackingForm result={shipment} onResult={setShipment} />
          {!shipment && <dl className="network-stats">
            {hubs.length > 0 && <div><dt>Hub terpetakan</dt><dd>{hubs.length}</dd></div>}
            {countries > 0 && <div><dt>Negara</dt><dd>{countries}</dd></div>}
            <div><dt>Moda transportasi</dt><dd>{transportModes.length}</dd></div>
          </dl>}
        </div>
        <div className="network-map-column">
          <HubMap hubs={hubs} route={route} />
          {shipment && <p className="route-caption" role="status">{route
            ? 'Garis magenta menunjukkan perkiraan rute antarhub.'
            : 'Koordinat rute belum tersedia untuk pengiriman ini.'}</p>}
        </div>
      </div>
    </section>
  );
}

export default function Landing({ hubs, loginUrl }) {
  const reduced = useReducedMotion();
  return (
    <MotionConfig reducedMotion="user">
      <a className="skip-link" href="#beranda">Lewati navigasi</a>
      <Navbar loginUrl={loginUrl} />
      <main>
        <Hero reduced={reduced} />
        <About />
        <TransportShowcase reduced={reduced} />
        <Network hubs={hubs} />
      </main>
      <footer className="site-footer"><div className="frame footer-inner">
        <a href="#beranda" className="wordmark">Delixie<span>.</span></a>
        <a href={loginUrl}>Masuk ke portal <ArrowUpRight size={15} /></a>
      </div></footer>
    </MotionConfig>
  );
}
