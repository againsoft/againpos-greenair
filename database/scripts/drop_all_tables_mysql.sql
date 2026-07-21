-- =============================================================================
-- phpMyAdmin এ ডাটা/টেবিল মুছে ফেলা — টার্মিনাল কমান্ড লাগবে না
--
-- (ক) পুরো ডাটাবেস একবারে মুছতে (ফরেন কী সমস্যা হয় না — সবচেয়ে সহজ):
--     1) বামে আপনার ডাটাবেসের নাম ক্লিক করুন (যেমন againposdemo)
--     2) উপরের ট্যাবে "Operations" / "কার্যক্রম" এ যান
--     3) নিচে "Drop the database" / ডাটাবেস মুছুন — নিশ্চিত করুন
--     4) "New" / নতুন ডাটাবেস তৈরি করুন — একই নাম, Collation: utf8mb4_unicode_ci
--     পুরো ডাটাবেস DROP করলে MySQL সব টেবিল একসাথে সরায়; টেবিল আলাদা আলাদা ড্রপের অর্ডার লাগে না।
--
-- (খ) শুধু টেবিলগুলো খালি করতে চান, ডাটাবেসের নাম একই রাখতে চান:
--     1) বামে ওই ডাটাবেস সিলেক্ট করুন
--     2) "Import" ট্যাবে এই ফাইলটি আপলোড করে চালান (বা SQL ট্যাবে পেস্ট করে Go)
--     নিচের স্ক্রিপ্ট FOREIGN_KEY_CHECKS বন্ধ করে সব VIEW ও TABLE একসাথে DROP করে।
--
-- পরের ধাপ: স্কিমা/ডাটা আবার দরকার হলে আপনার ব্যাকআপ ইমপোর্ট করুন, অথবা অ্যাপ ইনস্টলের মতো
-- মাইগ্রেশন দিয়ে টেবিল আবার তৈরি করুন — আগে ব্যাকআপ নিন।
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SESSION group_concat_max_len = 10000000;

-- Drop views first (they reference tables)
SET @views = (
    SELECT IFNULL(GROUP_CONCAT(CONCAT('`', TABLE_NAME, '`')), '')
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_TYPE = 'VIEW'
);
SET @sql_views = IF(CHAR_LENGTH(@views) > 0, CONCAT('DROP VIEW IF EXISTS ', @views), 'SELECT 1');
PREPARE pv FROM @sql_views;
EXECUTE pv;
DEALLOCATE PREPARE pv;

-- Drop all base tables
SET @tables = (
    SELECT IFNULL(GROUP_CONCAT(CONCAT('`', TABLE_NAME, '`')), '')
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_TYPE = 'BASE TABLE'
);
SET @sql_tables = IF(CHAR_LENGTH(@tables) > 0, CONCAT('DROP TABLE IF EXISTS ', @tables), 'SELECT 1');
PREPARE pt FROM @sql_tables;
EXECUTE pt;
DEALLOCATE PREPARE pt;

SET FOREIGN_KEY_CHECKS = 1;

-- Verify: should return 0 rows
-- SELECT COUNT(*) AS remaining FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE();
