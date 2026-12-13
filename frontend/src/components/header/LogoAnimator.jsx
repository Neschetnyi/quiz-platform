
import { useState } from 'react'
import { useApp } from '../../app/AppContext'
import logo from '../../assets/images/logo.png'

export default function LogoAnimator() {
  const { isAssetsLoaded, assetUrls } = useApp()
  const [isIntroFinished, setIsIntroFinished] = useState(false)

  return (
    <div className="header__logo-container">
      {!isAssetsLoaded ? (
        <img src={logo} alt="Школа 21" className="header__logo" />
      ) : !isIntroFinished ? (
        <video
          key="logo-start"
          className="header__logo"
          src={assetUrls.logoStart}
          autoPlay
          muted
          playsInline
          onEnded={() => setIsIntroFinished(true)}
        />
      ) : (
        <video
          key="logo-live"
          className="header__logo"
          src={assetUrls.logoLive}
          autoPlay
          muted
          loop
          playsInline
        />
      )}
    </div>
  )
}
