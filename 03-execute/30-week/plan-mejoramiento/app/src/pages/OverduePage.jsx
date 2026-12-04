import { useCallback, useEffect, useState } from 'react';
import { api } from '../api.js';
import { ErrorMessage, Notice, formatDate } from '../ui.jsx';

// HU-09 · Expedientes vencidos, de más a menos días de retraso.
export default function OverduePage() {
  const [items, setItems] = useState(null);
  const [error, setError] = useState(null);
  const [notice, setNotice] = useState('');

  const load = useCallback(async () => {
    try {
      setItems((await api.overdue()).items);
    } catch (failure) {
      setError(failure);
    }
  }, []);

  useEffect(() => { load(); }, [load]);

  async function giveBack(row) {
    setError(null);
    setNotice('');
    try {
      await api.returnItem(row.loan_id, row.item_id);
      setNotice(`Devuelto: ${row.filing_number}.`);
      await load();
    } catch (failure) {
      setError(failure);
    }
  }

  return (
    <section>
      <h1>Vencidos</h1>
      <ErrorMessage error={error} />
      <Notice text={notice} />
      <div className="table-wrap">
        <table>
          <thead><tr><th>Radicado</th><th>Expediente</th><th>Funcionario</th><th>Venció</th><th>Días de retraso</th><th></th></tr></thead>
          <tbody>
            {items?.map((row) => (
              <tr key={row.item_id}>
                <td className="mono">{row.filing_number}</td>
                <td>{row.dossier_title}</td>
                <td>{row.official_name}</td>
                <td>{formatDate(row.due_at)}</td>
                <td><strong>{row.days_late}</strong></td>
                <td><button type="button" className="link" onClick={() => giveBack(row)}>Devolver</button></td>
              </tr>
            ))}
            {items?.length === 0 && <tr><td colSpan="6" className="empty">No hay expedientes vencidos.</td></tr>}
          </tbody>
        </table>
      </div>
    </section>
  );
}
