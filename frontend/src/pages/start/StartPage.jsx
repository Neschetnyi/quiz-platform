
import { useNavigate } from 'react-router-dom'
import { useApp } from '../../app/AppContext'
import '../../styles/layout.css'
import './start-page.css'

export default function StartPage() {
  const navigate = useNavigate()
  const { setDuckItem, setDuckState } = useApp()

  const handleChoice = (item, animation, destination) => {
    setDuckItem(item)
    setDuckState(animation)
    navigate(destination)
  }

  return (
    <main className="page start-page">
      <section className="login-card">
        <div className="login-card__header">
          <span className="login-card__label">ОЦЕНКА КОМПЕТЕНЦИЙ</span>
          <h1>Квиз-платформа</h1>
          <p>Являетесь ли вы учеником Школы 21?</p>
        </div>

        <div className="start-options">
          <button
            className="start-options__button"
            type="button"
            onClick={() => handleChoice('books', 'takes_books', '/participant')}
          >
            Да
          </button>

          <button
            className="start-options__button"
            type="button"
            onClick={() => handleChoice('gamepad', 'takes_gamepad', '/games')}
          >
            Нет
          </button>
        </div>
      </section>
    </main>
  )
}
