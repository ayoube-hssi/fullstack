import { createBrowserRouter } from 'react-router-dom'
import { RequireAuth } from '@/components/auth/RequireAuth'
import { RequireGuest } from '@/components/auth/RequireGuest'
import { RequirePermission } from '@/components/auth/RequirePermission'
import { RequireRole } from '@/components/auth/RequireRole'
import { LayoutPublic } from '@/components/layout/LayoutPublic'
import DashboardPage from '@/pages/DashboardPage'
import ErrorPage from '@/pages/ErrorPage'
import EventDetailPage from '@/pages/EventDetailPage'
import EventsPage from '@/pages/EventsPage'
import ForgotPasswordPage from '@/pages/ForgotPasswordPage'
import FormulaireEvenementPage from '@/pages/FormulaireEvenementPage'
import GestionEvenementsPage from '@/pages/GestionEvenementsPage'
import HomePage from '@/pages/HomePage'
import LoginPage from '@/pages/LoginPage'
import MesInscriptionsPage from '@/pages/MesInscriptionsPage'
import NotFoundPage from '@/pages/NotFoundPage'
import ParticipantsPage from '@/pages/ParticipantsPage'
import ProfilePage from '@/pages/ProfilePage'
import RegisterPage from '@/pages/RegisterPage'
import ResetPasswordPage from '@/pages/ResetPasswordPage'
import VerifyEmailPage from '@/pages/VerifyEmailPage'

export const router = createBrowserRouter([
  {
    path: '/',
    element: <LayoutPublic />,
    errorElement: <ErrorPage />,
    children: [
      { index: true, element: <HomePage /> },
      { path: 'evenements', element: <EventsPage /> },
      { path: 'evenements/:slug', element: <EventDetailPage /> },
      {
        element: <RequireGuest />,
        children: [
          { path: 'connexion', element: <LoginPage /> },
          { path: 'inscription', element: <RegisterPage /> },
          { path: 'mot-de-passe-oublie', element: <ForgotPasswordPage /> },
          { path: 'reinitialiser-mot-de-passe', element: <ResetPasswordPage /> },
        ],
      },
      {
        element: <RequireAuth />,
        children: [
          { path: 'verification-email', element: <VerifyEmailPage /> },
          { path: 'profil', element: <ProfilePage /> },
          { path: 'tableau-de-bord', element: <DashboardPage /> },
          { path: 'mes-inscriptions', element: <MesInscriptionsPage /> },
          {
            element: <RequirePermission permission="events.create" />,
            children: [
              { path: 'mes-evenements', element: <GestionEvenementsPage /> },
              { path: 'mes-evenements/nouveau', element: <FormulaireEvenementPage /> },
              { path: 'mes-evenements/:id/modifier', element: <FormulaireEvenementPage /> },
              { path: 'mes-evenements/:id/participants', element: <ParticipantsPage /> },
            ],
          },
        ],
      },
      {
        path: 'admin/acces',
        element: <RequireRole role="admin"><div className="rounded-xl border bg-card p-8"><h1 className="text-2xl font-semibold">Zone admin</h1><p className="mt-2 text-muted-foreground">Accès réservé aux administrateurs.</p></div></RequireRole>,
      },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
])
