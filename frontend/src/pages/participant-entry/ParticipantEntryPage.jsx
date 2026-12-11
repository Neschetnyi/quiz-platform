import '../../styles/layout.css'
import './participant-entry-page.css'
import ParticipantForm from './components/ParticipantForm'

export default function ParticipantEntryPage() {
  return (
    <main className="page">
      <section className="login-card">
        <div className="login-card__header">
          <span className="login-card__label">ОЦЕНКА КОМПЕТЕНЦИЙ</span>
          <h1>Квиз-платформа</h1>
          <p>Введите данные участника, чтобы начать тестирование.</p>
        </div>

        <ParticipantForm />
      </section>
    </main>
  )
}
