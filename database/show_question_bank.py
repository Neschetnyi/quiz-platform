
import json
import os

FILE_PATH = os.path.join(os.path.dirname(os.path.abspath(__file__)), "question_bank_updated.json")
MAX_CHARS = 12000


def clear_screen():
    os.system("cls" if os.name == "nt" else "clear")


def load_questions():
    with open(FILE_PATH, encoding="utf-8") as file:
        return file.readlines()


def split_into_chunks(lines):
    chunks = []
    current_chunk = []
    current_size = 0

    for line in lines:
        current_chunk.append(line)
        current_size += len(line)

        if current_size >= MAX_CHARS and line.strip() in ("},", "}"):
            chunks.append(current_chunk)
            current_chunk = []
            current_size = 0

    if current_chunk:
        chunks.append(current_chunk)

    return chunks


def main():
    lines = load_questions()
    chunks = split_into_chunks(lines)

    total_lines = len(lines)

    for chunk_number, chunk in enumerate(chunks, start=1):
        clear_screen()

        start_line = sum(
            len(previous_chunk)
            for previous_chunk in chunks[:chunk_number - 1]
        ) + 1

        end_line = start_line + len(chunk) - 1

        print(f"ЧАСТЬ {chunk_number} ИЗ {len(chunks)}")
        print(f"Строки: {start_line}–{end_line} из {total_lines}")
        print("=" * 70)
        print("".join(chunk), end="")
        print("\n" + "=" * 70)

        if chunk_number < len(chunks):
            input("Нажми Enter для следующей части...")

    print("\nКОНЕЦ ФАЙЛА.")
    print(f"Всего частей: {len(chunks)}")
    print(f"Всего строк: {total_lines}")


if __name__ == "__main__":
    main()
