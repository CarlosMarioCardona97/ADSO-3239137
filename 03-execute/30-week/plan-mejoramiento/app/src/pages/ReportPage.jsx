import { useState } from 'react';
import { api } from '../api.js';
import { ErrorMessage, Field } from '../ui.jsx';

const isoDay = (date) => date.toISOString().slice(0, 10);

// HU-10 · Expedientes más solicitados (solo admin). Usa los valores congelados en cada préstamo.
export default function ReportPage() {
  const today = new Date();
  const [from, setFrom] = useState(isoDay(new Date(today.getTime() - 30 * 86400000)));
  const [to, setTo] = useState(isoDay(today));
  const [rows, setRows] = useState(null);
  const [error, setError] = useState(null);

  async function submit(event) {
    event.preventDefault();
    setError(null);
    try {
      setRows((await api.mostRequested(from, to)).rows);
    } catch (failure) {
      setRows(null);
      setError(failure);
    }
  }

  return (
    <section>
      <h1>Expedientes más solicitados</h1>
      <ErrorMessage error={error} />
      <form className="filters" onSubmit={submit}>
        <Field label="Desde"><input type="date" value={from} required onChange={(e) => setFrom(e.target.value)} /></Field>
        <Field label="Hasta"><input type="date" value={to} required onChange={(e) => setTo(e.target.value)} /></Field>
        <button type="submit">Generar</button>
      </form>
      {rows && (
        <div className="table-wrap">
          <table>
            <thead><tr><th>Radicado</th><th>Título</th><th>Categoría</th><th>Veces solicitado</th></tr></thead>
            <tbody>
              {rows.map((row) => (
                <tr key={`${row.dossier_id}-${row.dossier_title}-${row.category_name}`}>
                  <td className="mono">{row.filing_number}</td>
                  <td>{row.dossier_title}</td>
                  <td>{row.category_name}</td>
                  <td><strong>{row.times_requested}</strong></td>
                </tr>
              ))}
              {rows.length === 0 && <tr><td colSpan="4" className="empty">No hubo préstamos en ese rango.</td></tr>}
            </tbody>
          </table>
        </div>
      )}
    </section>
  );
}
