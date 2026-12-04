import { NavLink, Navigate, Route, Routes } from 'react-router-dom';
import { useAuth } from './auth.jsx';
import ArchivistsPage from './pages/ArchivistsPage.jsx';
import DossiersPage from './pages/DossiersPage.jsx';
import LendPage from './pages/LendPage.jsx';
import LoansPage from './pages/LoansPage.jsx';
import LoginPage from './pages/LoginPage.jsx';
import OfficialsPage from './pages/OfficialsPage.jsx';
import OverduePage from './pages/OverduePage.jsx';
import ReportPage from './pages/ReportPage.jsx';

function AdminOnly({ children }) {
  const { isAdmin } = useAuth();
  return isAdmin ? children : <Navigate to="/expedientes" replace />;
}

export default function App() {
  const { session, isAdmin, logout } = useAuth();

  if (!session) return <LoginPage />;

  return (
    <div className="layout">
      <header className="topbar">
        <strong className="brand">Archive</strong>
        <nav aria-label="Principal">
          <NavLink to="/expedientes">Expedientes</NavLink>
          <NavLink to="/funcionarios">Funcionarios</NavLink>
          <NavLink to="/prestar">Prestar</NavLink>
          <NavLink to="/prestamos">Préstamos</NavLink>
          <NavLink to="/vencidos">Vencidos</NavLink>
          {isAdmin && <NavLink to="/reporte">Reporte</NavLink>}
          {isAdmin && <NavLink to="/archivistas">Archivistas</NavLink>}
        </nav>
        <div className="user">
          <span>{session.username} · {isAdmin ? 'Administrador' : 'Archivista'}</span>
          <button type="button" className="secondary" onClick={logout}>Salir</button>
        </div>
      </header>
      <main className="content">
        <Routes>
          <Route path="/expedientes" element={<DossiersPage />} />
          <Route path="/funcionarios" element={<OfficialsPage />} />
          <Route path="/prestar" element={<LendPage />} />
          <Route path="/prestamos" element={<LoansPage />} />
          <Route path="/vencidos" element={<OverduePage />} />
          <Route path="/reporte" element={<AdminOnly><ReportPage /></AdminOnly>} />
          <Route path="/archivistas" element={<AdminOnly><ArchivistsPage /></AdminOnly>} />
          <Route path="*" element={<Navigate to="/expedientes" replace />} />
        </Routes>
      </main>
    </div>
  );
}
