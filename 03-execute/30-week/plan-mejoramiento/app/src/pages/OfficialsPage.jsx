import { useCallback, useEffect, useState } from 'react';
import { api } from '../api.js';
import { ErrorMessage, Field, Notice, Pagination } from '../ui.jsx';

// HU-05 · Funcionarios: se crean y se buscan; no se eliminan.
export default function OfficialsPage() {
  const [filters, setFilters] = useState({ q: '', page: 1 });
  const [data, setData] = useState(null);
  const [form, setForm] = useState({ full_name: '', document_number: '' });
  const [detail, setDetail] = useState(null);
  const [error, setError] = useState(null);
  const [notice, setNotice] = useState('');

  const load = useCallback(async () => {
    try {
      setData(await api.officials({ ...filters, size: 20 }));
    } catch (failure) {
      setError(failure);
    }
  }, [filters]);

  useEffect(() => { load(); }, [load]);

  async function create(event) {
    event.preventDefault();
    setError(null);
    setNotice('');
    try {
      await api.createOfficial(form);
      setForm({ full_name: '', document_number: '' });
      setNotice('Funcionario registrado.');
      await load();
    } catch (failure) {
      setError(failure);
    }
  }

  async function open(id) {
    setError(null);
    try {
      setDetail(await api.official(id));
    } catch (failure) {
      setError(failure);
    }
  }

  return (
    <section>
      <h1>Funcionarios</h1>
      <ErrorMessage error={error} />
      <Notice text={notice} />
      {detail && (
        <Notice text={`${detail.full_name} (${detail.document_number}) tiene ${detail.active_loans} expediente(s) sin devolver.`} />
      )}

      <form className="card inline-form" onSubmit={create}>
        <Field label="Nombre completo">
          <input value={form.full_name} maxLength={200} required onChange={(e) => setForm({ ...form, full_name: e.target.value })} />
        </Field>
        <Field label="Número de documento">
          <input value={form.document_number} maxLength={30} required onChange={(e) => setForm({ ...form, document_number: e.target.value })} />
        </Field>
        <button type="submit">Registrar</button>
      </form>

      <div className="filters">
        <Field label="Buscar">
          <input value={filters.q} placeholder="Nombre o documento" onChange={(e) => setFilters({ q: e.target.value, page: 1 })} />
        </Field>
      </div>

      <div className="table-wrap">
        <table>
          <thead><tr><th>Nombre</th><th>Documento</th><th>Acciones</th></tr></thead>
          <tbody>
            {data?.items.map((o) => (
              <tr key={o.id}>
                <td>{o.full_name}</td>
                <td className="mono">{o.document_number}</td>
                <td><button type="button" className="link" onClick={() => open(o.id)}>Ver sin devolver</button></td>
              </tr>
            ))}
            {data?.items.length === 0 && <tr><td colSpan="3" className="empty">No hay funcionarios con ese filtro.</td></tr>}
          </tbody>
        </table>
      </div>
      <Pagination data={data} onPage={(page) => setFilters({ ...filters, page })} />
    </section>
  );
}
