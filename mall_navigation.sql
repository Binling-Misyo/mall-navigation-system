-- MySQL dump 10.13  Distrib 9.6.0, for Win64 (x86_64)
--
-- Host: localhost    Database: mall_navigation
-- ------------------------------------------------------
-- Server version	9.6.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `mall_navigation`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `mall_navigation` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `mall_navigation`;

--
-- Table structure for table `browse_history`
--

DROP TABLE IF EXISTS `browse_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `browse_history` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `merchant_id` bigint unsigned NOT NULL,
  `viewed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '最近浏览时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_merchant` (`user_id`,`merchant_id`),
  KEY `idx_merchant` (`merchant_id`),
  CONSTRAINT `fk_history_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='浏览记录表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `browse_history`
--

LOCK TABLES `browse_history` WRITE;
/*!40000 ALTER TABLE `browse_history` DISABLE KEYS */;
INSERT INTO `browse_history` VALUES (1,2,1,'2026-12-21 19:33:19'),(2,2,3,'2026-12-08 18:39:05'),(3,3,1,'2026-12-09 18:09:05'),(4,2,4,'2026-12-09 18:44:52'),(5,2,5,'2026-12-09 16:14:52'),(6,2,10,'2026-12-08 19:14:52'),(7,3,12,'2026-12-09 18:54:52'),(8,7,4,'2026-12-09 17:14:52'),(12,1,1,'2026-12-09 19:41:39'),(23,2,28,'2026-12-21 17:18:15'),(24,3,25,'2026-12-21 15:58:15'),(25,32,19,'2026-12-21 16:58:15'),(26,33,22,'2026-12-21 14:58:15'),(27,34,24,'2026-12-21 17:08:15'),(31,4,24,'2026-12-22 20:54:54'),(33,4,4,'2026-12-22 20:57:59');
/*!40000 ALTER TABLE `browse_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '分类名称，唯一',
  `icon` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '图标标识',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序值，越小越靠前',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商家分类表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'餐饮美食','food',1,'2026-12-09 18:14:59'),(2,'饮品甜点','drink',2,'2026-12-09 18:14:59'),(3,'服饰鞋包','clothes',3,'2026-12-09 18:14:59'),(4,'数码家电','digital',4,'2026-12-09 18:14:59'),(5,'美妆个护','beauty',5,'2026-12-09 18:14:59'),(6,'生活服务','service',6,'2026-12-09 18:14:59'),(7,'儿童亲子','kids',7,'2026-12-09 18:14:59'),(8,'运动户外','sports',8,'2026-12-09 18:14:59'),(12,'休闲娱乐','fun',9,'2026-12-09 19:14:51');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `comments`
--

DROP TABLE IF EXISTS `comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `merchant_id` bigint unsigned NOT NULL,
  `rating` tinyint NOT NULL COMMENT '评分 1-5',
  `content` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '评价内容',
  `reply` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '商家回复',
  `replied_at` datetime DEFAULT NULL COMMENT '回复时间',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1显示 0隐藏',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_merchant` (`user_id`,`merchant_id`),
  KEY `idx_merchant_status` (`merchant_id`,`status`),
  CONSTRAINT `fk_comment_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comment_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='评价留言表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comments`
--

LOCK TABLES `comments` WRITE;
/*!40000 ALTER TABLE `comments` DISABLE KEYS */;
INSERT INTO `comments` VALUES (1,2,1,5,'导航很准，从正门进来上三楼右手边就是，云朵奶绿好喝！','谢谢支持，期待再次光临～','2026-12-08 18:39:05',1,'2026-12-07 18:39:05'),(2,3,1,4,'排队人有点多，味道不错。','thank','2026-12-22 20:57:43',1,'2026-12-09 15:39:05'),(3,2,3,5,'服务真的没话说，等位还有免费小吃。','感谢认可，欢迎常来！','2026-12-09 13:39:05',1,'2026-12-08 18:39:05'),(4,2,4,5,'拿铁味道很稳，靠窗位置适合办公。','谢谢喜爱，随时欢迎来坐坐～','2026-12-08 19:14:52',1,'2026-12-07 19:14:52'),(5,7,4,4,'人有点多但出杯很快，燕麦拿铁推荐。','',NULL,1,'2026-12-08 19:14:52'),(6,10,4,5,'圣诞红杯太好看了，拍照打卡圣地。','',NULL,1,'2026-12-09 19:14:52'),(7,3,5,5,'基础款价格实惠，Heattech 系列必囤。','感谢光临，冬季新品持续上新中！','2026-12-07 19:14:52',1,'2026-12-06 19:14:52'),(8,9,5,4,'试衣间排队略久，衣服本身不错。','',NULL,1,'2026-12-08 19:14:52'),(9,8,6,3,'导购有点热情过头，自助购物体验一般。','抱歉给您带来困扰，我们会优化服务方式。','2026-12-08 19:14:52',1,'2026-12-07 19:14:52'),(10,7,6,4,'面膜经常有活动价，比网上还划算。','',NULL,1,'2026-12-08 19:14:52'),(11,8,7,5,'问界展车可以试坐，店员讲解专业。','感谢认可，欢迎预约试驾体验！','2026-12-09 19:14:52',1,'2026-12-08 19:14:52'),(12,10,7,5,'Mate 新机上手很顺滑，排队体验有序。','',NULL,1,'2026-12-09 19:14:52'),(13,8,8,4,'新品齐全，就是热门型号经常缺货。','',NULL,1,'2026-12-07 19:14:52'),(14,2,10,5,'IMAX 厅效果震撼，爆米花偏甜。','谢谢支持，会员日观影更划算哦～','2026-12-06 19:14:52',1,'2026-12-05 19:14:52'),(15,9,10,4,'周二半价很香，停车也方便。','',NULL,1,'2026-12-07 19:14:52'),(16,9,11,5,'跑鞋缓震不错，店员帮我做了足型测试。','感谢信任，新品跑鞋已到店！','2026-12-07 19:14:52',1,'2026-12-06 19:14:52'),(17,10,12,4,'生椰拿铁还是熟悉的味道，出杯快。','',NULL,1,'2026-12-08 19:14:52'),(18,3,12,5,'9.9 券叠加会员价，真香。','谢谢支持，每周优惠券记得领取～','2026-12-09 19:14:52',1,'2026-12-09 19:14:52'),(19,3,13,5,'鸡汤还是那个味，工作餐首选。','',NULL,1,'2026-12-08 19:14:52'),(20,7,9,4,'香薰味道高级，就是店里有点挤。','',NULL,1,'2026-12-07 19:14:52'),(31,32,19,5,'Find X8 手感很轻，拍照色彩比想象中好。','感谢支持，欢迎到店体验新品！','2026-12-20 17:58:15',1,'2026-12-19 17:58:15'),(32,8,19,4,'店员讲解耐心，耳机降噪效果不错。','',NULL,1,'2026-12-20 17:58:15'),(33,32,20,5,'Magic7 续航很顶，AI 功能好玩。','谢谢认可，欢迎常来体验～','2026-12-21 17:58:15',1,'2026-12-20 17:58:15'),(34,2,20,4,'平板屏幕很护眼，适合上网课。','',NULL,1,'2026-12-21 17:58:15'),(35,32,21,4,'小新 Pro 14 很轻，办公完全够用。','',NULL,1,'2026-12-18 17:58:15'),(36,10,21,5,'店员帮忙装好了办公软件，服务贴心。','很高兴帮到您，欢迎再来！','2026-12-20 17:58:15',1,'2026-12-19 17:58:15'),(37,33,22,5,'超轻 21 跑鞋脚感很弹，五公里毫无压力。','感谢信任，新品跑鞋持续到店！','2026-12-20 17:58:15',1,'2026-12-19 17:58:15'),(38,9,22,4,'卫衣版型好看，价格也实在。','',NULL,1,'2026-12-20 17:58:15'),(39,33,23,4,'鞋款尺码齐全，就是热门款要早点来。','',NULL,1,'2026-12-19 17:58:15'),(40,2,23,5,'速干 T 恤跑步穿很舒服，凉快。','谢谢支持，会员日更划算哦～','2026-12-21 17:58:15',1,'2026-12-20 17:58:15'),(41,34,24,5,'香草泡芙一口爆浆，奶油不腻！','谢谢喜爱，现烤更好吃～','2026-12-21 17:58:15',1,'2026-12-20 17:58:15'),(42,7,24,5,'抹茶红豆口味很有层次，回购三次了。','',NULL,1,'2026-12-21 17:58:15'),(43,34,25,5,'牛角包很酥，草莓蛋糕颜值高。','感谢光临，祝您生活甜甜的～','2026-12-20 17:58:15',1,'2026-12-19 17:58:15'),(44,3,25,4,'晚上八点后打折很划算。','',NULL,1,'2026-12-20 17:58:15'),(45,35,26,4,'一人食很友好，套餐份量足。','',NULL,1,'2026-12-19 17:58:15'),(46,9,26,5,'麻酱小料好吃，肥牛很新鲜。','谢谢支持，欢迎下次再来！','2026-12-21 17:58:15',1,'2026-12-20 17:58:15'),(47,35,27,5,'五花肉烤得焦香，配麻酱一绝。','感谢认可，招牌五花肉每日新鲜备货～','2026-12-19 17:58:15',1,'2026-12-18 17:58:15'),(48,10,27,4,'排队有点久，但冷面很解腻。','',NULL,1,'2026-12-20 17:58:15'),(49,34,28,5,'环境安静，买书还能顺手喝杯手冲。','',NULL,1,'2026-12-19 17:58:15'),(50,2,28,5,'文创区很好逛，适合周末来坐一下午。','谢谢喜欢，欢迎常来阅读～','2026-12-21 17:58:15',1,'2026-12-20 17:58:15'),(51,7,29,5,'抽到了隐藏款！店员还帮忙挑盒。','',NULL,1,'2026-12-20 17:58:15'),(52,33,29,4,'款式很全，就是周末人有点多。','',NULL,1,'2026-12-21 17:58:15'),(53,32,30,4,'验光很专业，防蓝光镜片戴着不累。','',NULL,1,'2026-12-19 17:58:15'),(54,8,30,4,'镜架款式多，配镜速度也快。','感谢光临，欢迎随时回来调整镜架～','2026-12-21 17:58:15',1,'2026-12-20 17:58:15'),(55,4,4,1,'感觉不如原神','',NULL,1,'2026-12-22 20:58:33');
/*!40000 ALTER TABLE `comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `favorites`
--

DROP TABLE IF EXISTS `favorites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `favorites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `merchant_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_merchant` (`user_id`,`merchant_id`),
  KEY `idx_merchant` (`merchant_id`),
  CONSTRAINT `fk_fav_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fav_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='收藏表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `favorites`
--

LOCK TABLES `favorites` WRITE;
/*!40000 ALTER TABLE `favorites` DISABLE KEYS */;
INSERT INTO `favorites` VALUES (1,2,1,'2026-12-09 18:39:05'),(2,2,3,'2026-12-09 18:39:05'),(3,3,1,'2026-12-09 18:39:05'),(4,2,4,'2026-12-09 19:14:52'),(5,2,5,'2026-12-09 19:14:52'),(6,3,7,'2026-12-09 19:14:52'),(7,7,10,'2026-12-09 19:14:52'),(8,9,13,'2026-12-09 19:14:52'),(14,32,19,'2026-12-21 17:58:15'),(15,32,21,'2026-12-21 17:58:15'),(16,33,22,'2026-12-21 17:58:15'),(17,33,23,'2026-12-21 17:58:15'),(18,34,24,'2026-12-21 17:58:15'),(19,34,25,'2026-12-21 17:58:15'),(20,35,26,'2026-12-21 17:58:15'),(21,35,27,'2026-12-21 17:58:15'),(22,2,28,'2026-12-21 17:58:15'),(23,7,29,'2026-12-21 17:58:15'),(24,3,24,'2026-12-21 17:58:15'),(25,9,26,'2026-12-21 17:58:15'),(26,10,23,'2026-12-21 17:58:15'),(27,4,4,'2026-12-22 20:58:03');
/*!40000 ALTER TABLE `favorites` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `merchant_images`
--

DROP TABLE IF EXISTS `merchant_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `merchant_images` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `merchant_id` bigint unsigned NOT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '图片相对路径',
  `sort` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_merchant` (`merchant_id`),
  CONSTRAINT `fk_images_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商家图片表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `merchant_images`
--

LOCK TABLES `merchant_images` WRITE;
/*!40000 ALTER TABLE `merchant_images` DISABLE KEYS */;
INSERT INTO `merchant_images` VALUES (1,1,'/uploads/merchants/20261209/m1_1.png',0,'2026-12-09 18:39:05'),(2,1,'/uploads/merchants/20261209/m1_2.png',1,'2026-12-09 18:39:05'),(3,3,'/uploads/merchants/20261209/m3_1.png',0,'2026-12-09 18:39:05'),(4,4,'/uploads/merchants/20261209/shop4_1.png',0,'2026-12-09 19:14:51'),(5,5,'/uploads/merchants/20261209/shop5_1.png',0,'2026-12-09 19:14:52'),(6,6,'/uploads/merchants/20261209/shop6_1.png',0,'2026-12-09 19:14:52'),(7,7,'/uploads/merchants/20261209/shop7_1.png',0,'2026-12-09 19:14:52'),(8,8,'/uploads/merchants/20261209/shop8_1.png',0,'2026-12-09 19:14:52'),(9,9,'/uploads/merchants/20261209/shop9_1.png',0,'2026-12-09 19:14:52'),(10,10,'/uploads/merchants/20261209/shop10_1.png',0,'2026-12-09 19:14:52'),(11,11,'/uploads/merchants/20261209/shop11_1.png',0,'2026-12-09 19:14:52'),(12,12,'/uploads/merchants/20261209/shop12_1.png',0,'2026-12-09 19:14:52'),(13,13,'/uploads/merchants/20261209/shop13_1.png',0,'2026-12-09 19:14:52'),(24,19,'/uploads/merchants/20261209/shop14_1.png',0,'2026-12-21 17:58:14'),(25,20,'/uploads/merchants/20261209/shop15_1.png',0,'2026-12-21 17:58:14'),(26,21,'/uploads/merchants/20261209/shop16_1.png',0,'2026-12-21 17:58:14'),(27,22,'/uploads/merchants/20261209/shop17_1.png',0,'2026-12-21 17:58:14'),(28,23,'/uploads/merchants/20261209/shop18_1.png',0,'2026-12-21 17:58:14'),(29,24,'/uploads/merchants/20261209/shop19_1.png',0,'2026-12-21 17:58:14'),(30,25,'/uploads/merchants/20261209/shop20_1.png',0,'2026-12-21 17:58:14'),(31,26,'/uploads/merchants/20261209/shop21_1.png',0,'2026-12-21 17:58:14'),(32,27,'/uploads/merchants/20261209/shop22_1.png',0,'2026-12-21 17:58:14'),(33,28,'/uploads/merchants/20261209/shop23_1.png',0,'2026-12-21 17:58:14'),(34,29,'/uploads/merchants/20261209/shop24_1.png',0,'2026-12-21 17:58:14'),(35,30,'/uploads/merchants/20261209/shop25_1.png',0,'2026-12-21 17:58:14');
/*!40000 ALTER TABLE `merchant_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `merchants`
--

DROP TABLE IF EXISTS `merchants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `merchants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL COMMENT '商家账号 users.id',
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '店铺名称',
  `category_id` int unsigned NOT NULL COMMENT '分类',
  `address` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '地址',
  `floor_no` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '楼层，如 3F',
  `shop_no` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '铺位号，如 A-312',
  `lng` decimal(10,6) NOT NULL COMMENT '高德经度(GCJ-02)',
  `lat` decimal(10,6) NOT NULL COMMENT '高德纬度(GCJ-02)',
  `opening_hours` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '营业时间',
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '联系电话',
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '店铺简介',
  `search_tags` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '搜索关键词标签（空格分隔，用于模糊搜索）',
  `logo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'Logo 相对路径',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1营业 0休息',
  `audit_status` tinyint NOT NULL DEFAULT '0' COMMENT '0待审核 1已通过 2已驳回',
  `audit_remark` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '审核备注',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user` (`user_id`),
  KEY `idx_category` (`category_id`),
  KEY `idx_audit` (`audit_status`,`status`),
  CONSTRAINT `fk_merchants_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_merchants_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商家表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `merchants`
--

LOCK TABLES `merchants` WRITE;
/*!40000 ALTER TABLE `merchants` DISABLE KEYS */;
INSERT INTO `merchants` VALUES (1,4,'茶百道（星光店）',2,'文昌大道中段6号星光购物中心 3F','3F','A-312',114.687268,33.636368,'10:00-22:00','0394-66668888','招牌云朵奶绿、杨枝甘露，扫码点单免排队，欢迎光临。','奶茶 饮品 果茶 珍珠 奶绿 茶百道','/uploads/merchants/20261209/m1_logo.png',1,1,'','2026-12-09 18:39:05','2026-12-22 20:57:08'),(2,5,'苏宁易购（星光店）',4,'文昌大道中段6号星光购物中心 2F','2F','B-205',114.681980,33.631820,'09:30-21:30','0394-88889999','手机数码、家用电器一站购齐。','手机 数码 家电 电脑 空调 苏宁','/uploads/merchants/20261209/m2_logo.png',1,0,'','2026-12-09 18:39:05','2026-12-21 17:58:13'),(3,6,'海底捞火锅（星光店）',1,'文昌大道中段6号星光购物中心 4F','4F','C-401',114.682860,33.631480,'10:00-23:00','0394-95555222','服务周到，锅底多样，等位区小吃免费。','火锅 川味 聚餐 美食 海底捞','/uploads/merchants/20261209/m3_logo.png',1,1,'','2026-12-09 18:39:05','2026-12-21 17:58:13'),(4,11,'星巴克（星光店）',2,'文昌大道中段6号星光购物中心 1F','1F','A-101',114.682310,33.631620,'07:30-22:30','0394-66660001','臻选咖啡豆现磨现做，第三空间欢迎小坐。','咖啡 拿铁 下午茶 饮品 星巴克','/uploads/merchants/20261209/shop4_logo.png',1,1,'','2026-12-09 19:14:51','2026-12-21 17:58:13'),(5,12,'优衣库（星光店）',3,'文昌大道中段6号星光购物中心 1F','1F','A-118',114.682440,33.631660,'10:00-22:00','0394-66660002','基础款服饰应有尽有，UT 联名款每周上新。','衣服 服装 服饰 T恤 外套 优衣库','/uploads/merchants/20261209/shop5_logo.png',1,1,'','2026-12-09 19:14:52','2026-12-21 17:58:13'),(6,13,'屈臣氏（星光店）',5,'文昌大道中段6号星光购物中心 1F','1F','A-126',114.682560,33.631600,'09:30-21:30','0394-66660003','美妆个护一站购齐，会员积分当钱花。','美妆 护肤 面膜 洗护 屈臣氏','/uploads/merchants/20261209/shop6_logo.png',1,1,'','2026-12-09 19:14:52','2026-12-21 17:58:13'),(7,14,'华为授权体验店（星光店）',4,'文昌大道中段6号星光购物中心 2F','2F','B-201',114.682100,33.631700,'10:00-21:30','0394-66660004','Mate 系列、智选车与全屋智能现场体验。','手机 华为 HUAWEI 数码 5G 平板 电脑 智能手表','/uploads/merchants/20261209/shop7_logo.png',1,1,'','2026-12-09 19:14:52','2026-12-21 17:58:13'),(8,15,'小米之家（星光店）',4,'文昌大道中段6号星光购物中心 2F','2F','B-208',114.682220,33.631660,'10:00-21:30','0394-66660005','手机、电视、生态链新品现货体验。','手机 小米 XIAOMI 数码 智能家居 电视 电脑','/uploads/merchants/20261209/shop8_logo.png',1,1,'','2026-12-09 19:14:52','2026-12-21 17:58:13'),(9,16,'名创优品（星光店）',6,'文昌大道中段6号星光购物中心 2F','2F','B-215',114.682350,33.631720,'10:00-22:00','0394-66660006','香氛、盲盒、居家小物，好逛不贵。','百货 香薰 盲盒 生活用品 家居 名创优品','/uploads/merchants/20261209/shop9_logo.png',1,1,'','2026-12-09 19:14:52','2026-12-21 17:58:13'),(10,17,'万达影城（星光店）',12,'文昌大道中段6号星光购物中心 5F','5F','D-501',114.682700,33.631540,'10:00-24:00','0394-66660007','IMAX 厅、杜比全景声，会员日半价观影。','电影 影院 观影 IMAX 爆米花 休闲娱乐','/uploads/merchants/20261209/shop10_logo.png',1,1,'','2026-12-09 19:14:52','2026-12-21 17:58:13'),(11,18,'安踏运动（星光店）',8,'文昌大道中段6号星光购物中心 3F','3F','C-305',114.681840,33.631680,'10:00-21:30','0394-66660008','跑鞋、篮球鞋与国潮运动服专区。','运动 跑鞋 运动鞋 服装 衣服 安踏','/uploads/merchants/20261209/shop11_logo.png',1,1,'','2026-12-09 19:14:52','2026-12-21 17:58:13'),(12,19,'瑞幸咖啡（星光店）',2,'文昌大道中段6号星光购物中心 1F','1F','A-105',114.682040,33.631560,'07:00-21:00','0394-66660009','生椰拿铁点单自提，新客首杯立减。','咖啡 拿铁 饮品 生椰 瑞幸','/uploads/merchants/20261209/shop12_logo.png',1,1,'','2026-12-09 19:14:52','2026-12-21 17:58:13'),(13,20,'老乡鸡（星光店）',1,'文昌大道中段6号星光购物中心 3F','3F','C-318',114.682180,33.631520,'10:00-21:00','0394-66660010','现炒家常菜，肥西老母鸡汤招牌必点。','快餐 中餐 鸡汤 美食 午餐 老乡鸡','/uploads/merchants/20261209/shop13_logo.png',1,1,'','2026-12-09 19:14:52','2026-12-21 17:58:13'),(19,36,'OPPO 授权体验店（星光店）',4,'文昌大道中段6号星光购物中心 2F','2F','B-210',114.681960,33.631720,'10:00-21:30','0394-66660011','OPPO 手机、平板、耳机与智能手表现场体验，购机享多重好礼。','手机 OPPO 数码 5G 耳机 平板 智能手表','/uploads/merchants/20261209/shop14_logo.png',1,1,'','2026-12-21 17:58:14','2026-12-21 17:58:14'),(20,37,'荣耀体验店（星光店）',4,'文昌大道中段6号星光购物中心 2F','2F','B-212',114.682020,33.631640,'10:00-21:30','0394-66660012','荣耀手机、平板与笔记本新品体验，AI 智慧互联。','手机 荣耀 数码 5G 平板 笔记本','/uploads/merchants/20261209/shop15_logo.png',1,1,'','2026-12-21 17:58:14','2026-12-21 17:58:14'),(21,38,'联想体验店（星光店）',4,'文昌大道中段6号星光购物中心 2F','2F','B-216',114.681900,33.631600,'09:30-21:30','0394-66660013','小新笔记本、拯救者游戏本与办公外设现货体验。','电脑 笔记本 台式机 平板 数码 手机 联想','/uploads/merchants/20261209/shop16_logo.png',1,1,'','2026-12-21 17:58:14','2026-12-21 17:58:14'),(22,39,'李宁运动（星光店）',8,'文昌大道中段6号星光购物中心 3F','3F','C-310',114.681880,33.631760,'10:00-21:30','0394-66660014','跑鞋、篮球鞋与国潮运动服饰，专业运动装备一站购。','运动 跑鞋 运动鞋 服装 衣服 篮球 李宁','/uploads/merchants/20261209/shop17_logo.png',1,1,'','2026-12-21 17:58:14','2026-12-21 17:58:14'),(23,40,'耐克（星光店）',8,'文昌大道中段6号星光购物中心 3F','3F','C-312',114.681940,33.631520,'10:00-22:00','0394-66660015','Air Zoom 跑鞋、篮球鞋与 Dri-FIT 速干系列。','运动 跑鞋 运动鞋 篮球鞋 服装 衣服 耐克','/uploads/merchants/20261209/shop18_logo.png',1,1,'','2026-12-21 17:58:14','2026-12-21 17:58:14'),(24,41,'西树泡芙（星光店）',2,'文昌大道中段6号星光购物中心 1F','1F','A-108',114.682400,33.631580,'09:30-21:30','0394-66660016','现烤酥皮泡芙，香草奶油与抹茶红豆人气口味。','甜品 面包 泡芙 烘焙 小吃 西树','/uploads/merchants/20261209/shop19_logo.png',1,1,'','2026-12-21 17:58:14','2026-12-21 17:58:14'),(25,42,'巴黎贝甜（星光店）',2,'文昌大道中段6号星光购物中心 1F','1F','A-110',114.682480,33.631520,'08:00-22:00','0394-66660017','法式面包与蛋糕西点，早餐下午茶都合适。','面包 蛋糕 甜品 烘焙 咖啡 巴黎贝甜','/uploads/merchants/20261209/shop20_logo.png',1,1,'','2026-12-21 17:58:14','2026-12-21 17:58:14'),(26,43,'呷哺呷哺（星光店）',1,'文昌大道中段6号星光购物中心 4F','4F','C-405',114.682800,33.631440,'10:00-22:00','0394-66660018','一人一锅小火锅，套餐实惠，午市人气之选。','火锅 小火锅 餐饮 美食 聚餐 呷哺','/uploads/merchants/20261209/shop21_logo.png',1,1,'','2026-12-21 17:58:14','2026-12-21 17:58:14'),(27,44,'西塔老太太烤肉（星光店）',1,'文昌大道中段6号星光购物中心 4F','4F','C-408',114.682900,33.631580,'11:00-22:30','0394-66660019','泥炉烤肉配秘制麻酱，招牌五花肉与韩式冷面。','烤肉 烧烤 餐饮 美食 聚餐 西塔','/uploads/merchants/20261209/shop22_logo.png',1,1,'','2026-12-21 17:58:14','2026-12-21 17:58:14'),(28,45,'西西弗书店（星光店）',12,'文昌大道中段6号星光购物中心 3F','3F','C-320',114.682280,33.631480,'10:00-22:00','0394-66660020','图书、文创与矢量咖啡，安静的阅读角落。','书店 图书 书籍 阅读 咖啡 文创 西西弗','/uploads/merchants/20261209/shop23_logo.png',1,1,'','2026-12-21 17:58:14','2026-12-21 17:58:14'),(29,46,'泡泡玛特（星光店）',12,'文昌大道中段6号星光购物中心 2F','2F','B-220',114.682420,33.631740,'10:00-22:00','0394-66660021','热门盲盒、手办与毛绒挂件，拆盒惊喜不断。','盲盒 潮玩 玩具 手办 礼物 泡泡玛特','/uploads/merchants/20261209/shop24_logo.png',1,1,'','2026-12-21 17:58:14','2026-12-21 17:58:14'),(30,47,'亮视眼镜（星光店）',6,'文昌大道中段6号星光购物中心 1F','1F','A-130',114.682260,33.631580,'09:30-21:00','0394-66660022','专业验光配镜，防蓝光镜片与太阳镜款式齐全。','眼镜 配镜 墨镜 隐形眼镜 验光 亮视','/uploads/merchants/20261209/shop25_logo.png',1,1,'','2026-12-21 17:58:14','2026-12-21 17:58:14');
/*!40000 ALTER TABLE `merchants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notices`
--

DROP TABLE IF EXISTS `notices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` bigint unsigned NOT NULL COMMENT '发布管理员',
  `title` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1显示 0隐藏',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `fk_notice_admin` (`admin_id`),
  CONSTRAINT `fk_notice_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='公告表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notices`
--

LOCK TABLES `notices` WRITE;
/*!40000 ALTER TABLE `notices` DISABLE KEYS */;
INSERT INTO `notices` VALUES (1,1,'星光购物中心冬季营业时间调整公告','自 12 月 15 日起，商场营业时间调整为 10:00-22:00，请合理安排出行时间。',1,'2026-12-09 18:39:05','2026-12-09 18:39:05'),(2,1,'圣诞主题活动预告','12 月 20 日-25 日，中庭将举办圣诞市集，参与商家优惠多多，欢迎打卡。',1,'2026-12-09 18:39:05','2026-12-09 18:39:05'),(3,1,'元旦营业安排公告','2027 年 1 月 1 日商场营业时间调整为 10:00-21:00，部分餐饮商户延长至 22:00。',1,'2026-12-09 19:14:52','2026-12-09 19:14:52'),(4,1,'会员积分翻倍活动','12 月 20 日-31 日，会员消费积分双倍累计，可在前台服务台兑换停车券与礼品。',1,'2026-12-09 19:14:52','2026-12-09 19:14:52'),(10,1,'冬季美食节开幕','12 月 22 日起，4F 美食广场开启冬季美食节，呷哺呷哺、西塔老太太烤肉等商户推出限定套餐。',1,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(11,1,'新店开业福利汇总','OPPO、荣耀、联想、李宁、耐克、西树泡芙等 12 家新店已开业，到店消费享开业优惠。',1,'2026-12-21 17:58:15','2026-12-21 17:58:15');
/*!40000 ALTER TABLE `notices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `merchant_id` bigint unsigned NOT NULL COMMENT '所属商家',
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '商品名称',
  `price` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '标价（元）',
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '商品简介',
  `search_tags` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '搜索关键词标签（空格分隔，用于模糊搜索）',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '商品图片相对路径',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1上架 0下架',
  `audit_status` tinyint NOT NULL DEFAULT '0' COMMENT '0待审核 1已通过 2已驳回',
  `audit_remark` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '审核备注/驳回原因',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序值，越大越靠前',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_merchant` (`merchant_id`),
  KEY `idx_audit` (`audit_status`,`status`),
  CONSTRAINT `fk_products_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商品表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,1,'云朵奶绿',15.00,'招牌奶绿配绵密云朵奶盖，茶香清爽不腻。','奶茶 饮品 奶绿 茶百道','/uploads/products/20261209/p1.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(2,1,'杨枝甘露',18.00,'芒果西柚椰浆，层次丰富，冰爽解暑。','奶茶 果茶 甜品 饮品 杨枝甘露','/uploads/products/20261209/p2.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(3,1,'茉莉花茶',12.00,'茉莉窨制绿茶，清香回甘，冷热皆宜。','奶茶 花茶 饮品 茉莉','/uploads/products/20261209/p3.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(4,1,'桂花乌龙茶（新品）',16.00,'桂花香气与乌龙茶底交融，限定上新。','奶茶 乌龙茶 饮品 桂花','/uploads/products/20261209/p4.png',1,0,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(5,4,'抹茶星冰乐',38.00,'抹茶与冰沙经典组合，奶香浓郁。','咖啡 抹茶 星冰乐 饮品 星巴克','/uploads/products/20261209/p5.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(6,4,'红茶拿铁',35.00,'锡兰红茶搭配蒸奶，醇香顺滑。','咖啡 拿铁 饮品 星巴克','/uploads/products/20261209/p6.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(7,4,'经典美式',30.00,'阿拉比卡浓缩加水，冷热可选。','咖啡 美式 饮品 星巴克','/uploads/products/20261209/p7.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(8,12,'生椰拿铁',19.00,'椰香浓郁，招牌必点。','咖啡 拿铁 生椰 饮品 瑞幸','/uploads/products/20261209/p8.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(9,12,'茉莉花香轻乳茶',18.00,'茉莉花茶底，轻盈奶香更清爽。','奶茶 轻乳茶 饮品 瑞幸','/uploads/products/20261209/p9.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(10,12,'限定咖啡礼盒',168.00,'节日限定挂耳组合装。','咖啡 礼盒 咖啡豆 瑞幸','/uploads/products/20261209/p10.png',1,2,'缺少商品实拍图与规格说明，请补充后重新提交。',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(11,3,'番茄锅底',59.00,'酸甜开胃，老少皆宜。','火锅 锅底 海底捞','/uploads/products/20261209/p11.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(12,3,'精品肥牛',48.00,'雪花纹理，涮煮即熟。','火锅 肥牛 配菜 海底捞','/uploads/products/20261209/p12.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(13,13,'招牌鸡汤套餐',26.00,'农家土鸡炖汤，配米饭与小菜。','快餐 鸡汤 中餐 老乡鸡 套餐','/uploads/products/20261209/p13.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(14,13,'农家小炒肉饭',22.00,'辣椒炒肉，下饭神器。','快餐 盖饭 中餐 老乡鸡 午餐','/uploads/products/20261209/p14.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(15,5,'摇粒绒外套',199.00,'轻暖摇粒绒，多色可选。','衣服 外套 服装 优衣库','/uploads/products/20261209/p15.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(16,5,'UT 印花 T 恤',79.00,'联名印花，纯棉舒适。','衣服 T恤 服装 优衣库','/uploads/products/20261209/p16.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(17,6,'保湿面膜（十片装）',69.00,'玻尿酸保湿，敏感肌可用。','美妆 护肤 面膜 屈臣氏','/uploads/products/20261209/p17.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(18,7,'HUAWEI Mate 70',5499.00,'旗舰影像，鸿蒙操作系统。','手机 华为 HUAWEI Mate 5G 数码','/uploads/products/20261209/p18.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(19,8,'米家空气净化器 4',899.00,'高效滤芯，智能联动。','家电 空气净化器 米家 小米 数码','/uploads/products/20261209/p19.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(20,9,'白茶香薰蜡烛',25.00,'白茶香调，持久留香。','香薰 蜡烛 家居 名创优品','/uploads/products/20261209/p20.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(21,10,'2D 电影兑换券',45.00,'热映影片任选，现场取票。','电影 观影 兑换券 万达 影城','/uploads/products/20261209/p21.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(22,11,'轻质缓震跑鞋',329.00,'缓震回弹，透气网面。','跑鞋 运动鞋 运动 安踏 鞋','/uploads/products/20261209/p22.png',1,1,'',0,'2026-12-09 19:38:08','2026-12-21 17:58:13'),(35,19,'OPPO Find X8 手机',4499.00,'天玑旗舰芯片，哈苏影像，5630mAh 长续航。','手机 OPPO 5G 数码 Find','/uploads/products/20261209/p23.png',1,1,'',60,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(36,19,'OPPO Enco Air4 无线耳机',299.00,'主动降噪，44 小时长续航，蓝牙 5.4。','耳机 蓝牙 OPPO 数码 降噪','/uploads/products/20261209/p24.png',1,1,'',59,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(37,20,'荣耀 Magic7 手机',4599.00,'AI 鹰眼相机，青海湖电池，旗舰性能。','手机 荣耀 5G 数码 Magic','/uploads/products/20261209/p25.png',1,1,'',58,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(38,20,'荣耀平板 X9',1299.00,'11 英寸高刷护眼屏，学习办公两相宜。','平板 荣耀 数码 学习 护眼','/uploads/products/20261209/p26.png',1,1,'',57,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(39,21,'联想小新 Pro 14 笔记本电脑',5299.00,'高能轻薄本，2.8K 高刷屏，长续航办公。','电脑 笔记本 联想 数码 办公 小新','/uploads/products/20261209/p27.png',1,1,'',56,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(40,21,'联想无线鼠标',99.00,'静音按键，人体工学设计，双模连接。','鼠标 电脑 配件 联想 办公','/uploads/products/20261209/p28.png',1,1,'',55,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(41,22,'李宁超轻 21 跑鞋',499.00,'轻质缓震中底，透气鞋面，日常慢跑首选。','跑鞋 运动 鞋 李宁 缓震','/uploads/products/20261209/p29.png',1,1,'',54,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(42,22,'李宁连帽运动卫衣',299.00,'亲肤棉质面料，宽松版型，秋冬百搭。','卫衣 运动 衣服 服装 李宁','/uploads/products/20261209/p30.png',1,1,'',53,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(43,23,'耐克 Air Zoom 运动鞋',799.00,'Zoom Air 缓震，轻质网面，跑步训练皆宜。','运动鞋 跑鞋 耐克 篮球鞋 鞋','/uploads/products/20261209/p31.png',1,1,'',52,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(44,23,'耐克 Dri-FIT 速干 T 恤',199.00,'速干排汗面料，轻盈透气，运动必备。','T恤 衣服 速干 运动 耐克','/uploads/products/20261209/p32.png',1,1,'',51,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(45,24,'香草奶油泡芙',18.00,'现烤酥皮，香草奶油内馅，一口爆浆。','泡芙 甜品 面包 烘焙 西树','/uploads/products/20261209/p33.png',1,1,'',50,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(46,24,'抹茶红豆泡芙',22.00,'宇治抹茶奶油配蜜红豆，清甜不腻。','泡芙 抹茶 甜品 烘焙 西树','/uploads/products/20261209/p34.png',1,1,'',49,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(47,25,'法式牛角包',12.00,'层层酥脆，黄油香气浓郁，早餐好搭档。','面包 牛角包 烘焙 早餐 巴黎贝甜','/uploads/products/20261209/p35.png',1,1,'',48,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(48,25,'草莓奶油蛋糕',68.00,'新鲜草莓配动物奶油，生日聚会人气款。','蛋糕 甜品 草莓 生日蛋糕 巴黎贝甜','/uploads/products/20261209/p36.png',1,1,'',47,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(49,26,'单人小火锅套餐',59.00,'锅底 + 荤素拼盘 + 主食，一人食刚刚好。','火锅 小火锅 套餐 呷哺','/uploads/products/20261209/p37.png',1,1,'',46,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(50,26,'精品肥牛卷',32.00,'雪花纹理均匀，涮煮鲜嫩，火锅必点。','肥牛 火锅 配菜 呷哺','/uploads/products/20261209/p38.png',1,1,'',45,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(51,27,'招牌五花肉',58.00,'肥瘦相间，炭火烤至焦香，配麻酱更地道。','烤肉 五花肉 烧烤 西塔','/uploads/products/20261209/p39.png',1,1,'',44,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(52,27,'韩式冷面',26.00,'酸甜冰爽汤底，筋道荞麦面，解腻首选。','冷面 韩餐 烤肉 主食 西塔','/uploads/products/20261209/p40.png',1,1,'',43,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(53,28,'畅销文学小说',59.00,'店长推荐榜单精选，精装典藏版。','图书 小说 书 阅读 西西弗','/uploads/products/20261209/p41.png',1,1,'',42,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(54,28,'精品手冲咖啡',32.00,'当季单品豆现磨手冲，书店限定风味。','咖啡 手冲 饮品 西西弗','/uploads/products/20261209/p42.png',1,1,'',41,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(55,29,'盲盒手办（随机款）',69.00,'热门系列随机款式，拆盒有惊喜。','盲盒 手办 潮玩 玩具 泡泡玛特','/uploads/products/20261209/p43.png',1,1,'',40,'2026-12-21 17:58:15','2026-12-21 17:58:15'),(56,30,'防蓝光近视眼镜',399.00,'防蓝光镜片，轻量镜架，长时间用眼更舒适。','眼镜 防蓝光 配镜 墨镜 亮视','/uploads/products/20261209/p44.png',1,1,'',39,'2026-12-21 17:58:15','2026-12-21 17:58:15');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `promotions`
--

DROP TABLE IF EXISTS `promotions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `promotions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `merchant_id` bigint unsigned NOT NULL,
  `title` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '优惠标题',
  `content` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '优惠内容',
  `start_at` date DEFAULT NULL COMMENT '开始日期，空=不限',
  `end_at` date DEFAULT NULL COMMENT '结束日期，空=不限',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1上架 0下架',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_merchant` (`merchant_id`),
  CONSTRAINT `fk_promotions_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='优惠信息表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `promotions`
--

LOCK TABLES `promotions` WRITE;
/*!40000 ALTER TABLE `promotions` DISABLE KEYS */;
INSERT INTO `promotions` VALUES (1,1,'第二杯半价','每周一至周五 14:00-17:00，全场饮品第二杯半价。','2026-12-09','2027-01-08',1,'2026-12-09 18:39:05'),(2,3,'学生证 88 折','凭本人学生证全单 88 折（节假日除外）。',NULL,NULL,1,'2026-12-09 18:39:05'),(3,2,'以旧换新补贴','家电以旧换新最高补贴 500 元。','2026-12-06','2026-12-19',1,'2026-12-09 18:39:05'),(4,4,'下午茶第二杯半价','工作日 14:00-17:00，手工调制饮品第二杯半价。','2026-12-09','2027-01-23',1,'2026-12-09 19:14:52'),(5,5,'满 399 减 50','秋冬新品满 399 减 50，可叠加会员券。','2026-12-04','2026-12-29',1,'2026-12-09 19:14:52'),(6,6,'会员日全场 8 折','每月 8 日会员日，护肤彩妆 8 折起。',NULL,NULL,1,'2026-12-09 19:14:52'),(7,7,'以旧换新最高补贴 800 元','旧机回收估价透明，当场抵扣新机款。','2026-12-09','2027-02-07',1,'2026-12-09 19:14:52'),(8,8,'生态链新品首发 9 折','发布会当周新品享 9 折，数量有限。','2026-12-09','2026-12-16',1,'2026-12-09 19:14:52'),(9,10,'周二会员半价日','每周二会员购票半价，节假日顺延。',NULL,NULL,1,'2026-12-09 19:14:52'),(10,13,'工作日午市套餐 19.9 元','11:00-13:30 凭工牌享一荤一素套餐 19.9 元。','2026-12-09','2027-01-08',1,'2026-12-09 19:14:52'),(21,19,'购机赠碎屏险','活动期间购 Find 系列赠一年碎屏保障，数量有限。','2026-12-21','2027-02-04',1,'2026-12-21 17:58:15'),(22,20,'平板开学季立减 100','凭学生证购买荣耀平板 X9 立减 100 元。','2026-12-21','2027-01-20',1,'2026-12-21 17:58:15'),(23,21,'学生认证笔记本 95 折','学生认证购买小新系列享 95 折，赠电脑包。','2026-12-21','2027-02-19',1,'2026-12-21 17:58:15'),(24,22,'满 499 减 60','全场运动鞋服满 499 减 60，可叠加会员券。','2026-12-21','2027-01-15',1,'2026-12-21 17:58:15'),(25,23,'会员专享 9 折','注册会员购鞋服享 9 折，新品同享。',NULL,NULL,1,'2026-12-21 17:58:15'),(26,24,'泡芙买三送一','工作日 14:00-17:00，全场泡芙买三送一。','2026-12-21','2027-01-10',1,'2026-12-21 17:58:15'),(27,25,'晚 8 点面包 7 折','每日 20:00 后，当日现烤面包 7 折出清。',NULL,NULL,1,'2026-12-21 17:58:15'),(28,26,'双人套餐 128 元','双人小火锅套餐 128 元，含双拼锅底与饮品。','2026-12-21','2027-01-30',1,'2026-12-21 17:58:15'),(29,27,'午市烤肉 88 折','工作日 11:00-14:00 烤肉单品 88 折。','2026-12-21','2027-01-20',1,'2026-12-21 17:58:15'),(30,28,'购书满 100 赠咖啡券','购书满 100 元赠矢量咖啡 10 元券一张。','2026-12-21','2027-02-09',1,'2026-12-21 17:58:15'),(31,29,'新客抽盒立减 10 元','新会员首次购买盲盒立减 10 元。',NULL,NULL,1,'2026-12-21 17:58:15'),(32,30,'学生配镜 8 折','凭学生证配镜全场 8 折，免费验光。','2026-12-21','2027-02-19',1,'2026-12-21 17:58:15');
/*!40000 ALTER TABLE `promotions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `skey` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `svalue` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_skey` (`skey`)
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统设置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'mall_name','星光购物中心','2026-12-10 12:57:11'),(2,'mall_address','河南省周口市川汇区文昌大道中段6号（周口师范学院南门对面）','2026-12-10 16:42:09'),(3,'entrance_lng','114.682200','2026-12-10 16:42:09'),(4,'entrance_lat','33.631700','2026-12-10 16:42:09');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '登录名，唯一',
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'password_hash 哈希',
  `nickname` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '昵称',
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '头像相对路径',
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '手机号 AES-256 密文(Base64)',
  `role` enum('user','merchant','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user' COMMENT '角色',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1正常 0禁用',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`),
  KEY `idx_role` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','$2y$10$V4wem3f0dTsK5QYEZXExUOX2zYlF0tmXzSP2iEAo8ODpemKi1Vd8m','系统管理员','','','admin',1,'2026-12-09 18:39:05','2026-12-09 18:39:05'),(2,'user1','$2y$10$DzCatY21Onj3JHjzCSHrnOaoBESKyjyoVldP5ZUCBMSNDDkZe3eBS','爱逛街的小雨','/uploads/avatars/20261209/u1.png','','user',1,'2026-12-09 18:39:05','2026-12-09 18:39:05'),(3,'user2','$2y$10$kzjlEE5hlP64vSyo1L33e.MaLLsRyv6UDuOB7aWdw4APSSKJm0oaO','奶茶星人','/uploads/avatars/20261209/u2.png','','user',1,'2026-12-09 18:39:05','2026-12-09 20:00:21'),(4,'shop1','$2y$10$G9xofyVbXsLarcNEYBnFhOyvJ.7/7cAQGKKqsdQtDfISQs4xupjay','茶百道店长','','','merchant',1,'2026-12-09 18:39:05','2026-12-09 18:39:05'),(5,'shop2','$2y$10$9oUhCmD8CXovH/aRhr2D2eBGx6VYmYOffLDGaclBMlVcbWHpr2kgW','苏宁易购店长','','','merchant',1,'2026-12-09 18:39:05','2026-12-09 18:39:05'),(6,'shop3','$2y$10$/yzDPmtk.srxI2R/SH5V4OpdStlT8JlP8Oxw/sVJZvUCCoRFygZbO','海底捞店长','','','merchant',1,'2026-12-09 18:39:05','2026-12-09 18:39:05'),(7,'user3','$2y$10$KIMGmPstTLHWJNJWNxBgD.KiKe3MWx/CzkTmuS/JevqHInB.ryrdm','奶茶测评官','','','user',1,'2026-12-09 19:14:51','2026-12-09 19:14:51'),(8,'user4','$2y$10$A/eJ3drRPnbViEMyRaIKeOkn/aKtuUa8rpyQ0GHOIsnqkTTKhLtr6','数码控小凯','','','user',1,'2026-12-09 19:14:51','2026-12-09 19:14:51'),(9,'user5','$2y$10$Voxaz0pwmEucDEZQkCwhfe7hj6Jgrm9HLy0NnlipmqZfTa.v5oX8u','减脂也要吃火锅','','','user',1,'2026-12-09 19:14:51','2026-12-09 19:14:51'),(10,'user6','$2y$10$cBqYDvn1MlaoVeyzmT8jROrfBFHHB7hEbkJY/H5VAjx0YGa7Lkpd2','周末探店家','','','user',1,'2026-12-09 19:14:51','2026-12-09 19:14:51'),(11,'shop4','$2y$10$G.DBBYBdWR/sOTIdQi30zu.4dGVrrsSDivrBCXNDCl2ze/3L7rWyK','星巴克店长','','','merchant',1,'2026-12-09 19:14:51','2026-12-09 19:14:51'),(12,'shop5','$2y$10$IpQyDkrJCjbwVAGCNCyQbe1VdNB39bwY2l8lP5rxl3tL5Nwrd/MmC','优衣库店长','','','merchant',1,'2026-12-09 19:14:52','2026-12-09 19:14:52'),(13,'shop6','$2y$10$Nx2V6cbSxsP1XOBlhFtcl.Tm7TnF3G6v1qvQPvBYsI0F85dwK9neO','屈臣氏店长','','','merchant',1,'2026-12-09 19:14:52','2026-12-09 19:14:52'),(14,'shop7','$2y$10$zSSwqZWAXu08gTgoht1Hk.KUq.rcF7Un.ipJruPUpJJOmDWyg1VO2','华为店长','','','merchant',1,'2026-12-09 19:14:52','2026-12-09 19:14:52'),(15,'shop8','$2y$10$KX0FHBSx61mnp9BB7/MwquE3Ueo2qHocp156HDPFpJ7dVD4sa9KaK','小米店长','','','merchant',1,'2026-12-09 19:14:52','2026-12-09 19:14:52'),(16,'shop9','$2y$10$qfvByNMcTvxk8gO80ZWpa.wxiDvXwcvCNsKmeUyJYOZl3q3bm.r/q','名创店长','','','merchant',1,'2026-12-09 19:14:52','2026-12-09 19:14:52'),(17,'shop10','$2y$10$EFeqk7On0g23UG5JNrXBg.6vALrdyhbAfTpL1yUuk5aMso02DeIo.','影城经理','','','merchant',1,'2026-12-09 19:14:52','2026-12-09 19:14:52'),(18,'shop11','$2y$10$eGpgo4t3moRGo24e88KY6.QnxXdlHssjMz3Dq3HLhdPTCldxPSgmu','安踏店长','','','merchant',1,'2026-12-09 19:14:52','2026-12-09 19:14:52'),(19,'shop12','$2y$10$jxBKm4AYM37w/0LNalv6y.sg7bcfsomJTCo5WvTBSwYFSWKaP9bli','瑞幸店长','','','merchant',1,'2026-12-09 19:14:52','2026-12-09 19:14:52'),(20,'shop13','$2y$10$bJWKSg1.AwCIx5GKJoG8JeDR9cblTLepRXcZzSN0zkbrjPaNOEAIm','老乡鸡店长','','','merchant',1,'2026-12-09 19:14:52','2026-12-09 19:14:52'),(32,'user7','$2y$10$wlg0nad.eYY/9nVGfJvExuhjy/qltWarQjFo5oeAkUHrp1YDyT6RS','数码小达人','','','user',1,'2026-12-21 17:58:13','2026-12-21 17:58:13'),(33,'user8','$2y$10$o9EJR8dgcSEiDp9tM7r2Lefr7p8/eCpw.9xIbJJoyZlgdDzFpBL2e','运动少年阿杰','','','user',1,'2026-12-21 17:58:13','2026-12-21 17:58:13'),(34,'user9','$2y$10$HfJDnf5/mEXL6wNQa9aii.9V8KK.tgqyMJ1J/Tnxvt8zOjuKTVYMK','甜品收集者','','','user',1,'2026-12-21 17:58:13','2026-12-21 17:58:13'),(35,'user10','$2y$10$o426w972m7j4K0ljuBA2VOFwLDxO1v1rN987Tnufb1471NwMmRMpe','周末观影人','','','user',1,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(36,'shop14','$2y$10$6BAM89W/5q1qnVDjcvO6yOF8.QoXUWPbxENpHkOCv.AOY9PWpSaYW','OPPO店长','','','merchant',1,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(37,'shop15','$2y$10$A4.y4OiSG/gGhhW9/RSVxezTkXd6EgWxBWg91Uog.u.TcguciUHVC','荣耀店长','','','merchant',1,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(38,'shop16','$2y$10$/z40oFUG/xf8MZxrdD5T/e5We/Y9rx1a6RUNWJZOD0thKYCSJbRJC','联想店长','','','merchant',1,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(39,'shop17','$2y$10$8BsfwWMUrcLYGJD.qrIfE.hTyY/PZkzHwzFOwKHXHiQYxbZjYGySu','李宁店长','','','merchant',1,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(40,'shop18','$2y$10$GRz6SAXEtpPbIM0LQYLbPeapEppJawy2i1DxnbngLjnhxFDLX0ETC','耐克店长','','','merchant',1,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(41,'shop19','$2y$10$biXbZ.5DIYbwbcPgPFwRFOREURy5V45tLJ1LDq120BdBAiKCrhMka','泡芙店长','','','merchant',1,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(42,'shop20','$2y$10$h73IXfDKiRTtI2w7Koe3k..OIHXMh.Mes90iqknA.Q5G8Uj9Px7NW','贝甜店长','','','merchant',1,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(43,'shop21','$2y$10$imzs6XQymefKY0kr8LQqAOk1FHPLR7qBPn4DUNWh3TgilRMPP9NlG','呷哺店长','','','merchant',1,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(44,'shop22','$2y$10$N0WHkAFZIQ841lNNqY/6I.egreBRjsqbij/BnS.Dg6xERDQBsN5.C','西塔店长','','','merchant',1,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(45,'shop23','$2y$10$zwYYXij6sWqXhd76cJebBuvihf1tvDuyrE1P7KRsuYUlsygobPrN.','西西弗店长','','','merchant',1,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(46,'shop24','$2y$10$szr0c3nigqEy29fvgeIXm.p6RC7LOYpvtpv7hht7eDrkvdvYqdVqC','泡泡店长','','','merchant',1,'2026-12-21 17:58:14','2026-12-21 17:58:14'),(47,'shop25','$2y$10$0rmhixiIFpTLglvxHjLHNOAop5hlnCUe5iHDaGYulr.To7i1QEug2','亮视店长','','','merchant',1,'2026-12-21 17:58:14','2026-12-21 17:58:14');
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

-- Dump completed on 2026-12-22 21:04:17
