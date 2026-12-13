import { BrowserRouter, Route, Routes } from 'react-router-dom'
import { AppProvider, useApp } from './AppContext'
import Header from '../components/header/Header'
import Mascot from '../components/mascot/Mascot'
import AssetLoader from '../components/loader/AssetLoader'
import StartPage from '../pages/start/StartPage'
import GamesPage from '../pages/games/GamesPage'
import ParticipantEntryPage from '../pages/participant-entry/ParticipantEntryPage'
import QuizPage from '../pages/quiz/QuizPage'
import NotFoundPage from '../pages/not-found/NotFoundPage'

function Footer() {
  return (
    <footer className="footer" />
  )
}

function AppContent() {
  const { isLoaded } = useApp()

  return (
    <div className="app">
      <Header />

      <main className="app__main">
        <AssetLoader />

        {isLoaded && (
          <Routes>
            <Route path="/" element={<StartPage />} />
            <Route path="/games" element={<GamesPage />} />
            <Route path="/participant" element={<ParticipantEntryPage />} />
            <Route path="/test" element={<QuizPage />} />
            <Route path="*" element={<NotFoundPage />} />
          </Routes>
        )}
      </main>

      <Footer />
      <Mascot />
    </div>
  )
}

export default function App() {
  return (
    <AppProvider>
      <BrowserRouter basename="/quiz">
        <AppContent />
      </BrowserRouter>
    </AppProvider>
  )
}