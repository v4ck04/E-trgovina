import axios from 'axios'

export const TOKEN_KEY = 'auth_token'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api',
  timeout: 10000,
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_KEY)
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

/**
 * Pretvara grešku iz axios-a u poruku koju možemo da prikažemo korisniku.
 */
export function errorMessage(error, fallback = 'Došlo je do greške. Pokušajte ponovo.') {
  if (error?.response?.data?.message) {
    return error.response.data.message
  }
  if (error?.code === 'ECONNABORTED' || !error?.response) {
    return 'Server trenutno nije dostupan. Pokušajte ponovo kasnije.'
  }
  return fallback
}

/**
 * Vraća greške validacije po poljima ({ name: ['poruka'] }) iz Laravel 422 odgovora.
 */
export function validationErrors(error) {
  return error?.response?.status === 422 ? error.response.data.errors ?? {} : {}
}

export default api
