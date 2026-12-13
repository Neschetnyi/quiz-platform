
import { useApp } from '../../app/AppContext'

import duckNoObjects from '../../assets/images/duck_no_objects.png'
import duckWithBooks from '../../assets/images/duck_with_books.png'
import duckWithGamepad from '../../assets/images/duck_with_gamepad.png'
import duckWithPhones from '../../assets/images/duck_with_phones.png'

import './mascot.css'

const duckImages = {
  none: duckNoObjects,
  books: duckWithBooks,
  gamepad: duckWithGamepad,
  phones: duckWithPhones,
}

const animationNames = {
  appear: 'duckAppear',
  thinking: 'duckComputing',
  happy: 'duckHappy',
  sad: 'duckSad',
  takes_books: 'duckTakesBooks',
  takes_gamepad: 'duckTakesGamepad',
  takes_phones: 'duckTakesPhones',
  takeoff_books: 'duckTakeoffBooks',
  takeoff_gamepad: 'duckTakeoffGamepad',
  takeoff_phones: 'duckTakeoffPhones',
}

export default function Mascot() {
  const {
    isAssetsLoaded,
    duckState,
    duckItem,
    assetUrls,
    triggerDuckAnimationMidpoint,
    finishDuckAnimation,
    setDuckState,
    setDuckItem,
    setIsLoaded,
  } = useApp()

  const animationName = animationNames[duckState]
  const animationUrl = animationName ? assetUrls[animationName] : null

  function handleAnimationEnd() {
    if (duckState === 'appear') {
      finishDuckAnimation()
      setIsLoaded(true)
      return
    }

    if (duckState === 'takeoff_phones') {
      setDuckItem('books')
      setDuckState('takeoff_books')
      return
    }

    if (duckState === 'takeoff_books') {
      setDuckItem('none')
      finishDuckAnimation()
      return
    }

    finishDuckAnimation()
  }

  if (!isAssetsLoaded && duckState === 'idle') {
    return null
  }

  if (animationUrl) {
    return (
      <div className="mascot">
        <video
          key={`${duckState}-${animationUrl}`}
          className="mascot__image"
          src={animationUrl}
          autoPlay
          muted
          playsInline
          onTimeUpdate={(event) => {
            const video = event.currentTarget

            if (
              video.duration > 0 &&
              video.currentTime / video.duration >= 0.5
            ) {
              triggerDuckAnimationMidpoint()
            }
          }}
          onEnded={handleAnimationEnd}
        />
      </div>
    )
  }

  return (
    <div className="mascot">
      <img
        className="mascot__image"
        src={duckImages[duckItem] || duckImages.none}
        alt=""
      />
    </div>
  )
}
