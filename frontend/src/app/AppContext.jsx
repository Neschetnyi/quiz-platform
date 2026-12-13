
import { createContext, useCallback, useContext, useRef, useState } from 'react'

const AppContext = createContext(null)

export function AppProvider({ children }) {
  const [isAssetsLoaded, setIsAssetsLoaded] = useState(false)
  const [isLoaded, setIsLoaded] = useState(false)
  const [duckState, setDuckState] = useState('idle')
  const [duckItem, setDuckItem] = useState('none')
  const [assetUrls, setAssetUrls] = useState({})
  const [loadingProgress, setLoadingProgress] = useState(0)
  const [loadingError, setLoadingError] = useState(null)

  const animationCallback = useRef(null)

  const playDuckAnimation = useCallback((animation, onMidpoint = null) => {
    animationCallback.current = onMidpoint
    setDuckState(animation)
  }, [])

  const triggerDuckAnimationMidpoint = useCallback(() => {
    const callback = animationCallback.current
    animationCallback.current = null

    callback?.()
  }, [])

  const finishDuckAnimation = useCallback(() => {
    animationCallback.current = null
    setDuckState('idle')
  }, [])

  return (
    <AppContext.Provider
      value={{
        isAssetsLoaded,
        setIsAssetsLoaded,
        isLoaded,
        setIsLoaded,
        duckState,
        setDuckState,
        duckItem,
        setDuckItem,
        playDuckAnimation,
        triggerDuckAnimationMidpoint,
        finishDuckAnimation,
        assetUrls,
        setAssetUrls,
        loadingProgress,
        setLoadingProgress,
        loadingError,
        setLoadingError,
      }}
    >
      {children}
    </AppContext.Provider>
  )
}

export function useApp() {
  const context = useContext(AppContext)

  if (!context) {
    throw new Error('useApp must be used within AppProvider')
  }

  return context
}
