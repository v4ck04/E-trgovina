import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import { addItem, cartCount, cartTotal, parseCart, removeItem, setItemQuantity } from '../utils/cart.js'

const CART_KEY = 'cart'

const CartContext = createContext(null)

export function CartProvider({ children }) {
  const [items, setItems] = useState(() => parseCart(localStorage.getItem(CART_KEY)))

  useEffect(() => {
    localStorage.setItem(CART_KEY, JSON.stringify(items))
  }, [items])

  // Browser šalje 'storage' kada DRUGI tab promeni localStorage. Bez ovoga bi
  // tab sa starom korpom pregazio proizvode dodate u drugom tabu.
  useEffect(() => {
    function handleStorage(event) {
      // key je null kada drugi tab pozove localStorage.clear()
      if (event.key === CART_KEY || event.key === null) {
        setItems(parseCart(event.newValue))
      }
    }

    window.addEventListener('storage', handleStorage)
    return () => window.removeEventListener('storage', handleStorage)
  }, [])

  const add = useCallback((product, quantity = 1) => {
    setItems((current) => addItem(current, product, quantity))
  }, [])

  const updateQuantity = useCallback((productId, quantity) => {
    setItems((current) => setItemQuantity(current, productId, quantity))
  }, [])

  const remove = useCallback((productId) => {
    setItems((current) => removeItem(current, productId))
  }, [])

  const clear = useCallback(() => setItems([]), [])

  const value = useMemo(
    () => ({
      items,
      total: cartTotal(items),
      count: cartCount(items),
      add,
      updateQuantity,
      remove,
      clear,
    }),
    [items, add, updateQuantity, remove, clear],
  )

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>
}

// eslint-disable-next-line react-refresh/only-export-components
export function useCart() {
  const context = useContext(CartContext)
  if (!context) {
    throw new Error('useCart mora da se koristi unutar <CartProvider>.')
  }
  return context
}
