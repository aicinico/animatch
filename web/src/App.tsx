import { Route, Routes } from 'react-router';
import ForgotPasswordPage from '@/pages/ForgotPasswordPage';
import HomePage from '@/pages/HomePage';
import LoginPage from '@/pages/LoginPage';
import MyShelterPage from '@/pages/MyShelterPage';
import RegisterPage from '@/pages/RegisterPage';
import ResetPasswordPage from '@/pages/ResetPasswordPage';
import VerifyEmailPage from '@/pages/VerifyEmailPage';

function App() {
  return (
    <Routes>
      <Route path="/" element={<HomePage />} />
      <Route path="/inscription" element={<RegisterPage />} />
      <Route path="/connexion" element={<LoginPage />} />
      <Route path="/mon-refuge" element={<MyShelterPage />} />
      <Route path="/verifier-email" element={<VerifyEmailPage />} />
      <Route path="/mot-de-passe-oublie" element={<ForgotPasswordPage />} />
      <Route path="/nouveau-mot-de-passe" element={<ResetPasswordPage />} />
    </Routes>
  );
}

export default App;
