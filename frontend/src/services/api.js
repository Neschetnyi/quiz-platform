
const API_BASE_URL = '/api'

async function request(endpoint, options = {}) {
  const response = await fetch(`${API_BASE_URL}${endpoint}`, {
    credentials: 'include',
    headers: {
      'Content-Type': 'application/json',
      ...options.headers,
    },
    ...options,
  })

  const responseText = await response.text()
  let data = null

  if (responseText) {
    try {
      data = JSON.parse(responseText)
    } catch {
      throw new Error('Сервер вернул некорректный ответ')
    }
  }

  if (!response.ok) {
    const error = new Error(
      data?.message || 'Ошибка взаимодействия с сервером',
    )

    error.status = response.status
    error.code = data?.code
    error.data = data

    throw error
  }

  return data
}

export function createAttempt(participantData) {
  return request('/attempts', {
    method: 'POST',
    body: JSON.stringify(participantData),
  })
}

export function getCurrentAttempt() {
  return request('/attempts/current')
}

export function submitAnswer(answerData) {
  return request('/attempts/answer', {
    method: 'POST',
    body: JSON.stringify(answerData),
  })
}
