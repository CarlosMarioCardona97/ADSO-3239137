import { useState } from 'react';
import { api } from '../api.js';
import { ErrorMessage, Field, Notice } from '../ui.jsx';

// HU-02 · El admin da de alta archivistas. El contrato no incluye un listado de usuarios.
export default function ArchivistsPage() {
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState(null);
  const [notice, setNotice] = useState('');

  async function submit(event) {
    event.preventDefault();
    setError(null);
    setNotice('');
    try {
      const user = await api.createArchivist(username, password);
      setNotice(`Archivista «${user.username}» creado.`);
      setUsername('');
      setPassword('');
    } catch (failure) {
      setError(failure);
    }
  }

  return (
    <section>
      <h1>Archivistas</h1>
      <ErrorMessage error={error} />
      <Notice text={notice} />
      <form className="card inline-form" onSubmit={submit}>
        <Field label="Usuario">
          <input value={username} maxLength={120} required autoComplete="off" onChange={(e) => setUsername(e.target.value)} />
        </Field>
        <Field label="Contraseña (mínimo 8 caracteres)">
          <input type="password" value={password} minLength={8} required autoComplete="new-password" onChange={(e) => setPassword(e.target.value)} />
        </Field>
        <button type="submit">Crear archivista</button>
      </form>
    </section>
  );
}
