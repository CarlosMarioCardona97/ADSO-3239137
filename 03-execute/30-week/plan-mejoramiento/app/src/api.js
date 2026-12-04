// Single point of contact with the API (docs/api-contract.md).
const BASE_URL = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api/v1';
const SESSION_KEY = 'archive.session';

export class ApiError extends Error {
  constructor(status, body) {
    super(body?.message ?? 'No se pudo completar la operación.');
    this.status = status;
    this.code = body?.code ?? 'UNKNOWN';
    this.details = body?.details ?? [];
  }
}

export function readSession() {
  try {
    const session = JSON.parse(sessionStorage.getItem(SESSION_KEY));
    return session && session.expiresAt > Date.now() ? session : null;
  } catch {
    return null;
  }
}

export function saveSession(session) {
  sessionStorage.setItem(SESSION_KEY, JSON.stringify(session));
}

export function clearSession() {
  sessionStorage.removeItem(SESSION_KEY);
}

async function send(path, { method = 'GET', json, formData } = {}) {
  const session = readSession();
  const headers = { Accept: 'application/json' };
  if (session) headers.Authorization = `Bearer ${session.token}`;
  if (json !== undefined) headers['Content-Type'] = 'application/json';

  let response;
  try {
    response = await fetch(`${BASE_URL}${path}`, {
      method,
      headers,
      body: json !== undefined ? JSON.stringify(json) : formData,
    });
  } catch {
    throw new ApiError(0, { message: 'No hay conexión con el servidor.' });
  }

  if (response.status === 401 && session) {
    clearSession();
    window.dispatchEvent(new Event('archive:session-expired'));
  }
  if (!response.ok) {
    throw new ApiError(response.status, await response.json().catch(() => null));
  }
  return response;
}

async function requestJson(path, options) {
  const response = await send(path, options);
  return response.status === 204 ? null : response.json();
}

function query(params) {
  const search = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value !== '' && value !== null && value !== undefined) search.set(key, value);
  });
  const text = search.toString();
  return text ? `?${text}` : '';
}

export const api = {
  login: (username, password) => requestJson('/auth/login', { method: 'POST', json: { username, password } }),
  createArchivist: (username, password) =>
    requestJson('/users', { method: 'POST', json: { username, password, role: 'archivist' } }),

  categories: () => requestJson('/categories'),

  dossiers: (params) => requestJson(`/dossiers${query(params)}`),
  createDossier: (body) => requestJson('/dossiers', { method: 'POST', json: body }),
  updateDossier: (id, body) => requestJson(`/dossiers/${id}`, { method: 'PUT', json: body }),
  retireDossier: (id) => requestJson(`/dossiers/${id}`, { method: 'DELETE' }),
  uploadCover: (id, file) => {
    const formData = new FormData();
    formData.append('file', file);
    // PHP does not parse multipart on PUT: send POST with _method=PUT, which Laravel treats as PUT.
    formData.append('_method', 'PUT');
    return requestJson(`/dossiers/${id}/cover`, { method: 'POST', formData });
  },
  coverUrl: async (id) => URL.createObjectURL(await (await send(`/dossiers/${id}/cover`)).blob()),
  removeCover: (id) => requestJson(`/dossiers/${id}/cover`, { method: 'DELETE' }),

  officials: (params) => requestJson(`/officials${query(params)}`),
  official: (id) => requestJson(`/officials/${id}`),
  createOfficial: (body) => requestJson('/officials', { method: 'POST', json: body }),

  loans: (params) => requestJson(`/loans${query(params)}`),
  loan: (id) => requestJson(`/loans/${id}`),
  lend: (officialId, dossierIds) =>
    requestJson('/loans', {
      method: 'POST',
      json: { official_id: officialId, items: dossierIds.map((id) => ({ dossier_id: id })) },
    }),
  returnItem: (loanId, itemId) => requestJson(`/loans/${loanId}/items/${itemId}/return`, { method: 'POST' }),
  overdue: () => requestJson('/loans/overdue'),

  mostRequested: (from, to) => requestJson(`/reports/most-requested${query({ from, to })}`),
};
