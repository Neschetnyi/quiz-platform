
import { Link } from 'react-router-dom'
import { useApp } from '../../app/AppContext'
import '../../styles/layout.css'
import './games-page.css'

const games = [
  {
    title: 'SET with Friends',
    description:
      'Тренировка внимательности и логического мышления. Находите наборы карт, объединённые общими признаками.',
    url: 'https://setwithfriends.com/',
  },
  {
    title: '2048',
    description:
      'Числовая головоломка. Объединяйте одинаковые плитки, чтобы получить число 2048.',
    url: 'https://gabrielecirulli.github.io/2048/',
  },
  {
    title: 'Simon Says',
    description:
      'Проверьте память и концентрацию: повторяйте последовательность действий за игрой.',
    url: 'https://www.mathsisfun.com/games/simon-says.html',
  },
]

export default function GamesPage() {
  const { setDuckItem, setDuckState } = useApp()

  const handleBack = () => {
    setDuckItem('none')
    setDuckState('takeoff_gamepad')
  }

  return (
    <main className="page">
      <section className="login-card games-card">
        <div className="login-card__header">
          <span className="login-card__label">ИГРЫ</span>
          <h1>Попробуйте свои силы</h1>
          <p>
            Выберите игру и проверьте свою внимательность, память
            и логическое мышление.
          </p>
        </div>

        <div className="games-list">
          {games.map((game) => (
            <article className="game-card" key={game.title}>
              <h2>{game.title}</h2>
              <p>{game.description}</p>
              <a
                className="game-card__link"
                href={game.url}
                target="_blank"
                rel="noopener noreferrer"
              >
                Играть
              </a>
            </article>
          ))}
        </div>

        <Link
          className="games-card__back"
          to="/"
          onClick={handleBack}
        >
          Назад
        </Link>
      </section>
    </main>
  )
}
