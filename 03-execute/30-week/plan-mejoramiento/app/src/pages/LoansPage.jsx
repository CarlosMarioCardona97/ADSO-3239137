import { useCallback, useEffect, useState } from 'react';
import { api } from '../api.js';
import { ErrorMessage, Field, Notice, Pagination, StatusBadge, formatDate } from '../ui.jsx';

// HU-07 y HU-08 · Listar préstamos, ver sus líneas y devolver una línea a la vez.
export default function LoansPage() {
  const [officials, setOfficials] = useState([]);
  const [filters, setFilters] = useState({ status: '', official_id: '', from: '', to: '', page: 1 });
  const [data, setData] = useState(null);
  const [error, setError] = useState(null);
  const [notice, setNotice] = useState('');

  const load = useCallback(async () => {
    try {
      setData(await api.loans({ ...filters, size: 10 }));
    } catch (failure) {
      setError(failure);
    }
  }, [filters]);

  useEffect(() => { load(); }, [load]);
  useEffect(() => { api.officials({ size: 50 }).then((page) => setOfficials(page.items)).catch(setError); }, []);

  const nameOf = (id) => officials.find((o) => o.id === id)?.full_name ?? 'Funcionario';
  const change = (key, value) => { setError(null); setFilters({ ...filters, [key]: value, page: 1 }); };

  async function giveBack(loan, item) {
    setError(null);
    setNotice('');
    try {
      await api.returnItem(loan.id, item.id);
      setNotice(`Devuelto: ${item.filing_number}.`);
      await load();
    } catch (failure) {
      setError(failure);
    }
  }

  return (
    <section>
      <h1>Préstamos</h1>
      <ErrorMessage error={error} />
      <Notice text={notice} />

      <div className="filters">
        <Field label="Estado">
          <select value={filters.status} onChange={(e) => change('status', e.target.value)}>
            <option value="">Todos</option>
            <option value="open">Abierto</option>
            <option value="overdue">Vencido</option>
            <option value="closed">Cerrado</option>
          </select>
        </Field>
        <Field label="Funcionario">
          <select value={filters.official_id} onChange={(e) => change('official_id', e.target.value)}>
            <option value="">Todos</option>
            {officials.map((o) => <option key={o.id} value={o.id}>{o.full_name}</option>)}
          </select>
        </Field>
        <Field label="Desde"><input type="date" value={filters.from} onChange={(e) => change('from', e.target.value)} /></Field>
        <Field label="Hasta"><input type="date" value={filters.to} onChange={(e) => change('to', e.target.value)} /></Field>
      </div>

      {data?.items.length === 0 && <p className="empty">No hay préstamos con esos filtros.</p>}
      {data?.items.map((loan) => (
        <article className="card loan" key={loan.id}>
          <header>
            <strong>{nameOf(loan.official_id)}</strong>
            <span className="muted">{formatDate(loan.loaned_at)}</span>
            <StatusBadge status={loan.status} />
          </header>
          <div className="table-wrap">
            <table>
              <thead><tr><th>Radicado</th><th>Título</th><th>Categoría</th><th>Vence</th><th>Devuelto</th><th></th></tr></thead>
              <tbody>
                {loan.items.map((item) => (
                  <tr key={item.id}>
                    <td className="mono">{item.filing_number}</td>
                    <td>{item.dossier_title}</td>
                    <td>{item.category_name}</td>
                    <td>{formatDate(item.due_at)}</td>
                    <td>{formatDate(item.returned_at)}</td>
                    <td>{!item.returned_at && <button type="button" className="link" onClick={() => giveBack(loan, item)}>Devolver</button>}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </article>
      ))}
      <Pagination data={data} onPage={(page) => setFilters({ ...filters, page })} />
    </section>
  );
}
