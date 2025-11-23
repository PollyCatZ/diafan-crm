-- phpMyAdmin SQL Dump
-- version 5.0.4deb2+deb11u2
-- https://www.phpmyadmin.net/
--
-- Хост: localhost:3306
-- Время создания: Ноя 22 2025 г., 23:35
-- Версия сервера: 10.5.29-MariaDB-0+deb11u1
-- Версия PHP: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `admin_db`
--

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_addresses`
--

CREATE TABLE `wms_crm_addresses` (
  `id` int(10) UNSIGNED NOT NULL,
  `fias_id` varchar(191) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `locality` varchar(191) DEFAULT NULL,
  `street` varchar(191) DEFAULT NULL,
  `house` varchar(191) DEFAULT NULL,
  `korpus` varchar(191) DEFAULT NULL,
  `building` varchar(191) DEFAULT NULL,
  `room` varchar(191) DEFAULT NULL,
  `note` varchar(191) DEFAULT NULL,
  `longitude` double DEFAULT NULL,
  `latitude` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_bets`
--

CREATE TABLE `wms_crm_bets` (
  `id` int(10) UNSIGNED NOT NULL,
  `client` double NOT NULL,
  `worker` double NOT NULL,
  `movers` int(11) NOT NULL DEFAULT 0,
  `floor` int(11) NOT NULL DEFAULT 0,
  `auto` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_companies`
--

CREATE TABLE `wms_crm_companies` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `title` varchar(191) NOT NULL,
  `site` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `inn` varchar(191) DEFAULT NULL,
  `kpp` varchar(191) DEFAULT NULL,
  `legal_address` varchar(191) DEFAULT NULL,
  `rs_ks` varchar(191) DEFAULT NULL,
  `bik` varchar(191) DEFAULT NULL,
  `actual_address` varchar(191) DEFAULT NULL,
  `with_nds` tinyint(1) NOT NULL DEFAULT 0,
  `sh_contract` text DEFAULT NULL,
  `sh_doc` text DEFAULT NULL,
  `sh_bill` text DEFAULT NULL,
  `sh_debt` text DEFAULT NULL,
  `ks` varchar(191) DEFAULT NULL,
  `rs` varchar(191) DEFAULT NULL,
  `full_name` varchar(191) DEFAULT NULL,
  `ogrn` varchar(191) DEFAULT NULL,
  `bank_title` text DEFAULT NULL,
  `city` varchar(191) DEFAULT NULL,
  `bookkeeperName` text DEFAULT NULL,
  `telegram_id` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_company_sms_limits`
--

CREATE TABLE `wms_crm_company_sms_limits` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED NOT NULL,
  `limit` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_company_smtp`
--

CREATE TABLE `wms_crm_company_smtp` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `host` varchar(191) DEFAULT NULL,
  `login` varchar(191) DEFAULT NULL,
  `password` varchar(191) DEFAULT NULL,
  `port` int(11) DEFAULT NULL,
  `secure` varchar(191) DEFAULT NULL,
  `company_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_company_subscriptions`
--

CREATE TABLE `wms_crm_company_subscriptions` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_documents`
--

CREATE TABLE `wms_crm_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `number` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `user_id` varchar(191) DEFAULT NULL,
  `link` varchar(191) DEFAULT NULL,
  `partner_id` int(10) UNSIGNED DEFAULT NULL,
  `type` varchar(191) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(191) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_orders`
--

CREATE TABLE `wms_crm_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `phone` varchar(191) DEFAULT NULL,
  `payment_type` int(10) UNSIGNED DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(191) NOT NULL,
  `required_at` datetime NOT NULL,
  `address_id` int(10) UNSIGNED DEFAULT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL,
  `partner_id` int(10) UNSIGNED DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_order_details`
--

CREATE TABLE `wms_crm_order_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `note` varchar(191) DEFAULT NULL,
  `payment_note` varchar(191) DEFAULT NULL,
  `service_id` int(10) UNSIGNED DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `requires` text DEFAULT NULL,
  `for_worker` int(11) NOT NULL DEFAULT 0,
  `for_client` int(11) NOT NULL DEFAULT 0,
  `min_amount` int(11) NOT NULL DEFAULT 0,
  `min_hours` int(11) NOT NULL DEFAULT 0,
  `brigadier_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `workers` int(10) UNSIGNED DEFAULT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `send_client` tinyint(1) NOT NULL DEFAULT 0,
  `send_sms` tinyint(1) NOT NULL DEFAULT 0,
  `is_transport` tinyint(1) NOT NULL DEFAULT 0,
  `partner_id` int(11) DEFAULT NULL,
  `is_paid` tinyint(1) NOT NULL DEFAULT 0,
  `is_telegram` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_order_reviews`
--

CREATE TABLE `wms_crm_order_reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `text` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_order_transactions`
--

CREATE TABLE `wms_crm_order_transactions` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `partner_id` varchar(191) DEFAULT NULL,
  `company_id` varchar(191) DEFAULT NULL,
  `hex` varchar(191) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_order_workers`
--

CREATE TABLE `wms_crm_order_workers` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `worker_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_partners`
--

CREATE TABLE `wms_crm_partners` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(191) DEFAULT NULL,
  `inn` varchar(191) DEFAULT NULL,
  `kpp` varchar(191) DEFAULT NULL,
  `legal_address` varchar(191) DEFAULT NULL,
  `rs_ks` varchar(191) DEFAULT NULL,
  `bik` varchar(191) DEFAULT NULL,
  `actual_address` varchar(191) DEFAULT NULL,
  `company_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `bank_title` text DEFAULT NULL,
  `bank_address` text DEFAULT NULL,
  `ks` varchar(191) DEFAULT NULL,
  `rs` varchar(191) DEFAULT NULL,
  `full_name` varchar(191) DEFAULT NULL,
  `ogrn` varchar(191) DEFAULT NULL,
  `debt` varchar(191) DEFAULT NULL,
  `down_payments` varchar(191) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_partner_payment_orders`
--

CREATE TABLE `wms_crm_partner_payment_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `document_number` varchar(191) NOT NULL,
  `partner_id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `partner_inn` varchar(191) NOT NULL,
  `company_inn` varchar(191) NOT NULL,
  `document_created_at` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_partner_services`
--

CREATE TABLE `wms_crm_partner_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `partner_id` int(11) DEFAULT NULL,
  `service` varchar(191) DEFAULT NULL,
  `price` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_payments`
--

CREATE TABLE `wms_crm_payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `amount` int(11) DEFAULT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `type` tinyint(4) NOT NULL,
  `transaction_type` tinyint(4) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `worker_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `status` smallint(6) NOT NULL DEFAULT 0,
  `bonus` smallint(6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_plans`
--

CREATE TABLE `wms_crm_plans` (
  `id` int(10) UNSIGNED NOT NULL,
  `worker_id` int(10) UNSIGNED DEFAULT NULL,
  `required_at` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `status` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_rates`
--

CREATE TABLE `wms_crm_rates` (
  `id` int(10) UNSIGNED NOT NULL,
  `amount` double NOT NULL,
  `months` int(11) NOT NULL,
  `text` varchar(191) NOT NULL,
  `promotion` varchar(191) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_represents`
--

CREATE TABLE `wms_crm_represents` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(191) DEFAULT NULL,
  `phone` varchar(191) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `partner_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_services`
--

CREATE TABLE `wms_crm_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_sms_packs`
--

CREATE TABLE `wms_crm_sms_packs` (
  `id` int(10) UNSIGNED NOT NULL,
  `count` int(10) UNSIGNED NOT NULL,
  `amount` double NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_workers`
--

CREATE TABLE `wms_crm_workers` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(191) NOT NULL,
  `surname` varchar(191) NOT NULL,
  `patronymic` varchar(191) NOT NULL,
  `gender` tinyint(1) NOT NULL DEFAULT 0,
  `phone` varchar(191) NOT NULL,
  `address_id` int(10) UNSIGNED DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_crm_worker_profiles`
--

CREATE TABLE `wms_crm_worker_profiles` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `birthday` date DEFAULT NULL,
  `registration_address` varchar(191) DEFAULT NULL,
  `nearest_underground_station` varchar(191) DEFAULT NULL,
  `passport_data` varchar(191) DEFAULT NULL,
  `note` varchar(191) DEFAULT NULL,
  `status` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `worker_id` int(10) UNSIGNED DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `bank_card` varchar(191) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `wms_yandexkassa_transactions`
--

CREATE TABLE `wms_yandexkassa_transactions` (
  `id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `uuid` varchar(191) NOT NULL,
  `payload` text NOT NULL,
  `status` smallint(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `wms_crm_addresses`
--
ALTER TABLE `wms_crm_addresses`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_bets`
--
ALTER TABLE `wms_crm_bets`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_companies`
--
ALTER TABLE `wms_crm_companies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `wms_crm_companies_telegram_id_index` (`telegram_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Индексы таблицы `wms_crm_company_sms_limits`
--
ALTER TABLE `wms_crm_company_sms_limits`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_company_smtp`
--
ALTER TABLE `wms_crm_company_smtp`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_company_subscriptions`
--
ALTER TABLE `wms_crm_company_subscriptions`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_documents`
--
ALTER TABLE `wms_crm_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `wms_crm_documents_order_id_index` (`order_id`);

--
-- Индексы таблицы `wms_crm_orders`
--
ALTER TABLE `wms_crm_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `wms_crm_orders_address_id_index` (`address_id`),
  ADD KEY `wms_crm_orders_company_id_index` (`company_id`),
  ADD KEY `wms_crm_orders_partner_id_index` (`partner_id`);
ALTER TABLE `wms_crm_orders` ADD FULLTEXT KEY `fulltext_index` (`phone`,`name`);

--
-- Индексы таблицы `wms_crm_order_details`
--
ALTER TABLE `wms_crm_order_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `wms_crm_order_details_order_id_index` (`order_id`),
  ADD KEY `wms_crm_order_details_partner_id_index` (`partner_id`),
  ADD KEY `wms_crm_order_details_brigadier_id_index` (`brigadier_id`),
  ADD KEY `wms_crm_order_details_service_id_index` (`service_id`);

--
-- Индексы таблицы `wms_crm_order_reviews`
--
ALTER TABLE `wms_crm_order_reviews`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_order_transactions`
--
ALTER TABLE `wms_crm_order_transactions`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_order_workers`
--
ALTER TABLE `wms_crm_order_workers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `wms_crm_order_workers_order_id_index` (`order_id`),
  ADD KEY `wms_crm_order_workers_worker_id_index` (`worker_id`);

--
-- Индексы таблицы `wms_crm_partners`
--
ALTER TABLE `wms_crm_partners`
  ADD PRIMARY KEY (`id`),
  ADD KEY `wms_crm_partners_company_id_index` (`company_id`);

--
-- Индексы таблицы `wms_crm_partner_payment_orders`
--
ALTER TABLE `wms_crm_partner_payment_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `wms_crm_partner_payment_orders_partner_id_index` (`partner_id`),
  ADD KEY `wms_crm_partner_payment_orders_company_id_index` (`company_id`);

--
-- Индексы таблицы `wms_crm_partner_services`
--
ALTER TABLE `wms_crm_partner_services`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_payments`
--
ALTER TABLE `wms_crm_payments`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_plans`
--
ALTER TABLE `wms_crm_plans`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_rates`
--
ALTER TABLE `wms_crm_rates`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_represents`
--
ALTER TABLE `wms_crm_represents`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_services`
--
ALTER TABLE `wms_crm_services`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_sms_packs`
--
ALTER TABLE `wms_crm_sms_packs`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `wms_crm_workers`
--
ALTER TABLE `wms_crm_workers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `wms_crm_workers_address_id_foreign` (`address_id`);
ALTER TABLE `wms_crm_workers` ADD FULLTEXT KEY `fulltext_index` (`name`,`surname`,`patronymic`,`phone`);

--
-- Индексы таблицы `wms_crm_worker_profiles`
--
ALTER TABLE `wms_crm_worker_profiles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `wms_crm_worker_profiles_worker_id_foreign` (`worker_id`);
ALTER TABLE `wms_crm_worker_profiles` ADD FULLTEXT KEY `fulltext_index` (`note`,`nearest_underground_station`);

--
-- Индексы таблицы `wms_yandexkassa_transactions`
--
ALTER TABLE `wms_yandexkassa_transactions`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `wms_crm_addresses`
--
ALTER TABLE `wms_crm_addresses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_bets`
--
ALTER TABLE `wms_crm_bets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_companies`
--
ALTER TABLE `wms_crm_companies`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_company_sms_limits`
--
ALTER TABLE `wms_crm_company_sms_limits`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_company_smtp`
--
ALTER TABLE `wms_crm_company_smtp`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_company_subscriptions`
--
ALTER TABLE `wms_crm_company_subscriptions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_documents`
--
ALTER TABLE `wms_crm_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_orders`
--
ALTER TABLE `wms_crm_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_order_details`
--
ALTER TABLE `wms_crm_order_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_order_reviews`
--
ALTER TABLE `wms_crm_order_reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_order_transactions`
--
ALTER TABLE `wms_crm_order_transactions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_order_workers`
--
ALTER TABLE `wms_crm_order_workers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_partners`
--
ALTER TABLE `wms_crm_partners`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_partner_payment_orders`
--
ALTER TABLE `wms_crm_partner_payment_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_partner_services`
--
ALTER TABLE `wms_crm_partner_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_payments`
--
ALTER TABLE `wms_crm_payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_plans`
--
ALTER TABLE `wms_crm_plans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_rates`
--
ALTER TABLE `wms_crm_rates`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_represents`
--
ALTER TABLE `wms_crm_represents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_services`
--
ALTER TABLE `wms_crm_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_sms_packs`
--
ALTER TABLE `wms_crm_sms_packs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_workers`
--
ALTER TABLE `wms_crm_workers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_crm_worker_profiles`
--
ALTER TABLE `wms_crm_worker_profiles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `wms_yandexkassa_transactions`
--
ALTER TABLE `wms_yandexkassa_transactions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `wms_crm_workers`
--
ALTER TABLE `wms_crm_workers`
  ADD CONSTRAINT `wms_crm_workers_address_id_foreign` FOREIGN KEY (`address_id`) REFERENCES `wms_crm_addresses` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `wms_crm_worker_profiles`
--
ALTER TABLE `wms_crm_worker_profiles`
  ADD CONSTRAINT `wms_crm_worker_profiles_worker_id_foreign` FOREIGN KEY (`worker_id`) REFERENCES `wms_crm_workers` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
