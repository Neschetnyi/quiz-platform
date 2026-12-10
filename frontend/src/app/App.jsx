
import { BrowserRouter, Route, Routes } from 'react-router-dom'
import StartPage from '../pages/start/StartPage'
import GamesPage from '../pages/games/GamesPage'
import ParticipantEntryPage from '../pages/participant-entry/ParticipantEntryPage'
import NotFoundPage from '../pages/not-found/NotFoundPage'

export default function App() {
  return (
    <BrowserRouter basename="/quiz">
      <Routes>
        <Route path="/" element={<StartPage />} />
        <Route path="/games" element={<GamesPage />} />
        <Route path="/participant" element={<ParticipantEntryPage />} />
        <Route path="*" element={<NotFoundPage />} />
      </Routes>
    </BrowserRouter>
  )
}
