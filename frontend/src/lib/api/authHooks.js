import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { authApi } from '@/lib/api/auth'
import { isUnauthenticated } from '@/lib/api/errors'

export const authKeys = {
  me: ['auth', 'me'],
}

export function useMe(options = {}) {
  return useQuery({
    queryKey: authKeys.me,
    queryFn: async () => {
      try {
        return await authApi.me()
      } catch (error) {
        if (isUnauthenticated(error)) return null
        throw error
      }
    },
    staleTime: 60_000,
    retry: false,
    ...options,
  })
}

export function useLogin() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (payload) => authApi.login(payload),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: authKeys.me })
    },
  })
}

export function useRegister() {
  return useMutation({
    mutationFn: (payload) => authApi.register(payload),
  })
}

export function useLogout() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: () => authApi.logout(),
    onSuccess: async () => {
      queryClient.setQueryData(authKeys.me, null)
      await queryClient.invalidateQueries()
    },
  })
}

export function useForgotPassword() {
  return useMutation({
    mutationFn: (payload) => authApi.forgotPassword(payload),
  })
}

export function useResetPassword() {
  return useMutation({
    mutationFn: (payload) => authApi.resetPassword(payload),
  })
}

export function useResendVerification() {
  return useMutation({
    mutationFn: () => authApi.resendVerification(),
  })
}

export function useUpdateProfile() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (payload) => authApi.updateProfile(payload),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: authKeys.me })
    },
  })
}

export function useUpdatePassword() {
  return useMutation({
    mutationFn: (payload) => authApi.updatePassword(payload),
  })
}
