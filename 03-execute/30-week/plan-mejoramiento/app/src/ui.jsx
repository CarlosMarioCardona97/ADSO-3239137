// Piezas de interfaz compartidas por las pantallas.

const dateFormat = new Intl.DateTimeFormat('es-CO', { dateStyle: 'medium', timeStyle: 'short' });

export const formatDate = (value) => (value ? dateFormat.format(new Date(value)) : '—');

const STATUS_LABELS = { open: 'Abierto', overdue: 'Vencido', closed: 'Cerrado' };

export function StatusBadge({ status }) {
  return <span className={`badge badge-${status}`}>{STATUS_LABELS[status] ?? status}</span>;
}

export function ErrorMessage({ error }) {
  if (!error) return null;
  return (
    <div className="alert" role="alert">
      <strong>{error.message}</strong>
      {error.details?.length > 0 && (
        <ul>
          {error.details.map((detail) => (
            <li key={`${detail.field}-${detail.issue}`}>{detail.field}: {detail.issue}</li>
          ))}
        </ul>
      )}
    </div>
  );
}

export function Notice({ text }) {
  return text ? <div className="notice" role="status">{text}</div> : null;
}

export function Pagination({ data, onPage }) {
  if (!data || data.total <= data.size) return null;
  const pages = Math.ceil(data.total / data.size);
  return (
    <nav className="pagination" aria-label="Paginación">
      <button type="button" className="secondary" disabled={data.page <= 1} onClick={() => onPage(data.page - 1)}>Anterior</button>
      <span>Página {data.page} de {pages} · {data.total} resultados</span>
      <button type="button" className="secondary" disabled={data.page >= pages} onClick={() => onPage(data.page + 1)}>Siguiente</button>
    </nav>
  );
}

export function Field({ label, children }) {
  return (
    <label className="field">
      <span>{label}</span>
      {children}
    </label>
  );
}
