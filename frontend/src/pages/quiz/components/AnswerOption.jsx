export default function AnswerOption({ answer, onSelect, disabled }) {
  return (
    <button
      className="answer-option"
      type="button"
      onClick={onSelect}
      disabled={disabled}
    >
      {answer}
    </button>
  )
}