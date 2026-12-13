
import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { createAttempt } from '../../../services/api'
import { specializations } from '../../../constants/specializations'
import { useApp } from '../../../app/AppContext'

export default function ParticipantForm() {
  const navigate = useNavigate()
  const { setDuckItem, setDuckState } = useApp()

  const [login, setLogin] = useState('')
  const [specialization, setSpecialization] = useState(specializations[0])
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
        specialization,
        project_count: 1,
      })

      if (data.status === 'in_progress' || data.status === 'completed') {
        setDuckItem('phones')
        setDuckState('takes_phones')
        navigate('/test')
      } else {
        setStatus('Не удалось начать тестирование.')
      }
    } catch (error) {
      if (error.code === 'RETRY_NOT_ALLOWED') {
        navigate('/test', {
          state: { retryMessage: error.message },
        })
        return
      }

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
      <select
        id="specialization"
        value={specialization}
        onChange={(event) => setSpecialization(event.target.value)}
      >
        {specializations.map((item) => (
          <option key={item} value={item}>
            {item}
          </option>
        ))}
      </select>

      <button type="submit" disabled={isSubmitting}>
        {isSubmitting ? 'Загрузка...' : 'Начать тестирование'}
      </button>

      {status && <p className="login-form__status">{status}</p>}
    </form>
  )
}
