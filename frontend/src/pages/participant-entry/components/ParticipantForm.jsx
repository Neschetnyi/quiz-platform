
import { useState } from 'react'
import { createAttempt } from '../../../services/api'

export default function ParticipantForm() {
  const [login, setLogin] = useState('')
  const [status, setStatus] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  async function handleSubmit(event) {
    event.preventDefault()

    if (!login.trim()) {
      setStatus('Введите логин участника')
      return
    }

    setIsSubmitting(true)
    setStatus('')

    try {
      const data = await createAttempt({
        login: login.trim(),
        specialization: 'Backend_TEST',
        project_count: 1,
      })

      if (data.status === 'in_progress') {
        setStatus('Попытка создана. Первый вопрос загружен.')
      } else if (data.status === 'completed') {
        setStatus('Тестирование уже завершено.')
      } else {
        setStatus('Не удалось начать тестирование.')
      }
    } catch (error) {
      setStatus(error.message)
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <form className="login-form" onSubmit={handleSubmit}>
      <label htmlFor="login">Логин участника</label>
      <input
        id="login"
        type="text"
        value={login}
        onChange={(event) => setLogin(event.target.value)}
        placeholder="Введите логин"
        autoComplete="username"
      />

      <label htmlFor="specialization">Специализация</label>
      <select id="specialization" value="Backend_TEST" disabled>
        <option value="Backend_TEST">Backend (тестовые данные)</option>
      </select>

      <p className="login-form__hint">
        Используется временная тестовая конфигурация: 1 проект, 21 вопрос.
      </p>

      <button type="submit" disabled={isSubmitting}>
        {isSubmitting ? 'Загрузка...' : 'Начать тестирование'}
      </button>

      {status && <p className="login-form__status">{status}</p>}
    </form>
  )
}
