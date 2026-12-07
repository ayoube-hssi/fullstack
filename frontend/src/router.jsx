import { createBrowserRouter } from 'react-router-dom'
import { LayoutPublic } from '@/components/layout/LayoutPublic'
import ErrorPage from '@/pages/ErrorPage'
import EventsPage from '@/pages/EventsPage'
import HomePage from '@/pages/HomePage'
import LoginPage from '@/pages/LoginPage'
import NotFoundPage from '@/pages/NotFoundPage'
import RegisterPage from '@/pages/RegisterPage'

export const router = createBrowserRouter([
  {
    path: '/',
    element: <LayoutPublic />,
    errorElement: <ErrorPage />,
    children: [
      { index: true, element: <HomePage /> },
      { path: 'evenements', element: <EventsPage /> },
      { path: 'connexion', element: <LoginPage /> },
      { path: 'inscription', element: <RegisterPage /> },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
])
