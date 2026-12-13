
import { useEffect, useState } from 'react'
import { useLocation, useNavigate } from 'react-router-dom'
import { getCurrentAttempt, submitAnswer } from '../../services/api'
import { useApp } from '../../app/AppContext'
import QuestionCard from './components/QuestionCard'
import AnswerOption from './components/AnswerOption'
import '../../styles/layout.css'
import './quiz-page.css'

const TOTAL_QUESTIONS = 21

export default function QuizPage() {
  const navigate = useNavigate()
  const location = useLocation()
  const retryMessage = location.state?.retryMessage ?? ''
  const { setDuckState, setDuckItem } = useApp()

  const [question, setQuestion] = useState(null)
  const [result, setResult] = useState(null)
  const [showIncorrectQuestions, setShowIncorrectQuestions] = useState(false)
  const [isLoading, setIsLoading] = useState(true)
  const [isSubmitting, setIsSubmitting] = useState(false)
  const [error, setError] = useState('')

  function playResultAnimation(resultData) {
    setDuckState(resultData.passed ? 'happy' : 'sad')
  }

  function handleFinish() {
    setDuckItem('phones')
    setDuckState('takeoff_phones')
    navigate('/')
  }

  useEffect(() => {
    async function loadAttempt() {
      try {
        const data = await getCurrentAttempt()

        if (data.status === 'in_progress') {
          setQuestion(data.question)
        } else if (data.status === 'completed') {
          const resultData = data.result ?? data
          setResult(resultData)
          playResultAnimation(resultData)
        }
      } catch (error) {
        setError(error.message)
      } finally {
        setIsLoading(false)
      }
    }

    loadAttempt()
  }, [])

  async function handleAnswerSelect(answer) {
    if (isSubmitting || !question) {
      return
    }

    setIsSubmitting(true)
    setError('')
    setDuckItem('phones')
    setDuckState('thinking')

    try {
      const data = await submitAnswer({
        question_id: question.id,
        answer,
      })

      if (data.status === 'in_progress') {
        setQuestion(data.question)
      } else if (data.status === 'completed') {
        setQuestion(null)
        setResult(data.result)
        playResultAnimation(data.result)
      }
    } catch {
      try {
        const data = await getCurrentAttempt()

        if (data.status === 'in_progress') {
          setQuestion(data.question)
        } else if (data.status === 'completed') {
          const resultData = data.result ?? data
          setQuestion(null)
          setResult(resultData)
          playResultAnimation(resultData)
        }
      } catch {
        setError(
          'Не удалось проверить состояние попытки. Обновите страницу, чтобы восстановить тестирование.',
        )
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  if (isLoading) {
    return (
      <main className="page">
        <section className="login-card">
          <p>Загрузка тестирования...</p>
        </section>
      </main>
    )
  }

  if (result && showIncorrectQuestions) {
    const incorrectQuestions = result.incorrect_questions ?? []

    return (
      <main className="page">
        <section className="login-card quiz-card">
          <div className="login-card__header">
            <span className="login-card__label">РЕЗУЛЬТАТЫ</span>
            <h1>Вопросы с ошибками</h1>
            <p>
              Список вопросов, на которые были даны неправильные ответы.
            </p>
          </div>

          {incorrectQuestions.length > 0 ? (
            <ol className="quiz-card__incorrect-list">
              {incorrectQuestions.map((questionText, questionIndex) => (
                <li key={questionIndex}>{questionText}</li>
              ))}
            </ol>
          ) : (
            <p className="quiz-card__empty">
              Ошибок нет
            </p>
          )}

          <button
            className="quiz-card__secondary-button"
            type="button"
            onClick={() => setShowIncorrectQuestions(false)}
          >
            Вернуться к результатам
          </button>
        </section>
      </main>
    )
  }

  if (result) {
    return (
      <main className="page">
        <section className="login-card">
          <div className="login-card__header">
            <span className="login-card__label">РЕЗУЛЬТАТЫ</span>
            <h1>Тестирование завершено</h1>
            <p>
              Ваш результат: {result.score} из {result.max_score} баллов.
            </p>
          </div>

          <p>
            {result.passed
              ? 'Порог прохождения достигнут.'
              : 'Порог прохождения не достигнут.'}
          </p>

          <button
            className="quiz-card__secondary-button"
            type="button"
            onClick={() => setShowIncorrectQuestions(true)}
          >
            Посмотреть вопросы с ошибками
          </button>

          <button
            className="quiz-card__finish-button"
            type="button"
            onClick={handleFinish}
          >
            Завершить тестирование
          </button>

          {retryMessage && (
            <p className="quiz-card__status">{retryMessage}</p>
          )}
        </section>
      </main>
    )
  }

  if (!question) {
    return (
      <main className="page">
        <section className="login-card">
          <p>{error || 'Не удалось загрузить вопрос.'}</p>
        </section>
      </main>
    )
  }

  return (
    <main className="page">
      <section className="login-card quiz-card">
        <div className="login-card__header">
          <span className="login-card__label">ОЦЕНКА КОМПЕТЕНЦИЙ</span>
          <h1>Тестирование</h1>
        </div>

        <QuestionCard
          question={question}
          questionNumber={question.order}
          totalQuestions={TOTAL_QUESTIONS}
        />

        <div className="quiz-card__answers">
          {question.answers.map((answer) => (
            <AnswerOption
              key={answer}
              answer={answer}
              onSelect={() => handleAnswerSelect(answer)}
              disabled={isSubmitting}
            />
          ))}
        </div>

        {isSubmitting && (
          <p className="quiz-card__status">Проверка ответа...</p>
        )}

        {error && <p className="quiz-card__error">{error}</p>}
      </section>
    </main>
  )
}
