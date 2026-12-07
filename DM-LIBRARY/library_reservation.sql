-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Хост: localhost
-- Время создания: Дек 07 2026 г., 09:38
-- Версия сервера: 10.4.32-MariaDB
-- Версия PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `library_reservation`
--

-- --------------------------------------------------------

--
-- Структура таблицы `authors`
--

CREATE TABLE `authors` (
  `id_author` int(11) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `birth_year` int(11) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `authors`
--

INSERT INTO `authors` (`id_author`, `last_name`, `first_name`, `middle_name`, `birth_year`, `country`) VALUES
(1, 'Пушкин', 'Александр', 'Сергеевич', 1799, 'Россия'),
(2, 'Толстой', 'Лев', 'Николаевич', 1828, 'Россия'),
(3, 'Достоевский', 'Фёдор', 'Михайлович', 1821, 'Россия'),
(4, 'Чехов', 'Антон', 'Павлович', 1860, 'Россия'),
(5, 'Булгаков', 'Михаил', 'Афанасьевич', 1891, 'Россия'),
(6, 'Тургенев', 'Иван', 'Сергеевич', 1818, 'Россия'),
(7, 'Гоголь', 'Николай', 'Васильевич', 1809, 'Россия'),
(8, 'Есенин', 'Сергей', 'Александрович', 1895, 'Россия'),
(9, 'Лермонтов', 'Михаил', 'Юрьевич', 1814, 'Россия'),
(10, 'Довлатов', 'Сергей', 'Донатович', 1941, 'Россия');

-- --------------------------------------------------------

--
-- Структура таблицы `books`
--

CREATE TABLE `books` (
  `id_book` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `author_id` int(11) NOT NULL,
  `genre_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `publisher_id` int(11) DEFAULT NULL,
  `year_published` int(11) DEFAULT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `pages` int(11) DEFAULT NULL,
  `language` varchar(50) DEFAULT 'Русский',
  `description` text DEFAULT NULL,
  `total_copies` int(11) NOT NULL DEFAULT 1,
  `available_copies` int(11) NOT NULL DEFAULT 1,
  `cover_image` varchar(255) DEFAULT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `books`
--

INSERT INTO `books` (`id_book`, `title`, `author_id`, `genre_id`, `category_id`, `publisher_id`, `year_published`, `isbn`, `pages`, `language`, `description`, `total_copies`, `available_copies`, `cover_image`, `added_at`) VALUES
(1, 'Евгений Онегин', 1, 8, 1, 5, 2020, '978-5-389-00001-1', 256, 'Русский', 'Роман в стихах А.С. Пушкина', 3, 3, NULL, '2026-12-07 08:07:33'),
(2, 'Война и мир', 2, 1, 1, 1, 2019, '978-5-699-00002-2', 1225, 'Русский', 'Эпопея Льва Толстого', 2, 2, NULL, '2026-12-07 08:07:33'),
(3, 'Преступление и наказание', 3, 1, 1, 2, 2021, '978-5-17-00003-3', 672, 'Русский', 'Роман Ф.М. Достоевского', 4, 4, NULL, '2026-12-07 08:07:33'),
(4, 'Вишнёвый сад', 4, 3, 1, 5, 2018, '978-5-389-00004-4', 128, 'Русский', 'Пьеса А.П. Чехова', 2, 2, NULL, '2026-12-07 08:07:33'),
(5, 'Мастер и Маргарита', 5, 4, 1, 1, 2022, '978-5-699-00005-5', 480, 'Русский', 'Роман М.А. Булгакова', 5, 5, NULL, '2026-12-07 08:07:33'),
(6, 'Отцы и дети', 6, 1, 1, 6, 2020, '978-5-389-00006-6', 256, 'Русский', 'Роман И.С. Тургенева', 3, 3, NULL, '2026-12-07 08:07:33'),
(7, 'Мёртвые души', 7, 1, 1, 2, 2019, '978-5-17-00007-7', 352, 'Русский', 'Поэма Н.В. Гоголя', 2, 2, NULL, '2026-12-07 08:07:33'),
(8, 'Анна Снегина', 8, 8, 1, 5, 2021, '978-5-389-00008-8', 96, 'Русский', 'Поэма С.А. Есенина', 3, 3, NULL, '2026-12-07 08:07:33'),
(9, 'Герой нашего времени', 9, 1, 1, 6, 2020, '978-5-389-00009-9', 224, 'Русский', 'Роман М.Ю. Лермонтова', 2, 2, NULL, '2026-12-07 08:07:33'),
(10, 'Чемодан', 10, 2, 1, 1, 2018, '978-5-699-00010-0', 192, 'Русский', 'Повесть С.Д. Довлатова', 4, 4, NULL, '2026-12-07 08:07:33');

-- --------------------------------------------------------

--
-- Структура таблицы `categories`
--

CREATE TABLE `categories` (
  `id_category` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `categories`
--

INSERT INTO `categories` (`id_category`, `category_name`) VALUES
(1, 'Художественная'),
(2, 'Научная'),
(3, 'Учебная'),
(4, 'Детская'),
(5, 'Справочная');

-- --------------------------------------------------------

--
-- Структура таблицы `events`
--

CREATE TABLE `events` (
  `id_event` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` datetime NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `max_participants` int(11) DEFAULT NULL,
  `current_participants` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `events`
--

INSERT INTO `events` (`id_event`, `title`, `description`, `event_date`, `location`, `max_participants`, `current_participants`, `is_active`) VALUES
(1, 'Встреча с писателем', 'Творческая встреча с современным автором', '2026-12-05 15:00:00', 'Главный зал', 30, 12, 1),
(2, 'Детский утренник', 'Праздник для детей 6-10 лет', '2026-12-20 11:00:00', 'Детский зал', 20, 15, 1);

-- --------------------------------------------------------

--
-- Структура таблицы `genres`
--

CREATE TABLE `genres` (
  `id_genre` int(11) NOT NULL,
  `genre_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `genres`
--

INSERT INTO `genres` (`id_genre`, `genre_name`) VALUES
(1, 'Роман'),
(2, 'Повесть'),
(3, 'Рассказ'),
(4, 'Фантастика'),
(5, 'Детектив'),
(6, 'Научная'),
(7, 'Учебное пособие'),
(8, 'Поэзия');

-- --------------------------------------------------------

--
-- Структура таблицы `news`
--

CREATE TABLE `news` (
  `id_news` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `author_id` int(11) DEFAULT NULL,
  `published_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `news`
--

INSERT INTO `news` (`id_news`, `title`, `content`, `author_id`, `published_at`, `is_active`) VALUES
(1, 'Новое поступление книг', 'В библиотеку поступило более 50 новых книг русской классики!', 2, '2026-12-07 08:07:33', 1),
(2, 'Режим работы в праздники', 'В праздничные дни библиотека работает с 10:00 до 18:00.', 2, '2026-12-07 08:07:33', 1),
(3, 'Литературный вечер', '25 ноября состоится литературный вечер, посвящённый творчеству М.Ю. Лермонтова.', 2, '2026-12-07 08:07:33', 1);

-- --------------------------------------------------------

--
-- Структура таблицы `publishers`
--

CREATE TABLE `publishers` (
  `id_publisher` int(11) NOT NULL,
  `publisher_name` varchar(200) NOT NULL,
  `city` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `publishers`
--

INSERT INTO `publishers` (`id_publisher`, `publisher_name`, `city`) VALUES
(1, 'Эксмо', 'Москва'),
(2, 'АСТ', 'Москва'),
(3, 'Просвещение', 'Москва'),
(4, 'Дрофа', 'Москва'),
(5, 'Рипол Классик', 'Москва'),
(6, 'Азбука', 'Санкт-Петербург');

-- --------------------------------------------------------

--
-- Структура таблицы `reservations`
--

CREATE TABLE `reservations` (
  `id_reservation` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reservation_date` date NOT NULL,
  `return_date` date NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled','overdue') NOT NULL DEFAULT 'pending',
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `confirmed_by` int(11) DEFAULT NULL,
  `actual_return_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `reservations`
--

INSERT INTO `reservations` (`id_reservation`, `book_id`, `user_id`, `reservation_date`, `return_date`, `status`, `confirmed_at`, `confirmed_by`, `actual_return_date`, `created_at`) VALUES
(1, 5, 5, '2026-12-07', '2026-12-17', 'completed', '2026-12-07 08:22:21', 2, '2026-12-07', '2026-12-07 08:21:28'),
(2, 7, 6, '2026-12-07', '2026-12-24', 'completed', '2026-12-07 08:35:49', 2, '2026-12-07', '2026-12-07 08:35:16');

-- --------------------------------------------------------

--
-- Структура таблицы `reviews`
--

CREATE TABLE `reviews` (
  `id_review` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reservation_id` int(11) NOT NULL,
  `rating` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `reviews`
--

INSERT INTO `reviews` (`id_review`, `book_id`, `user_id`, `reservation_id`, `rating`, `comment`, `created_at`) VALUES
(1, 5, 5, 1, 5, 'крутая книго', '2026-12-07 08:27:18'),
(2, 7, 6, 2, 5, 'gdfgfd', '2026-12-07 08:36:27');

-- --------------------------------------------------------

--
-- Структура таблицы `roles`
--

CREATE TABLE `roles` (
  `id_role` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `roles`
--

INSERT INTO `roles` (`id_role`, `role_name`) VALUES
(1, 'читатель'),
(2, 'библиотекарь'),
(3, 'администратор');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `login` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fio` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id_user`, `login`, `password`, `fio`, `phone`, `email`, `role_id`, `created_at`) VALUES
(1, 'Admin', 'Admin12345', 'Иванова Мария Петровна', '8(495)551-12-34', 'admin@library.ru', 3, '2026-12-07 08:07:33'),
(2, 'Librarian', 'Libr12345', 'Сидоров Алексей Иванович', '8(495)551-12-35', 'librarian@library.ru', 2, '2026-12-07 08:07:33'),
(3, 'Reader', 'Reader123', 'Петрова Анна Сергеевна', '8(925)123-45-67', 'reader@mail.ru', 1, '2026-12-07 08:07:33'),
(4, 'User1', 'User12345', 'Смирнов Дмитрий Олегович', '8(916)987-65-43', 'user1@mail.ru', 1, '2026-12-07 08:07:33'),
(5, 'pepepe', '12345678', 'Астахов Денис СерГЕЕВИЧ', '8(999)870-91-60', 'ast@gmail.com', 1, '2026-12-07 08:20:48'),
(6, 'pepeppepeppe', '12345678', 'Астахов Денис СЕргеевич', '8(424)242-14-14', 'ast@gmail.ru', 1, '2026-12-07 08:34:46');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `authors`
--
ALTER TABLE `authors`
  ADD PRIMARY KEY (`id_author`);

--
-- Индексы таблицы `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id_book`),
  ADD KEY `author_id` (`author_id`),
  ADD KEY `genre_id` (`genre_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `publisher_id` (`publisher_id`),
  ADD KEY `idx_books_title` (`title`);

--
-- Индексы таблицы `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id_category`);

--
-- Индексы таблицы `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id_event`);

--
-- Индексы таблицы `genres`
--
ALTER TABLE `genres`
  ADD PRIMARY KEY (`id_genre`);

--
-- Индексы таблицы `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id_news`),
  ADD KEY `news_ibfk_1` (`author_id`);

--
-- Индексы таблицы `publishers`
--
ALTER TABLE `publishers`
  ADD PRIMARY KEY (`id_publisher`);

--
-- Индексы таблицы `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id_reservation`),
  ADD KEY `book_id` (`book_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `status` (`status`),
  ADD KEY `reservations_ibfk_3` (`confirmed_by`),
  ADD KEY `idx_reservations_status` (`status`);

--
-- Индексы таблицы `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id_review`),
  ADD KEY `book_id` (`book_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `reservation_id` (`reservation_id`);

--
-- Индексы таблицы `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_role`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `login` (`login`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role_id` (`role_id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `authors`
--
ALTER TABLE `authors`
  MODIFY `id_author` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT для таблицы `books`
--
ALTER TABLE `books`
  MODIFY `id_book` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT для таблицы `categories`
--
ALTER TABLE `categories`
  MODIFY `id_category` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `events`
--
ALTER TABLE `events`
  MODIFY `id_event` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `genres`
--
ALTER TABLE `genres`
  MODIFY `id_genre` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблицы `news`
--
ALTER TABLE `news`
  MODIFY `id_news` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `publishers`
--
ALTER TABLE `publishers`
  MODIFY `id_publisher` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id_reservation` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id_review` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `roles`
--
ALTER TABLE `roles`
  MODIFY `id_role` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `books`
--
ALTER TABLE `books`
  ADD CONSTRAINT `books_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `authors` (`id_author`),
  ADD CONSTRAINT `books_ibfk_2` FOREIGN KEY (`genre_id`) REFERENCES `genres` (`id_genre`),
  ADD CONSTRAINT `books_ibfk_3` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id_category`),
  ADD CONSTRAINT `books_ibfk_4` FOREIGN KEY (`publisher_id`) REFERENCES `publishers` (`id_publisher`);

--
-- Ограничения внешнего ключа таблицы `news`
--
ALTER TABLE `news`
  ADD CONSTRAINT `news_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id_user`);

--
-- Ограничения внешнего ключа таблицы `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id_book`),
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `reservations_ibfk_3` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id_user`);

--
-- Ограничения внешнего ключа таблицы `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id_book`),
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id_reservation`);

--
-- Ограничения внешнего ключа таблицы `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id_role`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
