import { useCallback, useEffect, useState } from 'react';
import { api } from '../api.js';
import { useAuth } from '../auth.jsx';
import { ErrorMessage, Field, Notice, Pagination } from '../ui.jsx';

const EMPTY = { title: '', producing_office: '', filing_number: '', category_id: '', total_units: 1 };

// HU-03 y HU-04 · Catálogo de expedientes. Crear, editar, dar de baja y carátula son solo del admin.
export default function DossiersPage() {
  const { isAdmin } = useAuth();
  const [categories, setCategories] = useState([]);
  const [filters, setFilters] = useState({ q: '', category_id: '', page: 1 });
  const [data, setData] = useState(null);
  const [form, setForm] = useState(null);
  const [cover, setCover] = useState(null);
  const [error, setError] = useState(null);
  const [notice, setNotice] = useState('');

  const load = useCallback(async () => {
    try {
      setData(await api.dossiers({ ...filters, size: 20 }));
    } catch (failure) {
      setError(failure);
    }
  }, [filters]);

  useEffect(() => { load(); }, [load]);
  useEffect(() => { api.categories().then(setCategories).catch(setError); }, []);
  useEffect(() => () => { if (cover?.url) URL.revokeObjectURL(cover.url); }, [cover]);

  const startEdit = (dossier) => {
    setForm({
      id: dossier.id,
      title: dossier.title,
      producing_office: dossier.producing_office,
      filing_number: dossier.filing_number,
      category_id: dossier.category.id,
      total_units: dossier.total_units,
    });
    setError(null);
    setNotice('');
  };

  async function run(action, message) {
    setError(null);
    setNotice('');
    try {
      await action();
      setNotice(message);
      await load();
      return true;
    } catch (failure) {
      setError(failure);
      return false;
    }
  }

  async function save(event) {
    event.preventDefault();
    const { id, filing_number: filingNumber, ...rest } = form;
    const body = { ...rest, total_units: Number(form.total_units) };
    const done = await run(
      () => (id ? api.updateDossier(id, body) : api.createDossier({ ...body, filing_number: filingNumber })),
      id ? 'Expediente actualizado.' : 'Expediente creado.',
    );
    if (done) setForm(null);
  }

  async function showCover(dossier) {
    setError(null);
    try {
      setCover({ title: dossier.title, url: await api.coverUrl(dossier.id) });
    } catch (failure) {
      setError(failure);
    }
  }

  const retire = (dossier) => {
    if (window.confirm(`¿Dar de baja el expediente ${dossier.filing_number}? Seguirá en el historial.`)) {
      run(() => api.retireDossier(dossier.id), 'Expediente dado de baja.');
    }
  };

  const uploadCover = (dossier, file) => {
    if (file) run(() => api.uploadCover(dossier.id, file), 'Carátula guardada.');
  };

  return (
    <section>
      <div className="page-head">
        <h1>Expedientes</h1>
        {isAdmin && <button type="button" onClick={() => setForm(EMPTY)}>Nuevo expediente</button>}
      </div>
      <ErrorMessage error={error} />
      <Notice text={notice} />

      {form && (
        <form className="card form-grid" onSubmit={save}>
          <h2>{form.id ? 'Editar expediente' : 'Nuevo expediente'}</h2>
          <Field label="Título (asunto)">
            <input value={form.title} maxLength={250} required onChange={(e) => setForm({ ...form, title: e.target.value })} />
          </Field>
          <Field label="Dependencia productora">
            <input value={form.producing_office} maxLength={200} required onChange={(e) => setForm({ ...form, producing_office: e.target.value })} />
          </Field>
          <Field label="Número de radicado (AAAA-NNNNNN)">
            <input value={form.filing_number} disabled={Boolean(form.id)} required pattern="\d{4}-\d{6}" placeholder="2024-000153" onChange={(e) => setForm({ ...form, filing_number: e.target.value })} />
          </Field>
          <Field label="Categoría">
            <select value={form.category_id} required onChange={(e) => setForm({ ...form, category_id: e.target.value })}>
              <option value="">Seleccione…</option>
              {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
            </select>
          </Field>
          <Field label="Total de unidades">
            <input type="number" min="1" value={form.total_units} required onChange={(e) => setForm({ ...form, total_units: e.target.value })} />
          </Field>
          <div className="actions">
            <button type="submit">Guardar</button>
            <button type="button" className="secondary" onClick={() => setForm(null)}>Cancelar</button>
          </div>
        </form>
      )}

      <div className="filters">
        <Field label="Buscar">
          <input value={filters.q} placeholder="Título, dependencia o radicado" onChange={(e) => setFilters({ ...filters, q: e.target.value, page: 1 })} />
        </Field>
        <Field label="Categoría">
          <select value={filters.category_id} onChange={(e) => setFilters({ ...filters, category_id: e.target.value, page: 1 })}>
            <option value="">Todas</option>
            {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
        </Field>
      </div>

      <div className="table-wrap">
        <table>
          <thead>
            <tr><th>Radicado</th><th>Título</th><th>Dependencia</th><th>Categoría</th><th>Disponibles</th><th>Acciones</th></tr>
          </thead>
          <tbody>
            {data?.items.map((d) => (
              <tr key={d.id}>
                <td className="mono">{d.filing_number}</td>
                <td>{d.title}</td>
                <td>{d.producing_office}</td>
                <td>{d.category.name}</td>
                <td>{d.available_units} de {d.total_units}</td>
                <td className="row-actions">
                  {d.cover_key && <button type="button" className="link" onClick={() => showCover(d)}>Ver carátula</button>}
                  {isAdmin && (
                    <>
                      <button type="button" className="link" onClick={() => startEdit(d)}>Editar</button>
                      <label className="link">
                        {d.cover_key ? 'Cambiar carátula' : 'Subir carátula'}
                        <input type="file" hidden accept="image/jpeg,image/png" onChange={(e) => { uploadCover(d, e.target.files[0]); e.target.value = ''; }} />
                      </label>
                      {d.cover_key && <button type="button" className="link" onClick={() => run(() => api.removeCover(d.id), 'Carátula eliminada.')}>Quitar carátula</button>}
                      <button type="button" className="link danger" onClick={() => retire(d)}>Dar de baja</button>
                    </>
                  )}
                </td>
              </tr>
            ))}
            {data?.items.length === 0 && <tr><td colSpan="6" className="empty">No hay expedientes con esos filtros.</td></tr>}
          </tbody>
        </table>
      </div>
      <Pagination data={data} onPage={(page) => setFilters({ ...filters, page })} />

      {cover && (
        <div className="modal" role="dialog" aria-modal="true" aria-label={`Carátula de ${cover.title}`} onClick={() => setCover(null)}>
          <figure className="card">
            <img src={cover.url} alt={`Carátula de ${cover.title}`} />
            <figcaption>{cover.title}</figcaption>
            <button type="button" className="secondary" onClick={() => setCover(null)}>Cerrar</button>
          </figure>
        </div>
      )}
    </section>
  );
}
