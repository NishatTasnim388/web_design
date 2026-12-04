-- ---------------------------------------------------------------------------
-- Web Design Company Management System: MySQL database
--
-- All tables with the demo data (12 users, 9 services, 15 orders with payments,
-- 3 projects with tasks, 5 portfolio items). Made from the Laravel migrations and
-- seeders (php artisan migrate --seed), so it matches the code exactly.
--
-- How to use (XAMPP, phpMyAdmin):
--   1. Start Apache and MySQL in the XAMPP Control Panel.
--   2. Open http://localhost/phpmyadmin, click "Import", choose this file, press "Import".
--      The database "webdesign_company_ms" is created automatically.
--   3. Make sure backend .env has DB_DATABASE=webdesign_company_ms (user root, no password).
--
-- Demo logins (development only, change before real use):
--   Admin:     admin@webdesign.test     / Admin@12345     (http://localhost/Nishat/admin/login)
--   Customer:  customer@webdesign.test  / Customer@12345
--   Team:      team@webdesign.test      / Team@12345
--
-- Importing again replaces every table and its data (DROP TABLE IF EXISTS).
-- ---------------------------------------------------------------------------

CREATE DATABASE IF NOT EXISTS `webdesign_company_ms` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `webdesign_company_ms`;

-- MariaDB dump 10.19  Distrib 10.11.16-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: webdesign_company_ms
-- ------------------------------------------------------
-- Server version	10.11.16-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `ai_conversations`
--

DROP TABLE IF EXISTS `ai_conversations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_conversations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) unsigned NOT NULL,
  `order_id` bigint(20) unsigned DEFAULT NULL,
  `messages` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`messages`)),
  `summary` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ai_conversations_order_id_unique` (`order_id`),
  KEY `ai_conversations_customer_id_foreign` (`customer_id`),
  CONSTRAINT `ai_conversations_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`),
  CONSTRAINT `ai_conversations_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_conversations`
--

/*!40000 ALTER TABLE `ai_conversations` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_conversations` ENABLE KEYS */;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES
(1,'0001_01_01_000000_create_users_table',1),
(2,'0001_01_01_000001_create_cache_table',1),
(3,'0001_01_01_000002_create_jobs_table',1),
(4,'2026_11_04_000001_create_services_table',1),
(5,'2026_11_04_000002_create_orders_table',1),
(6,'2026_11_04_000003_create_ai_conversations_table',1),
(7,'2026_11_04_000004_create_payments_table',1),
(8,'2026_11_04_000005_create_projects_table',1),
(9,'2026_11_04_000006_create_tasks_table',1),
(10,'2026_11_04_000007_create_task_submissions_table',1),
(11,'2026_11_04_000008_create_revision_requests_table',1),
(12,'2026_11_04_000009_create_portfolio_items_table',1),
(13,'2026_11_19_000001_drop_personal_access_tokens_table',1),
(14,'2026_12_04_000001_create_order_attachments_table',1),
(15,'2026_12_04_000002_add_demo_url_to_services_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;

--
-- Table structure for table `order_attachments`
--

DROP TABLE IF EXISTS `order_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `path` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `size` int(10) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_attachments_order_id_foreign` (`order_id`),
  KEY `order_attachments_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `order_attachments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_attachments_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_attachments`
--

/*!40000 ALTER TABLE `order_attachments` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_attachments` ENABLE KEYS */;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) unsigned NOT NULL,
  `service_id` bigint(20) unsigned NOT NULL,
  `requirements` text NOT NULL,
  `reference_links` text DEFAULT NULL,
  `budget_idea` varchar(100) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `status` enum('Pending','Offered','Accepted','Advance Paid','Preview Sent','Preview Approved','Fully Paid','Completed','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  `rejection_reason` text DEFAULT NULL,
  `preview_link` varchar(255) DEFAULT NULL,
  `delivery_link` varchar(255) DEFAULT NULL,
  `portfolio_permission` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `orders_customer_id_foreign` (`customer_id`),
  KEY `orders_service_id_foreign` (`service_id`),
  CONSTRAINT `orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`),
  CONSTRAINT `orders_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  CONSTRAINT `orders_price_positive` CHECK (`price` is null or `price` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES
(1,7,1,'Sample order: Green Leaf Restaurant',NULL,'20,000 BDT',20000.00,'2026-11-24','Completed',NULL,NULL,'https://example.com/delivery/1',1,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(2,7,2,'Sample order: Daily Fashion Shop',NULL,'25,000 BDT',25000.00,'2026-11-23','Completed',NULL,NULL,'https://example.com/delivery/2',1,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(3,7,7,'Sample order: Photographer Portfolio',NULL,'30,000 BDT',30000.00,'2026-11-22','Completed',NULL,NULL,'https://example.com/delivery/7',1,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(4,8,1,'A website for our school with notice board, class routine, teacher list and admission form.',NULL,'35,000 BDT',35000.00,'2026-11-14','Completed',NULL,NULL,'https://example.com/delivery/1',1,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(5,9,9,'Redesign our old clinic website. Add doctor list, visiting hours and an appointment request form.',NULL,'30,000 BDT',28000.00,'2026-11-29','Completed',NULL,NULL,'https://example.com/delivery/9',1,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(6,8,8,'A one-page site for our Eid sale campaign with a countdown timer and a contact button.',NULL,'8,000 BDT',NULL,NULL,'Pending',NULL,NULL,NULL,0,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(7,10,2,'An online grocery shop with categories, cart, home delivery area list and cash on delivery.',NULL,'50,000 BDT',NULL,NULL,'Pending',NULL,NULL,NULL,0,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(8,9,7,'A personal portfolio for a graphic designer with a project gallery and a contact form.',NULL,'15,000 BDT',15000.00,'2026-12-18','Offered',NULL,NULL,NULL,0,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(9,11,1,'A website for my travel agency with tour packages, a photo gallery and a booking enquiry form.',NULL,'20,000 - 25,000 BDT',22000.00,'2026-12-25','Offered',NULL,NULL,NULL,0,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(10,10,8,'A landing page for our new mobile app with screenshots, features and download buttons.',NULL,'12,000 BDT',12000.00,'2026-12-14','Accepted',NULL,NULL,NULL,0,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(11,11,2,'An online shop for handmade jewellery with product variations, bKash payment and order tracking.',NULL,'45,000 BDT',45000.00,'2027-01-03','Advance Paid',NULL,NULL,NULL,0,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(12,12,1,'A company website for our IT firm with services, team, case studies and a career page.',NULL,'25,000 BDT',26000.00,'2026-12-11','Preview Sent',NULL,'https://example.com/preview/it-firm',NULL,0,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(13,12,7,'A personal blog and portfolio for a software engineer with a dark theme and a CV download.',NULL,'18,000 BDT',18000.00,'2026-12-07','Fully Paid',NULL,'https://example.com/preview/engineer-blog',NULL,0,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(14,8,9,'Make a copy of a famous news website for us with all of their articles.',NULL,'5,000 BDT',NULL,NULL,'Rejected','We cannot copy another website or its articles. Please send your own content and we will be happy to help.',NULL,NULL,0,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(15,10,1,'A website for our garments buying house with company profile, buyers list and factory photos.',NULL,'20,000 BDT',30000.00,'2026-12-24','Cancelled',NULL,NULL,NULL,0,'2026-12-04 03:23:07','2026-12-04 03:23:07');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `type` enum('advance','final') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('Pending','Paid','Failed') NOT NULL DEFAULT 'Pending',
  `transaction_id` varchar(100) NOT NULL,
  `gateway_response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`gateway_response`)),
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_transaction_id_unique` (`transaction_id`),
  KEY `payments_order_id_foreign` (`order_id`),
  CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `payments_amount_positive` CHECK (`amount` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES
(1,1,'advance',6000.00,'Paid','DEMO-1-advance',NULL,'2026-12-04 03:23:06','2026-12-04 03:23:06','2026-12-04 03:23:06'),
(2,1,'final',14000.00,'Paid','DEMO-1-final',NULL,'2026-12-04 03:23:06','2026-12-04 03:23:06','2026-12-04 03:23:06'),
(3,2,'advance',7500.00,'Paid','DEMO-2-advance',NULL,'2026-12-04 03:23:06','2026-12-04 03:23:06','2026-12-04 03:23:06'),
(4,2,'final',17500.00,'Paid','DEMO-2-final',NULL,'2026-12-04 03:23:06','2026-12-04 03:23:06','2026-12-04 03:23:06'),
(5,3,'advance',9000.00,'Paid','DEMO-3-advance',NULL,'2026-12-04 03:23:06','2026-12-04 03:23:06','2026-12-04 03:23:06'),
(6,3,'final',21000.00,'Paid','DEMO-3-final',NULL,'2026-12-04 03:23:06','2026-12-04 03:23:06','2026-12-04 03:23:06'),
(7,4,'advance',10500.00,'Paid','DEMO-4-advance',NULL,'2026-12-04 03:23:06','2026-12-04 03:23:06','2026-12-04 03:23:06'),
(8,4,'final',24500.00,'Paid','DEMO-4-final',NULL,'2026-12-04 03:23:06','2026-12-04 03:23:06','2026-12-04 03:23:06'),
(9,5,'advance',8400.00,'Paid','DEMO-5-advance',NULL,'2026-12-04 03:23:06','2026-12-04 03:23:06','2026-12-04 03:23:06'),
(10,5,'final',19600.00,'Paid','DEMO-5-final',NULL,'2026-12-04 03:23:06','2026-12-04 03:23:06','2026-12-04 03:23:06'),
(11,11,'advance',13500.00,'Paid','DEMO-11-advance',NULL,'2026-12-04 03:23:07','2026-12-04 03:23:07','2026-12-04 03:23:07'),
(12,12,'advance',7800.00,'Paid','DEMO-12-advance',NULL,'2026-12-04 03:23:07','2026-12-04 03:23:07','2026-12-04 03:23:07'),
(13,13,'advance',5400.00,'Paid','DEMO-13-advance',NULL,'2026-12-04 03:23:07','2026-12-04 03:23:07','2026-12-04 03:23:07'),
(14,13,'final',12600.00,'Paid','DEMO-13-final',NULL,'2026-12-04 03:23:07','2026-12-04 03:23:07','2026-12-04 03:23:07');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;

--
-- Table structure for table `portfolio_items`
--

DROP TABLE IF EXISTS `portfolio_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `portfolio_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `image` varchar(255) NOT NULL,
  `live_link` varchar(255) DEFAULT NULL,
  `published_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `portfolio_items_order_id_unique` (`order_id`),
  CONSTRAINT `portfolio_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `portfolio_items`
--

/*!40000 ALTER TABLE `portfolio_items` DISABLE KEYS */;
INSERT INTO `portfolio_items` VALUES
(1,1,'Green Leaf Restaurant','Restaurant website with menu and table booking.','portfolio-samples/sample-1.svg','https://example.com/work/1','2026-12-04 03:23:06'),
(2,2,'Daily Fashion Shop','Online clothing shop with bKash and card payment.','portfolio-samples/sample-2.svg','https://example.com/work/2','2026-12-04 03:23:06'),
(3,3,'Photographer Portfolio','Gallery website for a wedding photographer.','portfolio-samples/sample-3.svg','https://example.com/work/3','2026-12-04 03:23:06'),
(4,4,'Bright Future School','School website with notice board and online admission form.','portfolio-samples/sample-4.svg','https://example.com/work/4','2026-12-04 03:23:06'),
(5,5,'City Care Clinic','New design for a clinic with doctor list and appointment requests.','portfolio-samples/sample-5.svg','https://example.com/work/5','2026-12-04 03:23:06');
/*!40000 ALTER TABLE `portfolio_items` ENABLE KEYS */;

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `start_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `projects_order_id_unique` (`order_id`),
  CONSTRAINT `projects_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `projects`
--

/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES
(1,11,'E-commerce Website for Farhana Akter','2026-12-04','2026-12-04 03:23:07','2026-12-04 03:23:07'),
(2,12,'Business Website for Tanvir Alam','2026-12-04','2026-12-04 03:23:07','2026-12-04 03:23:07'),
(3,13,'Portfolio Website for Tanvir Alam','2026-12-04','2026-12-04 03:23:07','2026-12-04 03:23:07');
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;

--
-- Table structure for table `revision_requests`
--

DROP TABLE IF EXISTS `revision_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `revision_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `comments` text NOT NULL,
  `status` enum('Open','Resolved') NOT NULL DEFAULT 'Open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `revision_requests_order_id_foreign` (`order_id`),
  CONSTRAINT `revision_requests_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `revision_requests`
--

/*!40000 ALTER TABLE `revision_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `revision_requests` ENABLE KEYS */;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `demo_url` varchar(255) DEFAULT NULL,
  `demo_name` varchar(100) DEFAULT NULL,
  `demo_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES
(1,'Business Website','A professional website for your company with pages for services, about and contact.',NULL,NULL,NULL,1,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(2,'E-commerce Website','An online shop with product catalogue, cart and payment.',NULL,NULL,NULL,1,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(3,'Fashion & Clothing Store','An online clothing shop with collections for women, men and kids, size options, wishlist and sale pages.','https://ecom1.zamanit.com.bd/','Noor Atelier','images/work/noor-atelier.jpg',1,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(4,'Online Grocery Shop','A grocery shop with fresh food categories, daily deals, stock status and same-day delivery.','https://ecom2.zamanit.com.bd/','Green Basket','images/work/green-basket.jpg',1,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(5,'Electronics Shop','A gadget and electronics store with brands, product details, warranty information and best sellers.','https://ecom4.zamanit.com.bd/','Volt Bazar','images/work/volt-bazar.jpg',1,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(6,'Beauty & Skincare Shop','A skincare and cosmetics shop with products by skin concern, authentic-product badges and routines.','https://ecom5.zamanit.com.bd/','Sagewell','images/work/sagewell.jpg',1,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(7,'Portfolio Website','A personal site to show your work, CV and contact details.',NULL,NULL,NULL,1,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(8,'Landing Page','A single page for a product, event or campaign.',NULL,NULL,NULL,1,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(9,'Website Redesign','A new modern look and better speed for your existing website.',NULL,NULL,NULL,1,'2026-12-04 03:23:06','2026-12-04 03:23:06');
/*!40000 ALTER TABLE `services` ENABLE KEYS */;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;

--
-- Table structure for table `task_submissions`
--

DROP TABLE IF EXISTS `task_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `task_submissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `submitted_by` bigint(20) unsigned NOT NULL,
  `note` text NOT NULL,
  `work_link` varchar(255) NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `task_submissions_task_id_foreign` (`task_id`),
  KEY `task_submissions_submitted_by_foreign` (`submitted_by`),
  CONSTRAINT `task_submissions_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`),
  CONSTRAINT `task_submissions_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_submissions`
--

/*!40000 ALTER TABLE `task_submissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `task_submissions` ENABLE KEYS */;

--
-- Table structure for table `tasks`
--

DROP TABLE IF EXISTS `tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tasks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `assigned_to` bigint(20) unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `due_date` date NOT NULL,
  `status` enum('To Do','In Progress','Submitted','Correction Needed','Approved') NOT NULL DEFAULT 'To Do',
  `progress` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `correction_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_project_id_foreign` (`project_id`),
  KEY `tasks_assigned_to_foreign` (`assigned_to`),
  CONSTRAINT `tasks_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`),
  CONSTRAINT `tasks_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tasks_progress_range` CHECK (`progress` between 0 and 100)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tasks`
--

/*!40000 ALTER TABLE `tasks` DISABLE KEYS */;
INSERT INTO `tasks` VALUES
(1,1,4,'Design the main pages','Make the design for the home, product and contact pages in Figma.','2026-12-09','In Progress',60,NULL,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(2,1,2,'Build the pages','Turn the approved design into responsive pages.','2026-12-16','To Do',0,NULL,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(3,1,3,'Set up the admin panel and database','Products, orders and the admin login.','2026-12-19','In Progress',25,NULL,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(4,2,4,'Design the main pages','Make the design for the home, product and contact pages in Figma.','2026-12-09','Approved',100,NULL,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(5,2,2,'Build the pages','Turn the approved design into responsive pages.','2026-12-16','Approved',100,NULL,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(6,2,3,'Set up the admin panel and database','Products, orders and the admin login.','2026-12-19','Approved',100,NULL,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(7,3,4,'Design the main pages','Make the design for the home, product and contact pages in Figma.','2026-12-09','Approved',100,NULL,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(8,3,2,'Build the pages','Turn the approved design into responsive pages.','2026-12-16','Approved',100,NULL,'2026-12-04 03:23:07','2026-12-04 03:23:07'),
(9,3,3,'Set up the admin panel and database','Products, orders and the admin login.','2026-12-19','Approved',100,NULL,'2026-12-04 03:23:07','2026-12-04 03:23:07');
/*!40000 ALTER TABLE `tasks` ENABLE KEYS */;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('customer','admin','team_member') NOT NULL DEFAULT 'customer',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `skill` varchar(100) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'Company Admin','admin@webdesign.test','01700000001',NULL,'$2y$12$EqLcgPNkqSWCKKcNSQtSzOjq4tCZOpd8R9hXt1ek5gCg9Qh6edmGG','admin','active',NULL,NULL,'2026-12-04 03:23:02','2026-12-04 03:23:02'),
(2,'Sample Team Member','team@webdesign.test','01700000002',NULL,'$2y$12$gJ5bex7W/21EVUYCsJqlHemqNyjDv3ZiFp3m9KVnOAHSsXlBwF/Fq','team_member','active','Frontend Developer',NULL,'2026-12-04 03:23:02','2026-12-04 03:23:02'),
(3,'Arif Hossain','arif@webdesign.test','01700000011',NULL,'$2y$12$NjVZuoy0PAKHPTB0ZN5zcuFXGPqwd2PIkEyR4sHzOmO6q80R6Sj7O','team_member','active','Backend Developer',NULL,'2026-12-04 03:23:03','2026-12-04 03:23:03'),
(4,'Sadia Islam','sadia@webdesign.test','01700000012',NULL,'$2y$12$xbYdq7xCSRoZv/pup1GxbugrzZKFEOzCKUyU2YbDg5Bfjs0k84jDW','team_member','active','UI/UX Designer',NULL,'2026-12-04 03:23:03','2026-12-04 03:23:03'),
(5,'Mehedi Hasan','mehedi@webdesign.test','01700000013',NULL,'$2y$12$6wXD3G4X.DsOqk1sg93QHOZOI6Yh6RCbK3y.wfQtaoirLPg5k4icW','team_member','active','Full Stack Developer',NULL,'2026-12-04 03:23:03','2026-12-04 03:23:03'),
(6,'Tasnia Rahman','tasnia@webdesign.test','01700000014',NULL,'$2y$12$RdlHJpxq.1rD1WG94P/zDOkySRnoIS4Owem1L/kzNzw0lNmGc05ka','team_member','active','Content Writer',NULL,'2026-12-04 03:23:04','2026-12-04 03:23:04'),
(7,'Sample Customer','customer@webdesign.test','01700000003',NULL,'$2y$12$hRppiuxMY1y7auZM4XWHveVgcHtK7TgEZhOc8197Z7iLT6sREbY2e','customer','active',NULL,NULL,'2026-12-04 03:23:04','2026-12-04 03:23:04'),
(8,'Rahim Uddin','rahim@demo.test','01800000001',NULL,'$2y$12$nL2POR78IGQA3HpJtfU8/OQr5iu7uePvzLzFhmKh2/4aGVY/IGaDO','customer','active',NULL,NULL,'2026-12-04 03:23:05','2026-12-04 03:23:05'),
(9,'Nusrat Jahan','nusrat@demo.test','01800000002',NULL,'$2y$12$o/M6/6HVA4.hAbqB08IQK.QtGGCtW0GxuPUjKlDJmDCXYlLlVvJVW','customer','active',NULL,NULL,'2026-12-04 03:23:05','2026-12-04 03:23:05'),
(10,'Karim Ahmed','karim@demo.test','01800000003',NULL,'$2y$12$jwFtIls/TNG842WOY0E3O.cmEQUotFMc1RGkYGBRBjVHEOqD6neBW','customer','active',NULL,NULL,'2026-12-04 03:23:05','2026-12-04 03:23:05'),
(11,'Farhana Akter','farhana@demo.test','01800000004',NULL,'$2y$12$7P0T3eq5lMtUxSNZcbs5ker7TJEML2/KeR21MXTu0h65kIrEgRkdq','customer','active',NULL,NULL,'2026-12-04 03:23:06','2026-12-04 03:23:06'),
(12,'Tanvir Alam','tanvir@demo.test','01800000005',NULL,'$2y$12$kQs7iZC1tjQVG8TCiRAjbePvTLHWtWD0e.Bx7n4xxLYjKci.RrGCi','customer','active',NULL,NULL,'2026-12-04 03:23:06','2026-12-04 03:23:06');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
