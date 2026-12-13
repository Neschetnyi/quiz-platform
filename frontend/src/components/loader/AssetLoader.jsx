
import { useEffect } from 'react'
import { useApp } from '../../app/AppContext'

import logo from '../../assets/images/logo.png'
import duckNoObjects from '../../assets/images/duck_no_objects.png'
import duckWithBooks from '../../assets/images/duck_with_books.png'
import duckWithGamepad from '../../assets/images/duck_with_gamepad.png'
import duckWithPhones from '../../assets/images/duck_with_phones.png'

import logoStart from '../../assets/video/logo_start.webm'
import logoLive from '../../assets/video/logo_live.webm'
import duckAppear from '../../assets/video/duck_appear.webm'
import duckComputing from '../../assets/video/duck_computing.webm'
import duckHappy from '../../assets/video/duck_happy.webm'
import duckSad from '../../assets/video/duck_sad.webm'
import duckTakesBooks from '../../assets/video/duck_takes_books.webm'
import duckTakesGamepad from '../../assets/video/duck_takes_gamepad.webm'
import duckTakesPhones from '../../assets/video/duck_takes_phones.webm'
import duckTakeoffBooks from '../../assets/video/duck_takeoff_books.webm'
import duckTakeoffGamepad from '../../assets/video/duck_takeoff_gamepad.webm'
import duckTakeoffPhones from '../../assets/video/duck_takeoff_phones.webm'

import './loader.css'

const images = [
  logo,
  duckNoObjects,
  duckWithBooks,
  duckWithGamepad,
  duckWithPhones,
]

const videos = {
  logoStart,
  logoLive,
  duckAppear,
  duckComputing,
  duckHappy,
  duckSad,
  duckTakesBooks,
  duckTakesGamepad,
  duckTakesPhones,
  duckTakeoffBooks,
  duckTakeoffGamepad,
  duckTakeoffPhones,
}

const totalAssets = images.length + Object.keys(videos).length

let loadingPromise = null

function loadImage(src) {
  return new Promise((resolve, reject) => {
    const image = new Image()

    image.onload = resolve
    image.onerror = () => reject(new Error(`Не удалось загрузить изображение: ${src}`))
    image.src = src
  })
}

async function loadVideo(src) {
  const response = await fetch(src)

  if (!response.ok) {
    throw new Error(`Не удалось загрузить видео: ${src}`)
  }

  return URL.createObjectURL(await response.blob())
}

function preloadAssets(onProgress) {
  if (loadingPromise) {
    return loadingPromise
  }

  loadingPromise = (async () => {
    let completedAssets = 0
    const createdUrls = []

    const updateProgress = () => {
      completedAssets += 1
      onProgress(Math.round((completedAssets / totalAssets) * 100))
    }

    try {
      const imageTasks = images.map(async (src) => {
        await loadImage(src)
        updateProgress()
      })

      const videoTasks = Object.entries(videos).map(async ([name, src]) => {
        const url = await loadVideo(src)
        createdUrls.push(url)
        updateProgress()

        return [name, url]
      })

      const results = await Promise.allSettled([
        ...imageTasks,
        ...videoTasks,
      ])

      const failedTask = results.find(
        (result) => result.status === 'rejected',
      )

      if (failedTask) {
        throw failedTask.reason
      }

      const loadedVideos = results
        .slice(images.length)
        .map((result) => result.value)

      return Object.fromEntries(loadedVideos)
    } catch (error) {
      createdUrls.forEach((url) => URL.revokeObjectURL(url))
      loadingPromise = null

      throw error
    }
  })()

  return loadingPromise
}

export default function AssetLoader() {
  const {
    isLoaded,
    setIsAssetsLoaded,
    setDuckState,
    setDuckItem,
    setAssetUrls,
    loadingProgress,
    setLoadingProgress,
    loadingError,
    setLoadingError,
  } = useApp()

  useEffect(() => {
    let isMounted = true

    preloadAssets(setLoadingProgress)
      .then((assetUrls) => {
        if (!isMounted) {
          return
        }

        setAssetUrls(assetUrls)
        setLoadingProgress(100)
        setDuckItem('none')
        setDuckState('appear')
        setIsAssetsLoaded(true)
      })
      .catch((error) => {
        if (isMounted) {
          setLoadingError(error.message)
        }
      })

    return () => {
      isMounted = false
    }
  }, [
    setIsAssetsLoaded,
    setDuckState,
    setDuckItem,
    setAssetUrls,
    setLoadingProgress,
    setLoadingError,
  ])

  if (isLoaded) {
    return null
  }

  return (
    <div className="loader">
      <div className="loader__content">
        {loadingError ? (
          <>
            <p className="loader__text">Не удалось загрузить приложение</p>
            <p className="loader__error">{loadingError}</p>
          </>
        ) : (
          <>
            <p className="loader__text">Загрузка приложения</p>

            <div className="loader__progress">
              <div
                className="loader__progress-value"
                style={{ width: `${loadingProgress}%` }}
              />
            </div>

            <p className="loader__percentage">{loadingProgress}%</p>
          </>
        )}
      </div>
    </div>
  )
}
