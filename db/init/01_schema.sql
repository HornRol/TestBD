-- Лабораторна робота № 6. Навчальна БД «secdemo»
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS secdemo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE secdemo;

DROP TABLE IF EXISTS messages; DROP TABLE IF EXISTS students; DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  login         VARCHAR(30)  NOT NULL UNIQUE,
  password_md5  CHAR(32)     NOT NULL,          -- ЗАСТАРІЛО: використовує вразливий варіант
  password_hash VARCHAR(255) NOT NULL,          -- bcrypt: використовує виправлений варіант
  role          ENUM('admin','user') NOT NULL DEFAULT 'user',
  email         VARCHAR(100) NOT NULL,
  secret_note   VARCHAR(200),                   -- «чутливі» дані, які не мають бачити інші
  balance       DECIMAL(10,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO users (login, password_md5, password_hash, role, email, secret_note, balance) VALUES
('admin', '0192023a7bbd73250516f069df18b500', '$2y$10$JEAimNQjThyhPWkwUM3IzubyeFXiXThVg4kCduhOnQxvARdm9LqMm', 'admin', 'admin@stu.cn.ua', 'Ключ резервного сховища: BK-7731-ADMIN', 5000.00),
('anna',  'd8578edf8458ce06fbc5bb76a58c5ca4',  '$2y$10$AMtGEc3QsdFMrK5MiuRPxOibjUMjMttoXiX6Hd9zJKMA0TYnsLdwe',  'user',  'anna@stu.cn.ua',  'Номер залікової: 24-0117', 300.00),
('petro', 'e10adc3949ba59abbe56e057f20f883e', '$2y$10$UPpoe1WswRIN9TjDkJ2bQubr8Dp8nodWHt0Cy3008CRWLIYDFiufO', 'user',  'petro@stu.cn.ua', 'Телефон: +380 50 111 22 33', 150.00);

CREATE TABLE students (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  full_name  VARCHAR(100) NOT NULL,
  group_name VARCHAR(20)  NOT NULL,
  email      VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO students (full_name, group_name, email) VALUES
('Семенюк Владислав', 'КІ-231', 's001@stu.cn.ua'),
('Коваленко Марія',   'КІ-231', 's002@stu.cn.ua'),
('Мельник Богдан',    'КІ-232', 's003@stu.cn.ua'),
('Шевченко Олена',    'КІ-232', 's004@stu.cn.ua'),
('Бондаренко Андрій', 'КІ-233', 's005@stu.cn.ua'),
('Ткаченко Ірина',    'КІ-233', 's006@stu.cn.ua');

CREATE TABLE messages (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  author     VARCHAR(50) NOT NULL,
  body       TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO messages (author, body) VALUES ('anna', 'Привіт! Це перше повідомлення гостьової книги.');
