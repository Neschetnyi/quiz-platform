export default function QuestionCard({ question, questionNumber, totalQuestions }) {
  const progress = (questionNumber / totalQuestions) * 100

  return (
    <section className="question-card">
      <div className="question-card__progress">
        <span>Вопрос {questionNumber} из {totalQuestions}</span>
        <span>{Math.round(progress)}%</span>
      </div>

      <div className="question-card__progress-track">
        <div
          className="question-card__progress-value"
          style={{ width: `${progress}%` }}
        />
      </div>

      <h1 className="question-card__title">
        {question.question_text}
      </h1>
    </section>
  )
}