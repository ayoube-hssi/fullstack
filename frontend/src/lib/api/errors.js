import { api, ApiError } from '@/lib/api/client'

export function getFieldErrors(error) {
  if (!(error instanceof ApiError) || !Array.isArray(error.errors)) return {}
  const fieldErrors = {}
  for (const item of error.errors) {
    const pointer = typeof item?.source?.pointer === 'string' ? item.source.pointer : ''
    const field = pointer.replace('/data/attributes/', '').replace('/attributes/', '').replace(/\//g, '.')
    if (field && typeof item.detail === 'string' && !fieldErrors[field]) {
      fieldErrors[field] = item.detail
    }
  }
  return fieldErrors
}

export function getErrorMessage(error, fallback) {
  if (error instanceof ApiError && error.message) return error.message
  if (error instanceof Error && error.message) return error.message
  return fallback
}

export function isUnauthenticated(error) {
  return error instanceof ApiError && error.status === 401
}

export { ApiError, api }
