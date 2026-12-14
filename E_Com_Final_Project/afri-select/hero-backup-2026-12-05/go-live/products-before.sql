-- MariaDB dump 10.19  Distrib 10.4.28-MariaDB, for osx10.10 (x86_64)
--
-- Host: localhost    Database: afri_select
-- ------------------------------------------------------
-- Server version	10.4.28-MariaDB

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
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned DEFAULT NULL,
  `brand_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(190) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `sku` varchar(60) NOT NULL,
  `short_desc` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `price_cents` int(10) unsigned NOT NULL,
  `stock` int(10) unsigned NOT NULL DEFAULT 0,
  `warranty_months` smallint(5) unsigned NOT NULL DEFAULT 0,
  `installation_available` tinyint(1) NOT NULL DEFAULT 0,
  `image` varchar(120) DEFAULT NULL,
  `status` enum('draft','active','archived') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  UNIQUE KEY `sku` (`sku`),
  KEY `idx_status` (`status`),
  KEY `idx_cat` (`category_id`),
  KEY `idx_brand` (`brand_id`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `products_ibfk_2` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,1,1,'LG 55\" 4K Smart TV','lg-55-4k-smart-tv','DEMO-TV-55','55-inch 4K UHD smart television.','Sample product. Replace with real product details.',52000,7,12,1,'70842d074b335c1712a24541.jpg','active','2026-12-04 20:43:37','2026-12-05 23:18:55'),(2,1,1,'LG 43\" Smart TV','lg-43-smart-tv','DEMO-TV-43','43-inch Full HD smart television.','Sample product. Replace with real product details.',34000,12,12,1,'4b5846f2abb54c1e5d92543e.jpg','active','2026-12-04 20:43:37','2026-12-05 23:16:13'),(3,6,3,'HDMI Cable 2m','hdmi-cable-2m','DEMO-HDMI-2','High-speed HDMI cable, 2 metres.','Sample accessory.',900,60,3,0,'a05ae602363d51423b1dfbee.jpg','active','2026-12-04 20:43:37','2026-12-05 23:16:13'),(4,6,3,'TV Wall Bracket 32-65\"','tv-wall-bracket','DEMO-BRKT','Tilting wall bracket for 32 to 65 inch TVs.','Sample accessory.',2500,25,6,1,'6015dd776418fb4dfdc742cd.jpg','active','2026-12-04 20:43:37','2026-12-05 23:16:13'),(5,2,1,'LG Double-Door Refrigerator 260L','lg-fridge-260l','DEMO-FRG-260','260-litre double-door refrigerator.','Sample product.',48000,5,24,1,'52007a45aad54f231fc03ceb.jpg','active','2026-12-04 20:43:37','2026-12-05 23:16:13'),(6,3,1,'LG Split Air Conditioner 1.5HP','lg-split-ac-15hp','DEMO-AC-15','1.5HP inverter split air conditioner.','Sample product.',45000,6,24,1,'09b4f049bf52f722fd913915.jpg','active','2026-12-04 20:43:37','2026-12-05 23:16:13'),(7,4,2,'HP 15 Laptop 8GB/256GB','hp-15-laptop','DEMO-LAP-15','15.6-inch everyday laptop, 8GB RAM, 256GB SSD.','Sample product.',42000,8,12,0,'78a9c793786af4da55892b76.jpg','active','2026-12-04 20:43:37','2026-12-05 23:40:57'),(8,6,3,'Laptop Bag 15.6\"','laptop-bag-156','DEMO-BAG-156','Padded laptop bag fitting up to 15.6 inch.','Sample accessory.',1800,30,3,0,'b82ae6d547aa3954e807cb46.jpg','active','2026-12-04 20:43:37','2026-12-05 23:16:13'),(9,5,2,'HP LaserJet Mono Printer','hp-laserjet-mono','DEMO-PRN-LJ','Compact monochrome laser printer.','Sample product.',16000,7,12,0,'3d0144ecbedae2158d7e77c9.jpg','active','2026-12-04 20:43:37','2026-12-05 23:16:13'),(10,5,2,'HP Black Toner Cartridge','hp-black-toner','DEMO-TNR-BK','Original black toner for the HP LaserJet Mono.','Sample accessory.',4500,18,0,1,'0c5df963fa25950750e71ee2.png','active','2026-12-04 20:43:37','2026-12-09 15:42:13');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-12 22:16:12
