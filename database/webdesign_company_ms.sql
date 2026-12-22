-- ---------------------------------------------------------------------------
-- Web Design Company Management System: MySQL database
--
-- All tables with the demo data (12 users, 18 services, 15 orders with payments, 4 reviews,
-- 8 projects with tasks (the 5 delivered orders included), 5 portfolio items, the live websites with their screenshots in public/images/work/). Made from the Laravel migrations and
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
DROP TABLE IF EXISTS `ai_conversations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

LOCK TABLES `ai_conversations` WRITE;
/*!40000 ALTER TABLE `ai_conversations` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_conversations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `alerts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `alerts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `message` varchar(255) NOT NULL,
  `link` varchar(255) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `alerts_user_id_foreign` (`user_id`),
  CONSTRAINT `alerts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `alerts` WRITE;
/*!40000 ALTER TABLE `alerts` DISABLE KEYS */;
/*!40000 ALTER TABLE `alerts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contact_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_04_000001_create_services_table',1),(5,'2026_11_04_000002_create_orders_table',1),(6,'2026_11_04_000003_create_ai_conversations_table',1),(7,'2026_11_04_000004_create_payments_table',1),(8,'2026_11_04_000005_create_projects_table',1),(9,'2026_11_04_000006_create_tasks_table',1),(10,'2026_11_04_000007_create_task_submissions_table',1),(11,'2026_11_04_000008_create_revision_requests_table',1),(12,'2026_11_04_000009_create_portfolio_items_table',1),(13,'2026_11_19_000001_drop_personal_access_tokens_table',1),(14,'2026_12_04_000001_create_order_attachments_table',1),(15,'2026_12_04_000002_add_demo_url_to_services_table',1),(16,'2026_12_06_000001_add_review_columns_to_task_submissions_table',1),(17,'2026_12_13_000001_add_demo_category_to_services_table',1),(18,'2026_12_14_000001_add_change_request_columns',1),(19,'2026_12_15_000001_create_order_messages_table',1),(20,'2026_12_15_000002_create_settings_table',1),(21,'2026_12_15_000003_create_reviews_table',1),(22,'2026_12_17_000001_create_contact_messages_table',1),(23,'2026_12_17_000002_add_method_to_payments_table',1),(24,'2026_12_17_000003_add_task_id_to_order_attachments_table',1),(25,'2026_12_22_000001_add_news_to_tasks_table',1),(26,'2026_12_22_000002_create_alerts_table',1),(27,'2026_12_22_000003_add_task_template_to_services_table',1),(28,'2026_12_22_000004_add_task_draft_to_projects_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  `revision_request_id` bigint(20) unsigned DEFAULT NULL,
  `task_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_attachments_order_id_foreign` (`order_id`),
  KEY `order_attachments_uploaded_by_foreign` (`uploaded_by`),
  KEY `order_attachments_revision_request_id_foreign` (`revision_request_id`),
  KEY `order_attachments_task_id_foreign` (`task_id`),
  CONSTRAINT `order_attachments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_attachments_revision_request_id_foreign` FOREIGN KEY (`revision_request_id`) REFERENCES `revision_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_attachments_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_attachments_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_attachments` WRITE;
/*!40000 ALTER TABLE `order_attachments` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_attachments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_messages_order_id_foreign` (`order_id`),
  KEY `order_messages_user_id_foreign` (`user_id`),
  CONSTRAINT `order_messages_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_messages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_messages` WRITE;
/*!40000 ALTER TABLE `order_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_messages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,7,4,'An online grocery shop with fresh food categories, daily deals, stock status and same-day delivery.',NULL,'20,000 BDT',20000.00,'2026-12-12','Completed',NULL,NULL,'https://example.com/delivery/4',1,'2026-12-22 05:59:37','2026-12-22 05:59:37'),(2,7,11,'A website for the Dhallywood Film & Music Award with voting categories, past winners and event details.',NULL,'25,000 BDT',25000.00,'2026-12-11','Completed',NULL,NULL,'https://example.com/delivery/11',1,'2026-12-22 05:59:37','2026-12-22 05:59:37'),(3,7,12,'A website for our home care company that explains our services and lets families contact us.',NULL,'30,000 BDT',30000.00,'2026-12-10','Completed',NULL,NULL,'https://example.com/delivery/12',1,'2026-12-22 05:59:37','2026-12-22 05:59:37'),(4,8,13,'A website for our convention hall with photos, capacity, wedding packages and an enquiry form.',NULL,'35,000 BDT',35000.00,'2026-12-02','Completed',NULL,NULL,'https://example.com/delivery/13',1,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(5,9,17,'A website for our foundation with programs, news, events and an online donation appeal.',NULL,'30,000 BDT',28000.00,'2026-12-17','Completed',NULL,NULL,'https://example.com/delivery/17',1,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(6,8,19,'A one-page site for our Eid sale campaign with a countdown timer and a contact button.',NULL,'8,000 BDT',NULL,NULL,'Pending',NULL,NULL,NULL,0,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(7,10,2,'An online grocery shop with categories, cart, home delivery area list and cash on delivery.',NULL,'50,000 BDT',NULL,NULL,'Pending',NULL,NULL,NULL,0,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(8,9,18,'A personal portfolio for a graphic designer with a project gallery and a contact form.',NULL,'15,000 BDT',15000.00,'2027-01-05','Offered',NULL,NULL,NULL,0,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(9,11,1,'A website for my travel agency with tour packages, a photo gallery and a booking enquiry form.',NULL,'20,000 - 25,000 BDT',22000.00,'2027-01-12','Offered',NULL,NULL,NULL,0,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(10,10,19,'A landing page for our new mobile app with screenshots, features and download buttons.',NULL,'12,000 BDT',12000.00,'2027-01-01','Accepted',NULL,NULL,NULL,0,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(11,11,2,'An online shop for handmade jewellery with product variations, bKash payment and order tracking.',NULL,'45,000 BDT',45000.00,'2027-01-21','Advance Paid',NULL,NULL,NULL,0,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(12,12,1,'A company website for our IT firm with services, team, case studies and a career page.',NULL,'25,000 BDT',26000.00,'2026-12-29','Preview Sent',NULL,'https://example.com/preview/it-firm',NULL,0,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(13,12,18,'A personal blog and portfolio for a software engineer with a dark theme and a CV download.',NULL,'18,000 BDT',18000.00,'2026-12-25','Fully Paid',NULL,'https://example.com/preview/engineer-blog',NULL,0,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(14,8,20,'Make a copy of a famous news website for us with all of their articles.',NULL,'5,000 BDT',NULL,NULL,'Rejected','We cannot copy another website or its articles. Please send your own content and we will be happy to help.',NULL,NULL,0,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(15,10,1,'A website for our garments buying house with company profile, buyers list and factory photos.',NULL,'20,000 BDT',30000.00,'2027-01-11','Cancelled',NULL,NULL,NULL,0,'2026-12-22 05:59:38','2026-12-22 05:59:38');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `type` enum('advance','final') NOT NULL,
  `method` varchar(20) NOT NULL DEFAULT 'bkash',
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

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,1,'advance','bkash',6000.00,'Paid','DEMO-1-advance',NULL,'2026-12-22 05:59:37','2026-12-22 05:59:37','2026-12-22 05:59:37'),(2,1,'final','bkash',14000.00,'Paid','DEMO-1-final',NULL,'2026-12-22 05:59:37','2026-12-22 05:59:37','2026-12-22 05:59:37'),(3,2,'advance','bkash',7500.00,'Paid','DEMO-2-advance',NULL,'2026-12-22 05:59:37','2026-12-22 05:59:37','2026-12-22 05:59:37'),(4,2,'final','bkash',17500.00,'Paid','DEMO-2-final',NULL,'2026-12-22 05:59:37','2026-12-22 05:59:37','2026-12-22 05:59:37'),(5,3,'advance','bkash',9000.00,'Paid','DEMO-3-advance',NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38','2026-12-22 05:59:38'),(6,3,'final','bkash',21000.00,'Paid','DEMO-3-final',NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38','2026-12-22 05:59:38'),(7,4,'advance','bkash',10500.00,'Paid','DEMO-4-advance',NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38','2026-12-22 05:59:38'),(8,4,'final','bkash',24500.00,'Paid','DEMO-4-final',NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38','2026-12-22 05:59:38'),(9,5,'advance','bkash',8400.00,'Paid','DEMO-5-advance',NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38','2026-12-22 05:59:38'),(10,5,'final','bkash',19600.00,'Paid','DEMO-5-final',NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38','2026-12-22 05:59:38'),(11,11,'advance','bkash',13500.00,'Paid','DEMO-11-advance',NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38','2026-12-22 05:59:38'),(12,12,'advance','bkash',7800.00,'Paid','DEMO-12-advance',NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38','2026-12-22 05:59:38'),(13,13,'advance','bkash',5400.00,'Paid','DEMO-13-advance',NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38','2026-12-22 05:59:38'),(14,13,'final','bkash',12600.00,'Paid','DEMO-13-final',NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38','2026-12-22 05:59:38');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `portfolio_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `portfolio_items` WRITE;
/*!40000 ALTER TABLE `portfolio_items` DISABLE KEYS */;
INSERT INTO `portfolio_items` VALUES (1,1,'Green Basket','Online grocery shop with fresh food categories, daily deals and same-day delivery.','images/work/green-basket.jpg','https://ecom2.zamanit.com.bd/','2026-12-22 05:59:37'),(2,2,'Dhallywood Awards','Awards event website for Bangladeshi film and music, with public voting and past winners.','images/work/dhallywood-awards.png','https://dhallywoodawards.com/','2026-12-22 05:59:37'),(3,3,'SARACARE','Professional home care services website.','images/work/saracare.png','https://saracare.zamanit.com.bd/','2026-12-22 05:59:38'),(4,4,'Royal Convention Hall','Wedding and event venue website for a convention hall in Dhaka.','images/work/royal-convention-hall.png','https://royalconventionhall.com/','2026-12-22 05:59:38');
/*!40000 ALTER TABLE `portfolio_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `projects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `start_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `task_draft` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`task_draft`)),
  PRIMARY KEY (`id`),
  UNIQUE KEY `projects_order_id_unique` (`order_id`),
  CONSTRAINT `projects_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES (1,1,'Online Grocery Shop for Sample Customer','2026-12-22','2026-12-22 05:59:38','2026-12-22 05:59:38',NULL),(2,2,'Event & Awards Website for Sample Customer','2026-12-22','2026-12-22 05:59:38','2026-12-22 05:59:38',NULL),(3,3,'Home Care Services Website for Sample Customer','2026-12-22','2026-12-22 05:59:38','2026-12-22 05:59:38',NULL),(4,4,'Venue & Wedding Hall Website for Rahim Uddin','2026-12-22','2026-12-22 05:59:38','2026-12-22 05:59:38',NULL),(5,5,'Non-profit & Education Website for Nusrat Jahan','2026-12-22','2026-12-22 05:59:38','2026-12-22 05:59:38',NULL),(6,11,'E-commerce Website for Farhana Akter','2026-12-22','2026-12-22 05:59:38','2026-12-22 05:59:38',NULL),(7,12,'Business Website for Tanvir Alam','2026-12-22','2026-12-22 05:59:38','2026-12-22 05:59:38',NULL),(8,13,'Portfolio Website for Tanvir Alam','2026-12-22','2026-12-22 05:59:38','2026-12-22 05:59:38',NULL);
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `rating` tinyint(3) unsigned NOT NULL,
  `comment` text DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reviews_order_id_unique` (`order_id`),
  KEY `reviews_user_id_foreign` (`user_id`),
  CONSTRAINT `reviews_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
INSERT INTO `reviews` VALUES (1,1,7,5,'Clear price, fast work and the preview was exactly what we wanted. Very happy with the result.',1,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(2,2,7,5,'The team answered every question quickly. Our website looks great on a phone too.',1,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(3,3,7,4,'Good quality. One small change took an extra day, but everything was fixed in the end.',1,'2026-12-22 05:59:38','2026-12-22 05:59:38'),(4,4,8,5,'Easy to follow every step from the dashboard. I will order again.',0,'2026-12-22 05:59:38','2026-12-22 05:59:38');
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `revision_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `revision_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `type` varchar(30) NOT NULL DEFAULT 'Preview feedback',
  `comments` text NOT NULL,
  `page_url` varchar(255) DEFAULT NULL,
  `status` enum('Open','Resolved') NOT NULL DEFAULT 'Open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `revision_requests_order_id_foreign` (`order_id`),
  CONSTRAINT `revision_requests_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `revision_requests` WRITE;
/*!40000 ALTER TABLE `revision_requests` DISABLE KEYS */;
INSERT INTO `revision_requests` VALUES (1,12,'Preview feedback','Please make the logo bigger and the menu easier to read.',NULL,'Resolved','2026-12-22 05:59:38','2026-12-22 05:59:38');
/*!40000 ALTER TABLE `revision_requests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `demo_url` varchar(255) DEFAULT NULL,
  `demo_name` varchar(100) DEFAULT NULL,
  `demo_image` varchar(255) DEFAULT NULL,
  `demo_category` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `task_template` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,'Business Website','A professional website for your company with pages for services, about and contact.',NULL,NULL,NULL,NULL,1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(2,'E-commerce Website','An online shop with product catalogue, cart and payment.',NULL,NULL,NULL,NULL,1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(3,'Fashion & Clothing Store','An online clothing shop with collections for women, men and kids, size options, wishlist and sale pages.','https://ecom1.zamanit.com.bd/','Noor Atelier','images/work/noor-atelier.jpg','Online shops',1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(4,'Online Grocery Shop','A grocery shop with fresh food categories, daily deals, stock status and same-day delivery.',NULL,NULL,NULL,NULL,1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(5,'Electronics Shop','A gadget and electronics store with brands, product details, warranty information and best sellers.','https://ecom4.zamanit.com.bd/','Volt Bazar','images/work/volt-bazar.jpg','Online shops',1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(6,'Beauty & Skincare Shop','A skincare and cosmetics shop with products by skin concern, authentic-product badges and routines.','https://ecom5.zamanit.com.bd/','Sagewell','images/work/sagewell.jpg','Online shops',1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(7,'Furniture & Home Decor Shop','A furniture and home decor shop with rooms and categories, free delivery, assembly and warranty information.','https://ecom8.zamanit.com.bd/','Nirmaan Living','images/work/nirmaan-living.png','Online shops',1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(8,'CCTV & Security Shop','An online shop for CCTV cameras and security products with packages, offers, cart, order tracking and installation requests.','https://zamanit.com.bd/','Zaman IT','images/work/zaman-it.jpg','Online shops',1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(9,'Restaurant Food Ordering','A restaurant website where customers order burgers, pizza and more online, pay by bKash or cash on delivery and get it delivered.','https://ecom6.zamanit.com.bd/','Street Bites','images/work/street-bites.png','Food ordering',1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(10,'Food Delivery Marketplace','A marketplace with many partner restaurants and dishes, deals and vouchers, and a sign-up for restaurant owners.','https://ecom7.zamanit.com.bd/','FoodHub','images/work/foodhub.png','Food ordering',1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(11,'Event & Awards Website','A website for an event or an awards show with categories, public voting, past winners and event details.',NULL,NULL,NULL,NULL,1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(12,'Home Care Services Website','A website for a home care company that explains its services and lets families get in touch.',NULL,NULL,NULL,NULL,1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(13,'Venue & Wedding Hall Website','A website for a convention hall or event venue with photos, capacity, packages for weddings and events, and an enquiry form.',NULL,NULL,NULL,NULL,1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(14,'Corporate Company Website','A professional company website with services, products, process, quote request and contact pages, made for a garment buying house or any business.','https://corp1.zamanit.com.bd/','Loomline Sourcing','images/work/loomline-sourcing.jpg','Corporate & real estate',1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(15,'Real Estate Website','A property website with listings to buy or rent, search by area, type and budget, agents and a consultation form.','https://corp2.zamanit.com.bd/','Nivaas Realty','images/work/nivaas-realty.jpg','Corporate & real estate',1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(16,'Travel & Tour Agency Website','A travel agency website with domestic and international tour packages, destinations, custom trip requests and saved tours.','https://corp3.zamanit.com.bd/','Travel World','images/work/travel-world.jpg','Travel & tourism',1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(17,'Non-profit & Education Website','A website for a foundation, school or non-profit with programs, news, events and an online donation appeal.',NULL,NULL,NULL,NULL,1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(18,'Portfolio Website','A personal site to show your work, CV and contact details.',NULL,NULL,NULL,NULL,1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(19,'Landing Page','A single page for a product, event or campaign.',NULL,NULL,NULL,NULL,1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL),(20,'Website Redesign','A new modern look and better speed for your existing website.',NULL,NULL,NULL,NULL,1,'2026-12-22 05:59:37','2026-12-22 05:59:37',NULL);
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `key` varchar(50) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `task_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `task_submissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL,
  `submitted_by` bigint(20) unsigned NOT NULL,
  `note` text NOT NULL,
  `work_link` varchar(255) NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_result` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_submissions_task_id_foreign` (`task_id`),
  KEY `task_submissions_submitted_by_foreign` (`submitted_by`),
  KEY `task_submissions_reviewed_by_foreign` (`reviewed_by`),
  CONSTRAINT `task_submissions_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `task_submissions_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`),
  CONSTRAINT `task_submissions_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `task_submissions` WRITE;
/*!40000 ALTER TABLE `task_submissions` DISABLE KEYS */;
INSERT INTO `task_submissions` VALUES (1,1,4,'The work is ready, please check it.','https://example.com/work/1','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(2,2,2,'The work is ready, please check it.','https://example.com/work/2','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(3,3,3,'The work is ready, please check it.','https://example.com/work/3','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(4,4,4,'The work is ready, please check it.','https://example.com/work/4','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(5,5,2,'The work is ready, please check it.','https://example.com/work/5','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(6,6,3,'The work is ready, please check it.','https://example.com/work/6','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(7,7,4,'The work is ready, please check it.','https://example.com/work/7','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(8,8,2,'The work is ready, please check it.','https://example.com/work/8','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(9,9,3,'The work is ready, please check it.','https://example.com/work/9','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(10,10,4,'The work is ready, please check it.','https://example.com/work/10','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(11,11,2,'The work is ready, please check it.','https://example.com/work/11','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(12,12,3,'The work is ready, please check it.','https://example.com/work/12','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(13,13,4,'The work is ready, please check it.','https://example.com/work/13','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(14,14,2,'The work is ready, please check it.','https://example.com/work/14','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(15,15,3,'The work is ready, please check it.','https://example.com/work/15','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(16,16,4,'The work is ready, please check it.','https://example.com/work/16','2026-12-20 05:59:38',NULL,NULL,NULL),(17,19,4,'The work is ready, please check it.','https://example.com/work/19','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(18,20,2,'The work is ready, please check it.','https://example.com/work/20','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(19,21,3,'The work is ready, please check it.','https://example.com/work/21','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(20,22,4,'The work is ready, please check it.','https://example.com/work/22','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(21,23,2,'The work is ready, please check it.','https://example.com/work/23','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved'),(22,24,3,'The work is ready, please check it.','https://example.com/work/24','2026-12-20 05:59:38',1,'2026-12-21 05:59:38','Approved');
/*!40000 ALTER TABLE `task_submissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  `revision_request_id` bigint(20) unsigned DEFAULT NULL,
  `has_news` tinyint(1) NOT NULL DEFAULT 0,
  `news_text` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_project_id_foreign` (`project_id`),
  KEY `tasks_assigned_to_foreign` (`assigned_to`),
  KEY `tasks_revision_request_id_foreign` (`revision_request_id`),
  CONSTRAINT `tasks_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`),
  CONSTRAINT `tasks_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tasks_revision_request_id_foreign` FOREIGN KEY (`revision_request_id`) REFERENCES `revision_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tasks_progress_range` CHECK (`progress` between 0 and 100)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `tasks` WRITE;
/*!40000 ALTER TABLE `tasks` DISABLE KEYS */;
INSERT INTO `tasks` VALUES (1,1,4,'Design the main pages','Make the design for the home, product and contact pages in Figma.','2026-12-27','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(2,1,2,'Build the pages','Turn the approved design into responsive pages.','2027-01-03','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(3,1,3,'Set up the admin panel and database','Products, orders and the admin login.','2027-01-06','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(4,2,4,'Design the main pages','Make the design for the home, product and contact pages in Figma.','2026-12-27','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(5,2,2,'Build the pages','Turn the approved design into responsive pages.','2027-01-03','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(6,2,3,'Set up the admin panel and database','Products, orders and the admin login.','2027-01-06','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(7,3,4,'Design the main pages','Make the design for the home, product and contact pages in Figma.','2026-12-27','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(8,3,2,'Build the pages','Turn the approved design into responsive pages.','2027-01-03','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(9,3,3,'Set up the admin panel and database','Products, orders and the admin login.','2027-01-06','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(10,4,4,'Design the main pages','Make the design for the home, product and contact pages in Figma.','2026-12-27','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(11,4,2,'Build the pages','Turn the approved design into responsive pages.','2027-01-03','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(12,4,3,'Set up the admin panel and database','Products, orders and the admin login.','2027-01-06','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(13,5,4,'Design the main pages','Make the design for the home, product and contact pages in Figma.','2026-12-27','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(14,5,2,'Build the pages','Turn the approved design into responsive pages.','2027-01-03','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(15,5,3,'Set up the admin panel and database','Products, orders and the admin login.','2027-01-06','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(16,6,4,'Design the main pages','Make the design for the home, product and contact pages in Figma.','2026-12-27','Submitted',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(17,6,2,'Build the pages','Turn the approved design into responsive pages.','2027-01-03','To Do',0,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(18,6,3,'Set up the admin panel and database','Products, orders and the admin login.','2027-01-06','In Progress',25,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(19,7,4,'Design the main pages','Make the design for the home, product and contact pages in Figma.','2026-12-27','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(20,7,2,'Build the pages','Turn the approved design into responsive pages.','2027-01-03','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(21,7,3,'Set up the admin panel and database','Products, orders and the admin login.','2027-01-06','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(22,8,4,'Design the main pages','Make the design for the home, product and contact pages in Figma.','2026-12-27','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(23,8,2,'Build the pages','Turn the approved design into responsive pages.','2027-01-03','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL),(24,8,3,'Set up the admin panel and database','Products, orders and the admin login.','2027-01-06','Approved',100,NULL,'2026-12-22 05:59:38','2026-12-22 05:59:38',NULL,0,NULL);
/*!40000 ALTER TABLE `tasks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Company Admin','admin@webdesign.test','01700000001',NULL,'$2y$12$OqX01NFt8jMWKMuKvYzMteDQPaOuY1CyPKZYjLfOSKoai9TJfLsr.','admin','active',NULL,NULL,'2026-12-22 05:59:34','2026-12-22 05:59:34'),(2,'Sample Team Member','team@webdesign.test','01700000002',NULL,'$2y$12$pcOQKpf6kZ8Vg/pftIHUEOj3P30GgJ2O4q1pzd0tZE2wa6tg/Ddk6','team_member','active','Frontend Developer',NULL,'2026-12-22 05:59:34','2026-12-22 05:59:34'),(3,'Arif Hossain','arif@webdesign.test','01700000011',NULL,'$2y$12$jZsddqSX9nzsLazFgpzi9.SSXAPm6DsLjTrpeVqmHz1NDrKgSam/2','team_member','active','Backend Developer',NULL,'2026-12-22 05:59:34','2026-12-22 05:59:34'),(4,'Sadia Islam','sadia@webdesign.test','01700000012',NULL,'$2y$12$0pQcgEToWz1/V413czp0AuEdt5ToWwDrPwOL8TPmLykhBrRam1id2','team_member','active','UI/UX Designer',NULL,'2026-12-22 05:59:35','2026-12-22 05:59:35'),(5,'Mehedi Hasan','mehedi@webdesign.test','01700000013',NULL,'$2y$12$2E6qBfV6M/mxRa2rNYYjUev0FKna41Gf1PDkpeSluOXyt8boyURGS','team_member','active','Full Stack Developer',NULL,'2026-12-22 05:59:35','2026-12-22 05:59:35'),(6,'Tasnia Rahman','tasnia@webdesign.test','01700000014',NULL,'$2y$12$PtuPAus6.hjOqp3kLhHw4urqjBCc80dMLXENLAKx0hFrcTbcmRCk2','team_member','active','Content Writer',NULL,'2026-12-22 05:59:35','2026-12-22 05:59:35'),(7,'Sample Customer','customer@webdesign.test','01700000003',NULL,'$2y$12$nEp9ucrglvB3xI0tjeqgde0R5SHsTRDwXF9VtXVss7x4i38x4YY3e','customer','active',NULL,NULL,'2026-12-22 05:59:35','2026-12-22 05:59:35'),(8,'Rahim Uddin','rahim@demo.test','01800000001',NULL,'$2y$12$jjN1TZfxu3pQUob.d61XZOaSQcylDx1E5kxdYS3VX5YCgrfny14r6','customer','active',NULL,NULL,'2026-12-22 05:59:36','2026-12-22 05:59:36'),(9,'Nusrat Jahan','nusrat@demo.test','01800000002',NULL,'$2y$12$GReVMLp5vjjCU3MbOJEUdOmSpTbaJVLRvpincjMjEQLiHTyleWjMG','customer','active',NULL,NULL,'2026-12-22 05:59:36','2026-12-22 05:59:36'),(10,'Karim Ahmed','karim@demo.test','01800000003',NULL,'$2y$12$Mq/QCPPZyv7ip84ZP4cSiOFiIB3.Hcx9Cqs/jkN2.BY45oWf.Xdla','customer','active',NULL,NULL,'2026-12-22 05:59:36','2026-12-22 05:59:36'),(11,'Farhana Akter','farhana@demo.test','01800000004',NULL,'$2y$12$ZEa/Oi16V.UUYRjZ9JSmKu9W0B3L1coSd4Jl.jaAAxNiVelxR8.Xu','customer','active',NULL,NULL,'2026-12-22 05:59:36','2026-12-22 05:59:36'),(12,'Tanvir Alam','tanvir@demo.test','01800000005',NULL,'$2y$12$4G8CLc0NKyT8LF/mO5HR2ePVBDn8VNVJYzMB2JvVQNaUfeuGQd736','customer','active',NULL,NULL,'2026-12-22 05:59:37','2026-12-22 05:59:37');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

