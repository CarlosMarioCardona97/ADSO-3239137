import { useEffect, useState } from 'react';
import { api } from '../api.js';
import { ErrorMessage, Field, Notice, formatDate } from '../ui.jsx';

const MAX_ITEMS = 3;

// HU-06 · Registrar un préstamo de 1 a 3 expedientes para un funcionario.
export default function LendPage() {
  const [officialQuery, setOfficialQuery] = useState('');
  const [officials, setOfficials] = useState([]);
  const [official, setOfficial] = useState(null);
  const [dossierQuery, setDossierQuery] = useState('');
  const [dossiers, setDossiers] = useState([]);
  const [selected, setSelected] = useState([]);
  const [error, setError] = useState(null);
  const [notice, setNotice] = useState('');

  useEffect(() => {
    let active = true;
    api.officials({ q: officialQuery, size: 8 })
      .then((page) => { if (active) setOfficials(page.items); })
      .catch((failure) => { if (active) setError(failure); });
    return () => { active = false; };
  }, [officialQuery]);

  useEffect(() => {
    let active = true;
    api.dossiers({ q: dossierQuery, size: 8 })
      .then((page) => { if (active) setDossiers(page.items); })
      .catch((failure) => { if (active) setError(failure); });
    return () => { active = false; };
  }, [dossierQuery]);

  const add = (dossier) => {
    if (selected.length < MAX_ITEMS && !selected.some((d) => d.id === dossier.id)) {
      setSelected([...selected, dossier]);
    }
  };

  async function submit() {
    setError(null);
    setNotice('');
    try {
      const loan = await api.lend(official.id, selected.map((d) => d.id));
      setNotice(`Préstamo registrado para ${official.full_name}. Vence el ${formatDate(loan.items[0].due_at)}.`);
      setSelected([]);
      setOfficial(null);
      setDossiers((await api.dossiers({ q: dossierQuery, size: 8 })).items);
    } catch (failure) {
      setError(failure);
    }
  }

  return (
    <section>
      <h1>Prestar expedientes</h1>
      <ErrorMessage error={error} />
      <Notice text={notice} />

      <div className="two-cols">
        <div className="card">
          <h2>1. Funcionario</h2>
          {official ? (
            <p><strong>{official.full_name}</strong> · {official.document_number}{' '}
              <button type="button" className="link" onClick={() => setOfficial(null)}>Cambiar</button>
            </p>
          ) : (
            <>
              <Field label="Buscar por nombre o documento">
                <input value={officialQuery} onChange={(e) => setOfficialQuery(e.target.value)} />
              </Field>
              <ul className="pick-list">
                {officials.map((o) => (
                  <li key={o.id}>
                    <button type="button" className="link" onClick={() => setOfficial(o)}>{o.full_name} · {o.document_number}</button>
                  </li>
                ))}
              </ul>
            </>
          )}
        </div>

        <div className="card">
          <h2>2. Expedientes ({selected.length} de {MAX_ITEMS})</h2>
          <Field label="Buscar por título o radicado">
            <input value={dossierQuery} onChange={(e) => setDossierQuery(e.target.value)} />
          </Field>
          <ul className="pick-list">
            {dossiers.map((d) => (
              <li key={d.id}>
                <button
                  type="button"
                  className="link"
                  disabled={d.available_units < 1 || selected.length >= MAX_ITEMS || selected.some((s) => s.id === d.id)}
                  onClick={() => add(d)}
                >
                  {d.filing_number} · {d.title} ({d.available_units} disp.)
                </button>
              </li>
            ))}
          </ul>
        </div>
      </div>

      <div className="card">
        <h2>3. Confirmar</h2>
        {selected.length === 0 && <p className="muted">Aún no ha elegido expedientes.</p>}
        <ul className="pick-list">
          {selected.map((d) => (
            <li key={d.id}>
              {d.filing_number} · {d.title}{' '}
              <button type="button" className="link danger" onClick={() => setSelected(selected.filter((s) => s.id !== d.id))}>Quitar</button>
            </li>
          ))}
        </ul>
        <button type="button" disabled={!official || selected.length === 0} onClick={submit}>Registrar préstamo</button>
      </div>
    </section>
  );
}
