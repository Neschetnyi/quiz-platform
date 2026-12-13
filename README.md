
# Квиз-платформа

Веб-приложение для проведения тестирований и квизов.

## Технологии

### Frontend
- React
- Vite
- React Router

### Backend
- PHP
- MySQL
- REST API

## Архитектура

- SPA-приложение размещается в `/quiz/`.
- Backend предоставляет REST API.
- Результаты прохождения сохраняются в MySQL.
- Конфигурации квизов хранятся на сервере.
- Проверка ответов и подсчёт баллов выполняются на backend.
- Результаты доступны организатору с возможностью экспорта в CSV.

## Разработка

Frontend:

```bash
cd frontend
npm install
npm run dev
```

Сборка:

```bash
npm run build
```
php -S localhost:8000 -t backend/public