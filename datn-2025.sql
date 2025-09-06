-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th9 06, 2025 lúc 10:21 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `datn-2025`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `admin_activities`
--

CREATE TABLE `admin_activities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(100) NOT NULL,
  `resource_type` varchar(50) DEFAULT NULL,
  `resource_id` bigint(20) UNSIGNED DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `admin_replies`
--

CREATE TABLE `admin_replies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `comment_id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` bigint(20) UNSIGNED NOT NULL,
  `reply_content` text NOT NULL,
  `status` enum('Hiện thị','Ẩn') NOT NULL DEFAULT 'Hiện thị',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `brands`
--

CREATE TABLE `brands` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `brand_name` varchar(100) NOT NULL,
  `brand_logo` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `brands`
--

INSERT INTO `brands` (`id`, `brand_name`, `brand_logo`, `created_at`, `updated_at`) VALUES
(1, 'Giày Nữ Basic', 'brand-basic.png', '2025-08-21 02:08:38', '2025-08-21 02:08:38'),
(2, 'Giày Sneaker', 'sneaker.png', '2025-08-21 02:08:38', '2025-08-21 02:08:38'),
(3, 'Giày Thể Thao', 'sport.png', '2025-08-21 02:08:38', '2025-08-21 02:08:38');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `carts`
--

CREATE TABLE `carts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variant_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` bigint(20) UNSIGNED NOT NULL,
  `price` decimal(10,0) NOT NULL,
  `voucher_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `carts`
--

INSERT INTO `carts` (`id`, `product_id`, `variant_id`, `quantity`, `price`, `voucher_id`, `user_id`, `created_at`, `updated_at`) VALUES
(58, 2, 8, 1, 365000, NULL, 4, '2025-08-25 23:03:33', '2025-08-25 23:03:33');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

CREATE TABLE `categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `status` enum('1','2') NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`id`, `category_name`, `description`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Sneaker nữ', 'Giày sneaker dành cho nữ', '1', '2025-08-21 02:09:18', '2025-08-21 02:09:18'),
(2, 'Giày cao gót', 'Tôn dáng và nữ tính', '1', '2025-08-21 02:09:18', '2025-08-21 02:09:18'),
(3, 'Sandal nữ', 'Thoáng mát, dễ chịu cho mùa hè', '1', '2025-08-21 02:09:18', '2025-08-21 02:09:18'),
(4, 'BỘ SƯU TẬP NAM', 'Phù hợp vận động, tập gym', '1', '2025-08-21 02:09:18', '2025-08-21 02:09:18'),
(5, 'BỘ SƯU TẬP NỮ', 'Phù hợp vận động, tập gym', '1', '2025-08-21 02:09:18', '2025-08-21 02:09:18'),
(6, 'BỘ SƯU TẬP THỂ THAO', 'Phù hợp vận động, tập gym', '1', '2025-08-21 02:09:18', '2025-08-21 02:09:18');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `comments`
--

CREATE TABLE `comments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('Hiện thị','Ẩn') NOT NULL DEFAULT 'Hiện thị',
  `comment_content` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `has_admin_reply` tinyint(1) NOT NULL DEFAULT 0,
  `admin_replied_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read','replied') NOT NULL DEFAULT 'unread',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `replied_at` timestamp NULL DEFAULT NULL,
  `replied_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `phone`, `subject`, `message`, `status`, `ip_address`, `user_agent`, `replied_at`, `replied_by`, `created_at`, `updated_at`) VALUES
(12, 'Huỳnh Tấn Phát', 'phath321@gmail.com', '0987654321', 'Hỗ trợ', 'tôi muốn hợp tác với bạn', 'unread', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, NULL, '2025-08-24 11:17:47', '2025-08-24 11:17:47'),
(13, 'Huỳnh Tấn Phát', 'phath321@gmail.com', '0987654321', 'Hỗ trợ', 'hello bạn nhỏ', 'unread', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, NULL, '2025-08-24 11:24:43', '2025-08-24 11:24:43'),
(14, 'Huỳnh Tấn Phát', 'phath321@gmail.com', '0987654321', 'Hỗ trợ', 'giúp tôi đổi trả hàng', 'unread', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, NULL, '2025-08-24 11:30:20', '2025-08-24 11:30:20'),
(15, 'Huỳnh Tấn Phát', 'admin@example.com', '0987654321', 'Hỗ trợ', 'phath321@gmail.com', 'unread', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, NULL, '2025-08-24 11:37:36', '2025-08-24 11:37:36'),
(16, 'Huỳnh Tấn Phát', 'phath321@gmail.com', '0987654321', 'Hỗ trợ', 'giúp tôi với huhu', 'unread', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, NULL, '2025-08-25 00:45:59', '2025-08-25 00:45:59'),
(17, 'Huỳnh Tấn Phát', 'phath321@gmail.com', '0987654321', 'Hỗ trợ', 'giúp tôi với', 'unread', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, NULL, '2025-08-25 02:42:43', '2025-08-25 02:42:43'),
(18, 'Huỳnh Tấn Phát', 'phath321@gmail.com', '0987654321', 'Hỗ trợ', 'tôi muốn hợp tác với bạn', 'unread', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, NULL, '2025-08-25 05:07:51', '2025-08-25 05:07:51'),
(19, 'Huỳnh Tấn Phát', 'phath321@gmail.com', '0987654321', 'Hỗ trợ', 'giúp tôi với bạn', 'unread', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, NULL, '2025-08-25 05:22:16', '2025-08-25 05:22:16'),
(20, 'Tấn Phát', 'phath321@gmail.com', '0987654321', 'Hỗ trợ', 'support me pls', 'unread', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, NULL, '2025-08-25 05:25:32', '2025-08-25 05:25:32'),
(21, 'Tấn Phát', 'phath321@gmail.com', '0987654321', 'Hỗ trợ', 'giúp tôi về vấn đề vận chuyển', 'unread', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, NULL, '2025-08-25 05:27:25', '2025-08-25 05:27:25'),
(22, 'Huỳnh Tấn Phát', 'phath321@gmail.com', '0987654321', 'Hỗ trợ', 'hỗ trợ tôi với', 'unread', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, NULL, '2025-08-25 05:29:13', '2025-08-25 05:29:13'),
(23, 'Tấn Phát', 'phath321@gmail.com', '0987654321', 'Hỗ trợ', 'cho hỏi shop có voucher nào mới không', 'unread', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, NULL, '2025-08-25 05:30:40', '2025-08-25 05:30:40'),
(24, 'Huỳnh Tấn Phát', 'phath321@gmail.com', '0987654321', 'Hỗ trợ', 'giúp tôi với bạn', 'unread', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, NULL, '2025-08-25 06:19:47', '2025-08-25 06:19:47');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `dashboard_cache`
--

CREATE TABLE `dashboard_cache` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cache_key` varchar(100) NOT NULL,
  `cache_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`cache_data`)),
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `dashboard_settings`
--

CREATE TABLE `dashboard_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` bigint(20) UNSIGNED NOT NULL,
  `auto_refresh` tinyint(1) NOT NULL DEFAULT 1,
  `refresh_interval` int(11) NOT NULL DEFAULT 300,
  `notifications` tinyint(1) NOT NULL DEFAULT 1,
  `theme` enum('light','dark') NOT NULL DEFAULT 'light',
  `default_period` enum('today','week','month') NOT NULL DEFAULT 'today',
  `widget_preferences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`widget_preferences`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `images`
--

CREATE TABLE `images` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `url` varchar(50) NOT NULL,
  `image_able_id` bigint(20) UNSIGNED NOT NULL,
  `image_able_type` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `images`
--

INSERT INTO `images` (`id`, `url`, `image_able_id`, `image_able_type`, `created_at`, `updated_at`) VALUES
(1, 'sneaker-nu-ulzzang-hanquoc.jpg', 1, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(2, 'sneaker-nu-ulzzang-hanquoc-1.jpg', 1, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(3, 'sneaker-nu-ulzzang-hanquoc-2.jpg', 1, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(4, 'sneaker-nu-ulzzang-hanquoc-3.jpg', 1, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(5, 'sneaker-nu-chunky.jpg', 2, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(6, 'sneaker-nu-chunky-1.jpg', 2, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(7, 'sneaker-nu-chunky-2.jpg', 2, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(8, 'sneaker-nu-chunky-3.jpg', 2, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(9, 'sanpham3_1.jpg', 3, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(10, 'sanpham3_2.jpg', 3, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(11, 'sanpham3_3.jpg', 3, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(12, 'sanpham3_4.jpg', 3, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(13, 'sanpham4_1.jpg', 4, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(14, 'sanpham4_2.jpg', 4, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(15, 'sanpham4_3.jpg', 4, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(16, 'sanpham4_4.jpg', 4, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(17, 'sanpham5_1.jpg', 5, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(18, 'sanpham5_2.jpg', 5, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(19, 'sanpham5_3.jpg', 5, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36'),
(20, 'sanpham5_4.jpg', 5, 'App\\Models\\Product', '2025-08-21 02:09:36', '2025-08-21 02:09:36');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `job_batches`
--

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
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000001_create_cache_table', 1),
(2, '0001_01_01_000002_create_jobs_table', 1),
(3, '0001_01_01_00001_create_users_table', 1),
(4, '2025_06_18_040552_create_categories_table', 1),
(5, '2025_06_18_040819_create_brands_table', 1),
(6, '2025_06_18_041053_create_vouchers_table', 1),
(7, '2025_06_18_043725_create_products_table', 1),
(8, '2025_06_18_044719_create_images_table', 1),
(9, '2025_06_18_052231_create_comments_table', 1),
(10, '2025_06_18_052926_create_product_variants_table', 1),
(11, '2025_06_18_053532_create_carts_table', 1),
(12, '2025_06_18_053935_create_shipping_address_table', 1),
(13, '2025_06_18_054720_create_orders_table', 1),
(14, '2025_06_18_060952_create_order_items_table', 1),
(15, '2025_06_19_063952_create_personal_access_tokens_table', 1),
(16, '2025_08_06_071306_create_product_reviews_table', 1),
(17, '2025_08_21_085900_create_wishlists_table', 1),
(18, '2025_08_22_143435_add_is_locked_to_users_table', 2),
(19, '2025_08_22_160818_modify_note_column_in_orders_table', 3),
(20, '2025_08_23_155448_add_admin_reply_fields_to_comments_table', 4),
(21, '2025_08_24_170249_create_contact_messages_table', 5),
(22, '2025_08_25_135421_create_dashboard_optimization', 6);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('1','2','3','4','5') NOT NULL,
  `total_amount` decimal(10,0) NOT NULL,
  `payment_status` enum('1','2') NOT NULL,
  `payment_method` enum('1','2','3','4') NOT NULL DEFAULT '1',
  `note` text DEFAULT NULL,
  `shipping_id` bigint(20) UNSIGNED NOT NULL,
  `voucher_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `status`, `total_amount`, `payment_status`, `payment_method`, `note`, `shipping_id`, `voucher_id`, `created_at`, `updated_at`) VALUES
(19, 3, '4', 419000, '2', '1', 'oke', 1, NULL, '2025-08-23 10:33:37', '2025-08-23 10:35:02'),
(20, 3, '5', 668000, '2', '2', 'ok', 1, 1, '2025-08-24 07:24:01', '2025-08-24 09:26:41'),
(21, 3, '1', 750000, '2', '1', '', 1, NULL, '2025-08-24 10:40:37', '2025-08-24 10:40:37'),
(22, 3, '1', 385000, '2', '1', '', 1, NULL, '2025-08-24 10:43:33', '2025-08-24 10:43:33'),
(23, 3, '1', 385000, '2', '1', 'giao nhanh', 1, NULL, '2025-08-24 11:06:33', '2025-08-24 11:06:33'),
(24, 3, '1', 385000, '2', '1', '', 1, NULL, '2025-08-25 00:48:51', '2025-08-25 00:48:51'),
(25, 3, '1', 349000, '2', '1', 'ok', 1, NULL, '2025-08-25 02:45:30', '2025-08-25 02:45:30'),
(26, 3, '1', 419000, '2', '1', 'oke', 1, NULL, '2025-08-25 02:59:18', '2025-08-25 02:59:18'),
(27, 3, '1', 818000, '2', '2', '', 1, NULL, '2025-08-25 03:05:10', '2025-08-25 03:05:54'),
(28, 3, '1', 818000, '2', '1', '', 1, NULL, '2025-08-25 03:06:57', '2025-08-25 03:06:57'),
(29, 3, '1', 385000, '2', '1', '', 1, NULL, '2025-08-25 03:09:37', '2025-08-25 03:09:37'),
(35, 3, '1', 419000, '2', '1', 'ok', 1, NULL, '2025-08-25 04:13:23', '2025-08-25 04:13:23'),
(36, 3, '1', 798000, '2', '1', '', 1, NULL, '2025-08-25 04:37:14', '2025-08-25 04:37:14'),
(37, 3, '1', 748000, '2', '1', 'abc', 1, 1, '2025-08-25 04:39:22', '2025-08-25 04:39:22'),
(38, 3, '1', 2015000, '2', '1', 'ok', 1, NULL, '2025-08-25 04:44:14', '2025-08-25 04:44:14'),
(39, 3, '1', 2015000, '2', '1', 'a', 1, NULL, '2025-08-25 05:00:24', '2025-08-25 05:00:24'),
(40, 3, '1', 668000, '2', '1', 'a', 1, 1, '2025-08-25 05:05:46', '2025-08-25 05:05:46'),
(41, 3, '1', 700000, '2', '1', '', 1, 1, '2025-08-25 05:10:39', '2025-08-25 05:10:39'),
(42, 3, '4', 750000, '2', '2', 'a', 1, NULL, '2025-08-25 06:20:52', '2025-08-25 07:08:16'),
(43, 3, '3', 369000, '2', '1', '', 1, NULL, '2025-08-25 06:56:34', '2025-08-25 07:36:52'),
(44, 3, '4', 3460000, '2', '2', '', 1, 1, '2025-08-25 07:53:50', '2025-08-25 08:24:35'),
(45, 4, '1', 3620000, '2', '1', '13123', 2, 1, '2025-08-25 23:02:18', '2025-08-25 23:02:18');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variant_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` bigint(20) UNSIGNED NOT NULL,
  `price` decimal(10,0) NOT NULL,
  `paymant_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `variant_id`, `quantity`, `price`, `paymant_at`, `created_at`, `updated_at`) VALUES
(19, 19, 5, 24, 1, 399000, NULL, '2025-08-23 10:33:37', '2025-08-23 10:33:37'),
(20, 20, 3, 13, 2, 349000, NULL, '2025-08-24 07:24:01', '2025-08-24 07:24:01'),
(21, 21, 2, 8, 2, 365000, NULL, '2025-08-24 10:40:37', '2025-08-24 10:40:37'),
(22, 22, 2, 8, 1, 365000, NULL, '2025-08-24 10:43:33', '2025-08-24 10:43:33'),
(23, 23, 2, 9, 1, 365000, NULL, '2025-08-24 11:06:33', '2025-08-24 11:06:33'),
(24, 24, 2, 8, 1, 365000, NULL, '2025-08-25 00:48:51', '2025-08-25 00:48:51'),
(25, 25, 4, 20, 1, 329000, NULL, '2025-08-25 02:45:30', '2025-08-25 02:45:30'),
(26, 26, 5, 22, 1, 399000, NULL, '2025-08-25 02:59:18', '2025-08-25 02:59:18'),
(27, 27, 5, 23, 2, 399000, NULL, '2025-08-25 03:05:10', '2025-08-25 03:05:10'),
(28, 28, 5, 21, 2, 399000, NULL, '2025-08-25 03:06:57', '2025-08-25 03:06:57'),
(29, 29, 2, 7, 1, 365000, NULL, '2025-08-25 03:09:37', '2025-08-25 03:09:37'),
(35, 35, 5, 22, 1, 399000, NULL, '2025-08-25 04:13:23', '2025-08-25 04:13:23'),
(36, 36, 1, 5, 2, 389000, NULL, '2025-08-25 04:37:14', '2025-08-25 04:37:14'),
(37, 37, 1, 1, 2, 389000, NULL, '2025-08-25 04:39:22', '2025-08-25 04:39:22'),
(38, 38, 5, 23, 5, 399000, NULL, '2025-08-25 04:44:14', '2025-08-25 04:44:14'),
(39, 39, 5, 21, 5, 399000, NULL, '2025-08-25 05:00:24', '2025-08-25 05:00:24'),
(40, 40, 3, 14, 2, 349000, NULL, '2025-08-25 05:05:46', '2025-08-25 05:05:46'),
(41, 41, 2, 10, 2, 365000, NULL, '2025-08-25 05:10:39', '2025-08-25 05:10:39'),
(42, 42, 2, 8, 2, 365000, NULL, '2025-08-25 06:20:52', '2025-08-25 06:20:52'),
(43, 43, 3, 13, 1, 349000, NULL, '2025-08-25 06:56:34', '2025-08-25 06:56:34'),
(44, 44, 3, 14, 10, 349000, NULL, '2025-08-25 07:53:50', '2025-08-25 07:53:50'),
(45, 45, 2, 7, 10, 365000, NULL, '2025-08-25 23:02:18', '2025-08-25 23:02:18');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `personal_access_tokens`
--

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 'App\\Models\\Admin\\User', 2, 'admin-token', '0fa52e5b68144cb8af07de44540c77955a726dbcb698091aa8f175ef9084c67d', '[\"*\"]', NULL, NULL, '2025-08-22 03:56:42', '2025-08-22 03:56:42'),
(2, 'App\\Models\\Admin\\User', 2, 'api-token', 'ee26488852962d69fb082eb2d6b9ae8a8677391628bd73ac9a46f1289610b4b3', '[\"*\"]', '2025-08-22 04:07:17', NULL, '2025-08-22 03:56:54', '2025-08-22 04:07:17'),
(3, 'App\\Models\\Admin\\User', 2, 'api-token', 'dcbde6dfb73312dd0e366ac06867d50f5acb517448c1fa0d026d4a009f4c8efc', '[\"*\"]', '2025-08-22 04:33:00', NULL, '2025-08-22 04:31:30', '2025-08-22 04:33:00'),
(4, 'App\\Models\\Admin\\User', 2, 'api-token', '0281217abb37ad66b979aab2e0f171fc5326b80642fc90334ee00d1eb48fd2e9', '[\"*\"]', '2025-08-22 04:34:21', NULL, '2025-08-22 04:33:26', '2025-08-22 04:34:21'),
(5, 'App\\Models\\Admin\\User', 2, 'api-token', '1dbe66b5c7482377615c5c9bf5bb6613d49561dbc6c473ef8488dc98c2125391', '[\"*\"]', '2025-08-22 07:58:46', NULL, '2025-08-22 07:39:36', '2025-08-22 07:58:46'),
(12, 'App\\Models\\User', 2, 'auth-token', '53482d9a9a06772f819bd1a05f34aeac439fc394f1f9abfeac8557fd97fb39d6', '[\"*\"]', NULL, NULL, '2025-08-22 09:27:51', '2025-08-22 09:27:51'),
(13, 'App\\Models\\User', 3, 'auth-token', '6d92ab5674c6e89044fd67734cfeca40caf03c713134d1216adadf6ab979fb12', '[\"*\"]', NULL, NULL, '2025-08-22 10:14:49', '2025-08-22 10:14:49'),
(16, 'App\\Models\\Admin\\User', 2, 'api-token', '4c49443682e451e7d8e73cccde781b8ad30db2c51dd769b1a7c0f5abdd3133a0', '[\"*\"]', '2025-08-22 12:57:44', NULL, '2025-08-22 12:41:59', '2025-08-22 12:57:44'),
(18, 'App\\Models\\Admin\\User', 2, 'api-token', '08327eb875df49150b466a04d3c3037c0679372891bc85613ad9d5ae8efbdda9', '[\"*\"]', '2025-08-23 09:24:13', NULL, '2025-08-23 09:22:39', '2025-08-23 09:24:13'),
(19, 'App\\Models\\User', 3, 'auth-token', '11189e7a01b43ba0a64e036c0d10995247ba62b158411ea08398029403ee3a55', '[\"*\"]', NULL, NULL, '2025-08-23 09:26:42', '2025-08-23 09:26:42'),
(21, 'App\\Models\\Admin\\User', 2, 'api-token', '3034991032031dcf2c1172e16d67d4e0a8d037794fdd4efd5a08adaefb1e3dbb', '[\"*\"]', '2025-08-23 10:35:47', NULL, '2025-08-23 09:41:51', '2025-08-23 10:35:47'),
(22, 'App\\Models\\Admin\\User', 2, 'api-token', 'ea55d35d3da72645d695edc303d56ef9b2ee6abda06deec116b70f3eda3d7a4e', '[\"*\"]', '2025-08-24 06:51:27', NULL, '2025-08-24 06:26:39', '2025-08-24 06:51:27'),
(24, 'App\\Models\\Admin\\User', 2, 'api-token', '9930b3109862c8441a709a76e535d2b941a9354de185698d6171dbb8c1346523', '[\"*\"]', '2025-08-24 09:21:01', NULL, '2025-08-24 09:19:22', '2025-08-24 09:21:01'),
(25, 'App\\Models\\User', 3, 'auth-token', '4865f48b151cba1aa6849ef3181d96134158e378f20b18c9deaedae8967713ef', '[\"*\"]', '2025-08-24 10:27:43', NULL, '2025-08-24 09:25:07', '2025-08-24 10:27:43'),
(26, 'App\\Models\\Admin\\User', 2, 'api-token', 'de4f8441175ce8f27b393369eb21e8765ea2ac60cf158e7a98fd628d75725854', '[\"*\"]', '2025-08-24 11:09:48', NULL, '2025-08-24 11:06:43', '2025-08-24 11:09:48'),
(28, 'App\\Models\\Admin\\User', 2, 'api-token', 'b610a1b4e540fa5ad08eb4c4633aa9d31ab9f1fc22dec6c1ce73b2134334a3d5', '[\"*\"]', '2025-08-25 07:08:29', NULL, '2025-08-25 06:22:02', '2025-08-25 07:08:29'),
(29, 'App\\Models\\User', 2, 'auth-token', 'dd1a32c10bc6cef8fce7ef32e641b3179aaec42b918ee15ec63e96a996f24015', '[\"*\"]', '2025-08-25 07:57:48', NULL, '2025-08-25 06:57:56', '2025-08-25 07:57:48'),
(30, 'App\\Models\\Admin\\User', 2, 'api-token', '61449c20754bfe9f8b20f4c06ffa052061c508cd031ffb9bae6b10a625c0dcb9', '[\"*\"]', '2025-08-25 08:19:35', NULL, '2025-08-25 07:09:43', '2025-08-25 08:19:35'),
(31, 'App\\Models\\Admin\\User', 2, 'api-token', 'a328fbd8d2ce6f3a4f31fc84a5f1552317a56327bae139f4d1558a60d1c8e8d3', '[\"*\"]', '2025-08-25 09:13:02', NULL, '2025-08-25 08:21:40', '2025-08-25 09:13:02'),
(32, 'App\\Models\\Admin\\User', 2, 'api-token', '854e6489cba98e22bf82bd39a0e691c1591dc0074f785f051114aed819a5d5f1', '[\"*\"]', '2025-08-25 09:26:54', NULL, '2025-08-25 09:15:14', '2025-08-25 09:26:54'),
(33, 'App\\Models\\User', 4, 'auth-token', 'bc0e6a2536668d7492d6a3646d076112b3cfd650b07b88cd101c282d30c276cd', '[\"*\"]', NULL, NULL, '2025-08-25 22:56:39', '2025-08-25 22:56:39'),
(34, 'App\\Models\\User', 4, 'auth-token', 'acd033afe36b871435bf4ae6ddc27619b92d177bbacd147b3057c07be2f70e49', '[\"*\"]', NULL, NULL, '2025-08-25 22:56:59', '2025-08-25 22:56:59');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `price_original` decimal(10,0) NOT NULL,
  `sale_price` decimal(10,0) NOT NULL,
  `status` enum('1','2') NOT NULL,
  `description` text NOT NULL,
  `average_rating` decimal(2,1) NOT NULL DEFAULT 0.0,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `brand_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`id`, `product_name`, `price_original`, `sale_price`, `status`, `description`, `average_rating`, `category_id`, `brand_id`, `created_at`, `updated_at`) VALUES
(1, 'Sneaker Nữ Chunky Đế Cao', 450000, 389000, '1', 'Kiểu dáng thời trang, đế cao giúp tăng chiều cao, dễ phối đồ với nhiều trang phục.', 5.0, 1, 1, '2025-08-21 02:09:58', '2025-08-22 11:20:22'),
(2, 'Sneaker Nữ Ulzzang Hàn Quốc', 420000, 365000, '1', 'Thiết kế trẻ trung phong cách Ulzzang, phù hợp đi học, đi chơi và dạo phố.', 0.0, 1, 1, '2025-08-21 02:09:58', '2025-08-21 02:09:58'),
(3, 'Giày Thể Thao Nữ Phối Màu Pastel', 400000, 349000, '1', 'Màu pastel nhẹ nhàng, kiểu dáng basic phù hợp với mọi phong cách.', 0.0, 1, 2, '2025-08-21 02:09:58', '2025-08-21 02:09:58'),
(4, 'Sneaker Nữ Đế Bằng Màu Trắng', 390000, 329000, '1', 'Giày đế bằng cổ điển, dễ phối đồ, phù hợp mọi dịp đi học, đi chơi.', 0.0, 1, 2, '2025-08-21 02:09:58', '2025-08-21 02:09:58'),
(5, 'Sneaker Nữ Thể Thao Năng Động', 480000, 399000, '1', 'Thiết kế thể thao giúp nâng đỡ bàn chân, phù hợp tập gym và vận động.', 4.0, 1, 3, '2025-08-21 02:09:58', '2025-08-23 10:35:16');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_reviews`
--

CREATE TABLE `product_reviews` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `product_reviews`
--

INSERT INTO `product_reviews` (`id`, `user_id`, `product_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES
(1, 3, 1, 5, NULL, '2025-08-22 11:20:22', '2025-08-22 11:20:22'),
(2, 3, 5, 4, NULL, '2025-08-23 10:35:16', '2025-08-23 10:35:16');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_variants`
--

CREATE TABLE `product_variants` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `size` varchar(10) NOT NULL,
  `stock_quantity` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `product_variants`
--

INSERT INTO `product_variants` (`id`, `product_id`, `size`, `stock_quantity`, `created_at`, `updated_at`) VALUES
(1, 1, '36', 8, '2025-08-21 02:10:24', '2025-08-25 04:39:08'),
(2, 1, '37', 10, '2025-08-21 02:10:24', '2025-08-21 02:10:24'),
(3, 1, '38', 10, '2025-08-21 02:10:24', '2025-08-22 09:18:39'),
(4, 1, '39', 10, '2025-08-21 02:10:24', '2025-08-22 12:28:21'),
(5, 1, '40', 8, '2025-08-21 02:10:24', '2025-08-25 04:36:47'),
(6, 2, '36', 10, '2025-08-21 02:10:24', '2025-08-21 02:10:24'),
(7, 2, '37', 0, '2025-08-21 02:10:24', '2025-08-25 22:58:36'),
(8, 2, '38', 7, '2025-08-21 02:10:24', '2025-08-25 23:03:33'),
(9, 2, '39', 10, '2025-08-21 02:10:24', '2025-08-25 06:20:28'),
(10, 2, '40', 8, '2025-08-21 02:10:24', '2025-08-25 05:10:14'),
(11, 3, '36', 10, '2025-08-21 02:10:24', '2025-08-25 03:22:00'),
(12, 3, '37', 10, '2025-08-21 02:10:24', '2025-08-25 03:41:16'),
(13, 3, '38', 9, '2025-08-21 02:10:24', '2025-08-25 06:56:27'),
(14, 3, '39', 8, '2025-08-21 02:10:24', '2025-08-25 07:53:28'),
(15, 3, '40', 10, '2025-08-21 02:10:24', '2025-08-25 05:05:30'),
(16, 4, '36', 20, '2025-08-21 02:10:24', '2025-08-25 04:02:15'),
(17, 4, '37', 10, '2025-08-21 02:10:24', '2025-08-21 02:10:24'),
(18, 4, '38', 10, '2025-08-21 02:10:24', '2025-08-21 02:10:24'),
(19, 4, '39', 30, '2025-08-21 02:10:24', '2025-08-22 09:24:18'),
(20, 4, '40', 40, '2025-08-21 02:10:24', '2025-08-25 02:45:15'),
(21, 5, '36', 75, '2025-08-21 02:10:24', '2025-08-25 05:00:04'),
(22, 5, '37', 100, '2025-08-21 02:10:24', '2025-08-25 04:13:00'),
(23, 5, '38', 115, '2025-08-21 02:10:24', '2025-08-25 04:44:03'),
(24, 5, '39', 40, '2025-08-21 02:10:24', '2025-08-23 10:33:18'),
(25, 5, '40', 40, '2025-08-21 02:10:24', '2025-08-22 12:44:19'),
(26, 4, '41', 100, '2025-08-25 09:13:00', '2025-08-25 09:13:43');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `shipping_address`
--

CREATE TABLE `shipping_address` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `consignee` varchar(50) NOT NULL,
  `phone` varchar(10) NOT NULL,
  `address` varchar(255) NOT NULL,
  `date_deveiced` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `shipping_address`
--

INSERT INTO `shipping_address` (`id`, `user_id`, `consignee`, `phone`, `address`, `date_deveiced`, `created_at`, `updated_at`) VALUES
(1, 3, 'Huỳnh Tấn Phát', '0565258162', '404, Phường Tân Thới Hiệp Quận 12 Thành phố Hồ Chí Minh', NULL, '2025-08-22 04:30:20', '2025-08-22 04:30:20'),
(2, 4, 'chanhh', '1234567890', '12321, Phường Quang Trung, Thành phố Hà Giang, Tỉnh Hà Giang', NULL, '2025-08-25 23:02:18', '2025-08-25 23:02:18');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name_user` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `images_user` varchar(255) DEFAULT NULL,
  `roles` enum('1','2') NOT NULL,
  `is_locked` enum('0','1') DEFAULT NULL COMMENT 'NULL=chưa set, 0=không khóa, 1=khóa',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `name_user`, `email`, `email_verified_at`, `password`, `phone`, `address`, `images_user`, `roles`, `is_locked`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Chu Văn Chanh', 'Chanhdz0342@gmail.com', NULL, '$2y$12$bNaJwpCMC36DjKQOb8YbMOckk2U8XQixHTxxmb5b8j.Wx18QbP7Uq', NULL, NULL, NULL, '1', '1', NULL, '2025-08-21 06:01:29', '2025-08-25 07:36:31'),
(2, 'Super Admin', 'admin@example.com', '2025-08-22 03:56:42', '$2y$12$jwEnkbs0mDfdyS/XzeM43.7uYNFlPnXnUtnGfg1Ok2eOiBjH7R6dC', '0987654321', NULL, NULL, '2', NULL, NULL, '2025-08-22 03:56:42', '2025-08-22 03:56:42'),
(3, 'Huỳnh Tấn Phát', 'phath321@gmail.com', NULL, '$2y$12$ZJHxKrfDRN6GGToFnW42RuziCiNEfTVC99rdAtnHFVqjalxIifpMS', '0565258162', '404, Phường Tân Thới Hiệp Quận 12 Thành phố Hồ Chí Minh', NULL, '1', '0', NULL, '2025-08-22 04:01:02', '2025-08-22 11:30:35'),
(4, 'chanhh', 'chanh@gmail.com', NULL, '$2y$12$10fG1c9916Vc/RubpayXDOsLjdY0n7eYoapM/JpIB2CSFrwkKkYzy', NULL, NULL, NULL, '1', NULL, NULL, '2025-08-25 22:56:39', '2025-08-25 22:56:39');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `vouchers`
--

CREATE TABLE `vouchers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `voucher_name` varchar(100) NOT NULL,
  `code` varchar(15) NOT NULL,
  `discount_type` enum('1','2','3') NOT NULL,
  `discount_value` decimal(8,0) NOT NULL,
  `max_discount_amount` decimal(8,0) NOT NULL,
  `min_order_amount` decimal(8,0) NOT NULL,
  `start_date` timestamp NULL DEFAULT NULL,
  `end_date` timestamp NULL DEFAULT NULL,
  `quantity` decimal(8,0) NOT NULL,
  `status` enum('1','2') NOT NULL,
  `description` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `vouchers`
--

INSERT INTO `vouchers` (`id`, `voucher_name`, `code`, `discount_type`, `discount_value`, `max_discount_amount`, `min_order_amount`, `start_date`, `end_date`, `quantity`, `status`, `description`, `created_at`, `updated_at`) VALUES
(1, 'test', 'VCEBGL1HQN', '2', 50000, 50000, 500000, '2025-08-21 15:31:00', '2025-08-31 15:31:00', 90, '1', 'oke', '2025-08-22 08:31:42', '2025-08-25 23:02:18'),
(2, 'Giảm 50k', 'VCZ4XTDLPF', '1', 10, 50000, 200000, '2025-08-21 19:44:00', '2025-08-30 19:44:00', 0, '1', '1', '2025-08-22 12:44:12', '2025-08-22 12:45:08');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `wishlists`
--

CREATE TABLE `wishlists` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `admin_activities`
--
ALTER TABLE `admin_activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activities_admin_created` (`admin_id`,`created_at`),
  ADD KEY `idx_activities_action_created` (`action`,`created_at`);

--
-- Chỉ mục cho bảng `admin_replies`
--
ALTER TABLE `admin_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_replies_comment_id_foreign` (`comment_id`),
  ADD KEY `admin_replies_admin_id_foreign` (`admin_id`),
  ADD KEY `idx_status_created` (`status`,`created_at`);

--
-- Chỉ mục cho bảng `brands`
--
ALTER TABLE `brands`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Chỉ mục cho bảng `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Chỉ mục cho bảng `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `carts_product_id_foreign` (`product_id`),
  ADD KEY `carts_variant_id_foreign` (`variant_id`),
  ADD KEY `carts_voucher_id_foreign` (`voucher_id`),
  ADD KEY `carts_user_id_foreign` (`user_id`);

--
-- Chỉ mục cho bảng `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `comments_user_id_foreign` (`user_id`),
  ADD KEY `comments_product_id_foreign` (`product_id`),
  ADD KEY `comments_parent_id_foreign` (`parent_id`),
  ADD KEY `idx_comments_product_created` (`product_id`,`created_at`),
  ADD KEY `idx_comments_status_created` (`status`,`created_at`);

--
-- Chỉ mục cho bảng `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `contact_messages_email_created_at_index` (`email`,`created_at`),
  ADD KEY `contact_messages_status_index` (`status`);

--
-- Chỉ mục cho bảng `dashboard_cache`
--
ALTER TABLE `dashboard_cache`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `dashboard_cache_cache_key_unique` (`cache_key`),
  ADD KEY `idx_cache_key_expires` (`cache_key`,`expires_at`);

--
-- Chỉ mục cho bảng `dashboard_settings`
--
ALTER TABLE `dashboard_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `dashboard_settings_admin_id_unique` (`admin_id`);

--
-- Chỉ mục cho bảng `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Chỉ mục cho bảng `images`
--
ALTER TABLE `images`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Chỉ mục cho bảng `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `orders_user_id_foreign` (`user_id`),
  ADD KEY `orders_shipping_id_foreign` (`shipping_id`),
  ADD KEY `orders_voucher_id_foreign` (`voucher_id`),
  ADD KEY `idx_orders_created_payment` (`created_at`,`payment_status`),
  ADD KEY `idx_orders_status_created` (`status`,`created_at`),
  ADD KEY `idx_orders_user_created` (`user_id`,`created_at`);

--
-- Chỉ mục cho bảng `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_items_order_id_foreign` (`order_id`),
  ADD KEY `order_items_product_id_foreign` (`product_id`),
  ADD KEY `order_items_variant_id_foreign` (`variant_id`),
  ADD KEY `idx_order_items_product_created` (`product_id`,`created_at`),
  ADD KEY `idx_order_items_order_product` (`order_id`,`product_id`);

--
-- Chỉ mục cho bảng `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Chỉ mục cho bảng `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`);

--
-- Chỉ mục cho bảng `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `products_category_id_foreign` (`category_id`),
  ADD KEY `products_brand_id_foreign` (`brand_id`);

--
-- Chỉ mục cho bảng `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_reviews_user_id_foreign` (`user_id`),
  ADD KEY `product_reviews_product_id_foreign` (`product_id`);

--
-- Chỉ mục cho bảng `product_variants`
--
ALTER TABLE `product_variants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_variants_product_id_foreign` (`product_id`),
  ADD KEY `idx_variants_product_stock` (`product_id`,`stock_quantity`),
  ADD KEY `idx_variants_stock` (`stock_quantity`);

--
-- Chỉ mục cho bảng `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Chỉ mục cho bảng `shipping_address`
--
ALTER TABLE `shipping_address`
  ADD PRIMARY KEY (`id`),
  ADD KEY `shipping_address_user_id_foreign` (`user_id`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `idx_users_roles_created` (`roles`,`created_at`),
  ADD KEY `idx_users_locked_roles` (`is_locked`,`roles`);

--
-- Chỉ mục cho bảng `vouchers`
--
ALTER TABLE `vouchers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_vouchers_active` (`status`,`start_date`,`end_date`),
  ADD KEY `idx_vouchers_created_status` (`created_at`,`status`);

--
-- Chỉ mục cho bảng `wishlists`
--
ALTER TABLE `wishlists`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `wishlists_user_id_product_id_unique` (`user_id`,`product_id`),
  ADD KEY `wishlists_product_id_foreign` (`product_id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `admin_activities`
--
ALTER TABLE `admin_activities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `admin_replies`
--
ALTER TABLE `admin_replies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT cho bảng `brands`
--
ALTER TABLE `brands`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `carts`
--
ALTER TABLE `carts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT cho bảng `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT cho bảng `comments`
--
ALTER TABLE `comments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT cho bảng `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT cho bảng `dashboard_cache`
--
ALTER TABLE `dashboard_cache`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `dashboard_settings`
--
ALTER TABLE `dashboard_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `images`
--
ALTER TABLE `images`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT cho bảng `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT cho bảng `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT cho bảng `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT cho bảng `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT cho bảng `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `product_reviews`
--
ALTER TABLE `product_reviews`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `product_variants`
--
ALTER TABLE `product_variants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT cho bảng `shipping_address`
--
ALTER TABLE `shipping_address`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `vouchers`
--
ALTER TABLE `vouchers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `wishlists`
--
ALTER TABLE `wishlists`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `admin_activities`
--
ALTER TABLE `admin_activities`
  ADD CONSTRAINT `admin_activities_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `admin_replies`
--
ALTER TABLE `admin_replies`
  ADD CONSTRAINT `admin_replies_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `admin_replies_comment_id_foreign` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `carts_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `carts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `carts_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`),
  ADD CONSTRAINT `carts_voucher_id_foreign` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`);

--
-- Các ràng buộc cho bảng `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `dashboard_settings`
--
ALTER TABLE `dashboard_settings`
  ADD CONSTRAINT `dashboard_settings_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_shipping_id_foreign` FOREIGN KEY (`shipping_id`) REFERENCES `shipping_address` (`id`),
  ADD CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `orders_voucher_id_foreign` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`);

--
-- Các ràng buộc cho bảng `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `order_items_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`);

--
-- Các ràng buộc cho bảng `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`),
  ADD CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Các ràng buộc cho bảng `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD CONSTRAINT `product_reviews_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `product_variants`
--
ALTER TABLE `product_variants`
  ADD CONSTRAINT `product_variants_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Các ràng buộc cho bảng `shipping_address`
--
ALTER TABLE `shipping_address`
  ADD CONSTRAINT `shipping_address_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `wishlists`
--
ALTER TABLE `wishlists`
  ADD CONSTRAINT `wishlists_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlists_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
