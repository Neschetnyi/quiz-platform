
import '../../styles/layout.css'
import './start-page.css'
import { Link } from 'react-router-dom'

export default function StartPage() {
  return (
    <main className="page start-page">
      <section className="login-card">
        <div className="login-card__header">
          <span className="login-card__label">ОЦЕНКА КОМПЕТЕНЦИЙ</span>
          <h1>Квиз-платформа</h1>
          <p>Являетесь ли вы учеником Школы 21?</p>
        </div>

        <div className="start-options">
          <Link className="start-options__button" to="/participant">
            Да
          </Link>

          <Link className="start-options__button" to="/games">
            Нет
          </Link>
        </div>
      </section>
    </main>
  )
}
