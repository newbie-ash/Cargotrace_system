'use client';

import Image from 'next/image';
import { motion } from 'framer-motion';
import { ArrowUpRight, Plane, Ship, Truck } from 'lucide-react';
import { useRef, useState } from 'react';

export const transportModes = [
  {
    id: 'truck', label: 'Truk', title: 'Pengiriman Darat', Icon: Truck,
    description: 'Pilih pengiriman darat untuk distribusi antarkota atau perjalanan dari pelabuhan ke gudang.',
    details: ['Penjemputan dan pengantaran antarkota', 'Pemantauan status di titik transit'],
  },
  {
    id: 'plane', label: 'Pesawat', title: 'Kargo Udara', Icon: Plane,
    description: 'Untuk muatan dengan tenggat ketat, gunakan jalur udara dan pantau perpindahannya melalui hub kargo.',
    details: ['Pengiriman antarabandara', 'Pembaruan status dan perkiraan tiba'],
  },
  {
    id: 'ship', label: 'Kapal', title: 'Angkutan Laut', Icon: Ship,
    description: 'Pantau pengiriman kontainer antarpelabuhan, dari keberangkatan hingga tiba di terminal tujuan.',
    details: ['Pengiriman kontainer melalui jalur laut', 'Pelacakan asal, tujuan, dan checkpoint'],
  },
];

export default function TransportShowcase({ reduced }) {
  const [selected, setSelected] = useState(0);
  const tabs = useRef([]);

  function navigate(event, index) {
    const n = transportModes.length;
    const target = {
      ArrowRight: (index + 1) % n,
      ArrowLeft: (index + n - 1) % n,
      Home: 0,
      End: n - 1,
    }[event.key];
    if (target === undefined) return;
    event.preventDefault();
    setSelected(target);
    tabs.current[target]?.focus();
  }

  return (
    <section id="layanan" className="services-section" aria-labelledby="transport-heading">
      <div className="frame">
        <h2 id="transport-heading" className="display section-title">Layanan Transportasi</h2>
        <div className="fleet-tabs" role="tablist" aria-label="Pilih moda transportasi">
          {transportModes.map(({ id, label, Icon }, index) => (
            <button key={id} id={`transport-tab-${id}`} ref={(element) => { tabs.current[index] = element; }}
              className="fleet-tab" type="button" role="tab" aria-selected={selected === index}
              aria-controls={`transport-panel-${id}`} tabIndex={selected === index ? 0 : -1}
              onClick={() => setSelected(index)} onKeyDown={(event) => navigate(event, index)}>
              <Icon size={20} strokeWidth={1.7} aria-hidden="true" />
              <span>{label}</span>
            </button>
          ))}
        </div>
        {transportModes.map(({ id, label, title, description, details }, index) => (
          <div key={id} id={`transport-panel-${id}`} role="tabpanel" aria-labelledby={`transport-tab-${id}`}
            hidden={selected !== index} tabIndex={selected === index ? 0 : -1}>
            {selected === index && (
              <motion.div className="fleet-display" data-vehicle={id}
                initial={reduced ? false : { opacity: 0, y: 8 }} animate={{ opacity: 1, y: 0 }}
                transition={{ duration: reduced ? 0 : 0.26 }}>
                <div className="fleet-art">
                  <Image src={`/images/fleet/${id}.png`} alt={`${label} kargo bermerek Delixie`} fill
                    sizes="(min-width: 850px) 56vw, 100vw" />
                </div>
                <div className="fleet-description">
                  <h3 className="display">{title}</h3>
                  <p>{description}</p>
                  <ul>{details.map((detail) => <li key={detail}>{detail}</li>)}</ul>
                  <a href="#lacak" className="pill fleet-link">Lacak Resi <ArrowUpRight size={16} aria-hidden="true" /></a>
                </div>
              </motion.div>
            )}
          </div>
        ))}
      </div>
    </section>
  );
}
