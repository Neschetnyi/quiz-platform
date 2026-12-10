
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom'

function HomePage() {
  return <main>Квиз-платформа</main>
}

function NotFoundPage() {
  return <main>Страница не найдена</main>
}

export default function App() {
  return (
    <BrowserRouter basename="/quiz">
      <Routes>
        <Route path="/" element={<HomePage />} />
        <Route path="*" element={<NotFoundPage />} />
      </Routes>
    </BrowserRouter>
  )
}
