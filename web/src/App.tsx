import { Route, Routes } from 'react-router';
import AnimalPage from '@/pages/AnimalPage';
import DiscoveryPage from '@/pages/DiscoveryPage';
import ForgotPasswordPage from '@/pages/ForgotPasswordPage';
import HomePage from '@/pages/HomePage';
import LoginPage from '@/pages/LoginPage';
import MyAnimalsPage from '@/pages/MyAnimalsPage';
import MyProfilePage from '@/pages/MyProfilePage';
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
      <Route path="/decouvrir" element={<DiscoveryPage />} />
      <Route path="/mon-profil" element={<MyProfilePage />} />
      <Route path="/mon-refuge" element={<MyShelterPage />} />
      <Route path="/mes-animaux" element={<MyAnimalsPage />} />
      <Route path="/mes-animaux/nouveau" element={<AnimalPage />} />
      <Route path="/mes-animaux/:id" element={<AnimalPage />} />
      <Route path="/verifier-email" element={<VerifyEmailPage />} />
      <Route path="/mot-de-passe-oublie" element={<ForgotPasswordPage />} />
      <Route path="/nouveau-mot-de-passe" element={<ResetPasswordPage />} />
    </Routes>
  );
}

export default App;
