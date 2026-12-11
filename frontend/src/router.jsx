import { createBrowserRouter } from 'react-router-dom'
import { RequireAuth } from '@/components/auth/RequireAuth'
import { RequireGuest } from '@/components/auth/RequireGuest'
import { RequireRole } from '@/components/auth/RequireRole'
import { LayoutPublic } from '@/components/layout/LayoutPublic'
import ErrorPage from '@/pages/ErrorPage'
import EventsPage from '@/pages/EventsPage'
import ForgotPasswordPage from '@/pages/ForgotPasswordPage'
import HomePage from '@/pages/HomePage'
import LoginPage from '@/pages/LoginPage'
import NotFoundPage from '@/pages/NotFoundPage'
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
      {
        element: <RequireGuest />,
        children: [
          { path: 'connexion', element: <LoginPage /> },
          { path: 'inscription', element: <RegisterPage /> },
          { path: 'mot-de-passe-oublie', element: <ForgotPasswordPage /> },
          { path: 'reinitialiser-mot-de-passe', element: <ResetPasswordPage /> },
        ],
      },
      { path: 'verification-email', element: <VerifyEmailPage /> },
      {
        element: <RequireAuth />,
        children: [
          { path: 'profil', element: <ProfilePage /> },
        ],
      },
      {
        element: <RequireRole role="admin" />,
        children: [
          {
            path: 'admin/acces',
            element: (
              <div className="mx-auto max-w-4xl py-8">
                <h1 className="text-2xl font-semibold">Zone admin</h1>
                <p className="text-muted-foreground mt-2">Accès réservé aux administrateurs.</p>
              </div>
            ),
          },
        ],
      },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
])
