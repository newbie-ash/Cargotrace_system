'use client';

import { ArrowRight, Search } from 'lucide-react';
import { useState } from 'react';

const statusLabels = {
  CREATED: 'Pengiriman dibuat', BOOKED: 'Dipesan', PICKED_UP: 'Dijemput', IN_TRANSIT: 'Dalam perjalanan',
  DELIVERED: 'Terkirim', CANCELLED: 'Dibatalkan', DELAYED: 'Terlambat',
};
const dates = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' });

export default function TrackingForm({ result, onResult }) {
  const [message, setMessage] = useState('');
  const [loading, setLoading] = useState(false);

  async function track(event) {
    event.preventDefault();
    if (loading) return;
    const value = new FormData(event.currentTarget).get('tracking_number').trim();
    setMessage('');
    onResult(null);
    if (!value) {
      setMessage('Masukkan nomor resi atau referensi.');
      return;
    }
    setLoading(true);

    try {
      const query = new URLSearchParams({ tracking_number: value });
      const response = await fetch('/tracking-result?' + query, {
        headers: { Accept: 'application/json' },
        cache: 'no-store',
        credentials: 'omit',
        signal: AbortSignal.timeout(12000),
      });
      if (response.status === 404) {
        setMessage('Nomor resi tidak ditemukan. Periksa kembali nomor yang kamu masukkan.');
        return;
      }
      if (response.status === 429) {
        setMessage('Terlalu banyak pencarian. Coba lagi dalam beberapa saat.');
        return;
      }
      if (!response.ok) throw new Error('Tracking service unavailable');
      const data = await response.json();
      if (!data.found || !data.shipment) throw new Error('Invalid tracking response');
      onResult(data.shipment);
    } catch {
      setMessage('Pelacakan sedang tidak tersedia. Coba lagi dalam beberapa saat.');
    } finally {
      setLoading(false);
    }
  }

  return (
    <div id="lacak" className="tracking-wrap" role="region" aria-labelledby="tracking-heading">
        <div className="tracking-card">
          <h2 id="tracking-heading" className="display">Lacak pengiriman</h2>
          <form onSubmit={track} className="tracking-form" aria-busy={loading}>
            <label className="tracking-input">
              <Search size={20} aria-hidden="true" />
              <span className="sr-only">Nomor resi atau referensi</span>
              <input name="tracking_number" placeholder="Nomor resi atau referensi" autoComplete="off" maxLength={50} required />
            </label>
            <button className="pill dark-button" disabled={loading} type="submit">
              {loading ? 'Melacak…' : 'Lacak Resi'} <ArrowRight size={17} />
            </button>
          </form>
          <div aria-live="polite">
            {message && <p className="track-message">{message}</p>}
            {result && (
              <div className="track-result">
                <h3>{result.shipment_number} <span>{statusLabels[result.current_status] || result.current_status}</span></h3>
                <p>{[result.origin?.name, result.destination?.name].filter(Boolean).join(' → ')}</p>
                {result.estimated_arrival && <p>Perkiraan tiba {dates.format(new Date(result.estimated_arrival))}</p>}
                {result.recent_events?.length > 0 && <ul>
                  {result.recent_events.map((item) => <li key={item.id}>
                    {statusLabels[item.status] || item.status}{item.location?.name && ' · ' + item.location.name}
                    {item.occurred_at && <time dateTime={item.occurred_at}>{dates.format(new Date(item.occurred_at))}</time>}
                  </li>)}
                </ul>}
              </div>
            )}
          </div>
        </div>
    </div>
  );
}
