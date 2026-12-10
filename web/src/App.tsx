import { Route, Routes } from 'react-router';
import HomePage from '@/pages/HomePage';
import LoginPage from '@/pages/LoginPage';
import RegisterPage from '@/pages/RegisterPage';
import VerifyEmailPage from '@/pages/VerifyEmailPage';

function App() {
  return (
    <Routes>
      <Route path="/" element={<HomePage />} />
      <Route path="/inscription" element={<RegisterPage />} />
      <Route path="/connexion" element={<LoginPage />} />
      <Route path="/verifier-email" element={<VerifyEmailPage />} />
    </Routes>
  );
}

export default App;
