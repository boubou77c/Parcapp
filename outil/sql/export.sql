/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.20-11.8.9-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: inventaire
-- ------------------------------------------------------
-- Server version	11.8.9-MariaDB-ubu2404

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Table structure for table `equipements`
--

DROP TABLE IF EXISTS `equipements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `equipements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(40) NOT NULL,
  `type` enum('poste','serveur','imprimante') NOT NULL,
  `utilisateur` varchar(60) DEFAULT NULL,
  `emplacement` varchar(60) DEFAULT NULL,
  `adresse_ip` varchar(45) DEFAULT NULL,
  `date_achat` date DEFAULT NULL,
  `cree_le` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nom` (`nom`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `equipements`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `equipements` WRITE;
/*!40000 ALTER TABLE `equipements` DISABLE KEYS */;
INSERT INTO `equipements` VALUES
(2,'ARD-PC02','poste','Direction','Salle de réunion','192.168.10.22','2022-04-20','2026-11-30 16:52:46'),
(3,'ARD-PC03','poste','Accueil','Accueil','192.168.10.23','2025-10-18','2026-11-30 16:52:46'),
(4,'ARD-PC04','poste','Architecte 1','Atelier maquette','192.168.10.24','2025-10-15','2026-11-30 16:52:46'),
(5,'ARD-PC05','poste','Architecte 2','Open space','192.168.10.25','2023-01-20','2026-11-30 16:52:46'),
(6,'ARD-PC06','poste','Architecte 3','Bureau direction','192.168.10.26','2022-02-10','2026-11-30 16:52:46'),
(7,'ARD-PC07','poste','Architecte 4','Salle de réunion','192.168.10.27','2022-08-01','2026-11-30 16:52:46'),
(8,'ARD-PC08','poste','Architecte 5','Accueil','192.168.10.28','2025-11-11','2026-11-30 16:52:46'),
(9,'ARD-PC09','poste','Architecte 6','Atelier maquette','192.168.10.29','2023-07-09','2026-11-30 16:52:46'),
(10,'ARD-PC10','poste','Architecte 7','Open space','192.168.10.30','2024-06-26','2026-11-30 16:52:46'),
(11,'ARD-PC11','poste','Architecte 8','Bureau direction','192.168.10.31','2025-12-17','2026-11-30 16:52:46'),
(12,'ARD-PC12','poste','Architecte 9','Salle de réunion','192.168.10.32','2022-12-11','2026-11-30 16:52:46'),
(13,'ARD-PC13','poste','Architecte 10','Accueil','192.168.10.33','2022-09-18','2026-11-30 16:52:46'),
(14,'ARD-PC14','poste','Architecte 11','Atelier maquette','192.168.10.34','2024-05-15','2026-11-30 16:52:46'),
(15,'ARD-PC15','poste','Architecte 12','Open space','192.168.10.35','2023-11-23','2026-11-30 16:52:46'),
(16,'ARD-PC16','poste','Architecte 13','Bureau direction','192.168.10.36','2024-01-28','2026-11-30 16:52:46'),
(17,'ARD-NAS01','serveur',NULL,'Local technique','192.168.10.5','2022-06-15','2026-11-30 16:52:46'),
(18,'ARD-SRV01','serveur',NULL,'Local technique','192.168.10.6','2021-09-01','2026-11-30 16:52:46'),
(20,'ARD-IMP02PROUTEEE','serveur',NULL,'Accueil','192.168.10.42','2023-01-10','2026-11-30 16:52:46'),
(21,'ARD-IMP03','imprimante',NULL,'Atelier maquette','192.168.10.43','2023-01-10','2026-11-30 16:52:46');
/*!40000 ALTER TABLE `equipements` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `logiciels`
--

DROP TABLE IF EXISTS `logiciels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `logiciels` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `equipement_id` int(11) NOT NULL,
  `editeur` varchar(60) NOT NULL,
  `produit` varchar(80) NOT NULL,
  `version` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `equipement_id` (`equipement_id`,`editeur`,`produit`),
  CONSTRAINT `logiciels_ibfk_1` FOREIGN KEY (`equipement_id`) REFERENCES `equipements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=121 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logiciels`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `logiciels` WRITE;
/*!40000 ALTER TABLE `logiciels` DISABLE KEYS */;
INSERT INTO `logiciels` VALUES
(8,2,'microsoft','windows_11','24H2'),
(9,2,'microsoft','365_apps','2410'),
(10,2,'mozilla','firefox','132.0'),
(11,2,'adobe','acrobat_reader_dc','24.004'),
(12,2,'7-zip','7-zip','24.08'),
(13,2,'keepass','keepass','2.57'),
(14,2,'fortinet','forticlient','7.4.1'),
(15,2,'zoom','zoom','6.2'),
(16,3,'microsoft','windows_11','24H2'),
(17,3,'microsoft','365_apps','2410'),
(18,3,'mozilla','firefox','132.0'),
(19,3,'adobe','acrobat_reader_dc','24.004'),
(20,3,'7-zip','7-zip','24.08'),
(21,3,'google','chrome','131.0'),
(22,4,'microsoft','windows_11','24H2'),
(23,4,'microsoft','365_apps','2410'),
(24,4,'mozilla','firefox','132.0'),
(25,4,'adobe','acrobat_reader_dc','24.004'),
(26,4,'7-zip','7-zip','24.08'),
(27,4,'autodesk','autocad','2025'),
(28,4,'videolan','vlc_media_player','3.0.21'),
(29,5,'microsoft','windows_11','24H2'),
(30,5,'microsoft','365_apps','2410'),
(31,5,'mozilla','firefox','132.0'),
(32,5,'adobe','acrobat_reader_dc','24.004'),
(33,5,'7-zip','7-zip','24.08'),
(34,5,'autodesk','autocad','2025'),
(35,5,'teamviewer','teamviewer','15.59'),
(36,6,'microsoft','windows_11','24H2'),
(37,6,'microsoft','365_apps','2410'),
(38,6,'mozilla','firefox','132.0'),
(39,6,'adobe','acrobat_reader_dc','24.004'),
(40,6,'7-zip','7-zip','24.08'),
(41,6,'autodesk','autocad','2025'),
(42,6,'google','chrome','131.0'),
(43,6,'fortinet','forticlient','7.4.1'),
(44,7,'microsoft','windows_11','24H2'),
(45,7,'microsoft','365_apps','2410'),
(46,7,'mozilla','firefox','132.0'),
(47,7,'adobe','acrobat_reader_dc','24.004'),
(48,7,'7-zip','7-zip','24.08'),
(49,7,'autodesk','autocad','2025'),
(50,7,'fortinet','forticlient','7.4.1'),
(51,7,'zoom','zoom','6.2'),
(52,8,'microsoft','windows_11','24H2'),
(53,8,'microsoft','365_apps','2410'),
(54,8,'mozilla','firefox','132.0'),
(55,8,'adobe','acrobat_reader_dc','24.004'),
(56,8,'7-zip','7-zip','24.08'),
(57,8,'autodesk','autocad','2025'),
(58,8,'videolan','vlc_media_player','3.0.21'),
(59,9,'microsoft','windows_11','24H2'),
(60,9,'microsoft','365_apps','2410'),
(61,9,'mozilla','firefox','132.0'),
(62,9,'adobe','acrobat_reader_dc','24.004'),
(63,9,'7-zip','7-zip','24.08'),
(64,9,'autodesk','autocad','2025'),
(65,9,'google','chrome','131.0'),
(66,9,'teamviewer','teamviewer','15.59'),
(67,10,'microsoft','windows_11','24H2'),
(68,10,'microsoft','365_apps','2410'),
(69,10,'mozilla','firefox','132.0'),
(70,10,'adobe','acrobat_reader_dc','24.004'),
(71,10,'7-zip','7-zip','24.08'),
(72,10,'autodesk','autocad','2025'),
(73,11,'microsoft','windows_11','24H2'),
(74,11,'microsoft','365_apps','2410'),
(75,11,'mozilla','firefox','132.0'),
(76,11,'adobe','acrobat_reader_dc','24.004'),
(77,11,'7-zip','7-zip','24.08'),
(78,11,'autodesk','autocad','2025'),
(79,12,'microsoft','windows_11','24H2'),
(80,12,'microsoft','365_apps','2410'),
(81,12,'mozilla','firefox','132.0'),
(82,12,'adobe','acrobat_reader_dc','24.004'),
(83,12,'7-zip','7-zip','24.08'),
(84,12,'autodesk','autocad','2025'),
(85,12,'google','chrome','131.0'),
(86,12,'videolan','vlc_media_player','3.0.21'),
(87,12,'zoom','zoom','6.2'),
(88,13,'microsoft','windows_11','24H2'),
(89,13,'microsoft','365_apps','2410'),
(90,13,'mozilla','firefox','132.0'),
(91,13,'adobe','acrobat_reader_dc','24.004'),
(92,13,'7-zip','7-zip','24.08'),
(93,13,'autodesk','autocad','2025'),
(94,14,'microsoft','windows_11','24H2'),
(95,14,'microsoft','365_apps','2410'),
(96,14,'mozilla','firefox','132.0'),
(97,14,'adobe','acrobat_reader_dc','24.004'),
(98,14,'7-zip','7-zip','24.08'),
(99,14,'autodesk','autocad','2025'),
(100,15,'microsoft','windows_11','24H2'),
(101,15,'microsoft','365_apps','2410'),
(102,15,'mozilla','firefox','132.0'),
(103,15,'adobe','acrobat_reader_dc','24.004'),
(104,15,'7-zip','7-zip','24.08'),
(105,15,'autodesk','autocad','2025'),
(106,15,'google','chrome','131.0'),
(107,16,'microsoft','windows_11','24H2'),
(108,16,'microsoft','365_apps','2410'),
(109,16,'mozilla','firefox','132.0'),
(110,16,'adobe','acrobat_reader_dc','24.004'),
(111,16,'7-zip','7-zip','24.08'),
(112,16,'autodesk','autocad','2025'),
(113,16,'videolan','vlc_media_player','3.0.21'),
(114,17,'synology','diskstation_manager','7.2.2'),
(115,18,'microsoft','windows_server_2019','1809'),
(116,18,'teamviewer','teamviewer','15.59'),
(118,20,'hp','laserjet_pro_m404n_firmware','002.2310A'),
(119,21,'hp','laserjet_pro_m404n_firmware','002.2310A'),
(120,4,'guillaume','test gabriel.exe','1.0.1');
/*!40000 ALTER TABLE `logiciels` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `recherches`
--

DROP TABLE IF EXISTS `recherches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `recherches` (
  `editeur` varchar(60) NOT NULL,
  `produit` varchar(80) NOT NULL,
  `faite_le` datetime NOT NULL,
  `resultats` int(11) NOT NULL,
  PRIMARY KEY (`editeur`,`produit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recherches`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `recherches` WRITE;
/*!40000 ALTER TABLE `recherches` DISABLE KEYS */;
INSERT INTO `recherches` VALUES
('7-zip','7-zip','2026-12-04 13:41:49',10),
('adobe','acrobat_reader_dc','2026-12-04 13:41:53',10),
('autodesk','autocad','2026-12-04 13:42:45',10),
('fortinet','forticlient','2026-12-04 13:41:56',10),
('google','chrome','2026-12-04 13:42:42',10),
('guillaume','test gabriel.exe','2026-12-04 13:42:48',0),
('hp','laserjet_pro_m404n_firmware','2026-12-04 13:43:11',0),
('keepass','keepass','2026-12-04 13:42:00',10),
('microsoft','365_apps','2026-12-04 13:42:04',10),
('microsoft','windows_11','2026-12-04 13:42:24',10),
('microsoft','windows_server_2019','2026-12-04 13:43:10',10),
('mozilla','firefox','2026-12-04 13:42:30',10),
('synology','diskstation_manager','2026-12-04 13:43:01',10),
('teamviewer','teamviewer','2026-12-04 13:42:58',10),
('videolan','vlc_media_player','2026-12-04 13:42:49',10),
('zoom','zoom','2026-12-04 13:42:32',10);
/*!40000 ALTER TABLE `recherches` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `vulnerabilites`
--

DROP TABLE IF EXISTS `vulnerabilites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `vulnerabilites` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `editeur` varchar(60) NOT NULL,
  `produit` varchar(80) NOT NULL,
  `cve` varchar(30) NOT NULL,
  `titre` varchar(255) NOT NULL,
  `score_cvss` decimal(3,1) DEFAULT NULL,
  `gravite` enum('critique','haute','moyenne','basse','inconnue') NOT NULL,
  `publiee_le` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `editeur` (`editeur`,`produit`,`cve`)
) ENGINE=InnoDB AUTO_INCREMENT=141 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vulnerabilites`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `vulnerabilites` WRITE;
/*!40000 ALTER TABLE `vulnerabilites` DISABLE KEYS */;
INSERT INTO `vulnerabilites` VALUES
(1,'7-zip','7-zip','CVE-2026-130067','7-Zip File Manager before 26.03 fails to detect archive entry names padded with Unicode space characters, allowing attackers to bypass the deceptive file name warning in CPanel::IsVirus_Message. Attackers can craft archive entries like a PDF name follo...',8.5,'haute','2026-11-16'),
(2,'7-zip','7-zip','CVE-2026-125742','7-Zip before 26.06 contains a heap out-of-bounds write vulnerability in the LZX decoder that lets attackers corrupt memory when a continuation CAB volume declares a smaller window. Attackers can entice victims to extract crafted multi-volume CAB archiv...',8.5,'haute','2026-11-10'),
(3,'7-zip','7-zip','CVE-2026-104086','7-Zip before 26.03 contains an uninitialized memory disclosure vulnerability in the SquashFS v4 archive handler (SquashfsHandler.cpp) that allows attackers to leak heap memory by crafting a malicious archive where the superblock’s no_ids field is set s...',6.8,'moyenne','2026-10-14'),
(4,'7-zip','7-zip','CVE-2026-14266','CVE-2026-14266',NULL,'inconnue','2026-07-29'),
(8,'7-zip','7-zip','CVE-2025-11001','CVE-2025-11001',NULL,'inconnue','2025-11-19'),
(9,'7-zip','7-zip','CVE-2026-58052','CVE-2026-58052',NULL,'inconnue','2026-06-28'),
(11,'adobe','acrobat_reader_dc','CVE-2026-34626','CVE-2026-34626',NULL,'inconnue','2026-04-14'),
(12,'adobe','acrobat_reader_dc','CVE-2026-34621','CVE-2026-34621',NULL,'inconnue','2026-04-11'),
(13,'adobe','acrobat_reader_dc','CVE-2026-34622','CVE-2026-34622',NULL,'inconnue','2026-04-14'),
(14,'adobe','acrobat_reader_dc','CVE-2026-47965','CVE-2026-47965',NULL,'inconnue','2026-06-12'),
(15,'adobe','acrobat_reader_dc','CVE-2026-48373','CVE-2026-48373',NULL,'inconnue','2026-07-17'),
(16,'adobe','acrobat_reader_dc','CVE-2020-9711','CVE-2020-9711',NULL,'inconnue','2026-06-23'),
(17,'adobe','acrobat_reader_dc','CVE-2020-9713','CVE-2020-9713',NULL,'inconnue','2026-06-23'),
(18,'adobe','acrobat_reader_dc','CVE-2020-9695','CVE-2020-9695',NULL,'inconnue','2026-06-23'),
(19,'adobe','acrobat_reader_dc','CVE-2025-64785','CVE-2025-64785',NULL,'inconnue','2025-12-09'),
(20,'adobe','acrobat_reader_dc','CVE-2025-64786','CVE-2025-64786',NULL,'inconnue','2025-12-09'),
(21,'fortinet','forticlient','CVE-2026-44278','CVE-2026-44278',NULL,'inconnue','2026-05-12'),
(22,'fortinet','forticlient','CVE-2026-70465','CVE-2026-70465',NULL,'inconnue','2026-08-12'),
(23,'fortinet','forticlient','CVE-2025-46373','CVE-2025-46373',NULL,'inconnue','2025-11-18'),
(24,'fortinet','forticlient','CVE-2025-54660','CVE-2025-54660',NULL,'inconnue','2025-11-18'),
(25,'fortinet','forticlient','CVE-2025-47761','CVE-2025-47761',NULL,'inconnue','2025-11-18'),
(26,'fortinet','forticlient','CVE-2020-9290','CVE-2020-9290',NULL,'inconnue','2020-03-15'),
(27,'fortinet','forticlient','CVE-2019-5589','CVE-2019-5589',NULL,'inconnue','2019-05-28'),
(28,'fortinet','forticlient','CVE-2025-31365','CVE-2025-31365',NULL,'inconnue','2025-10-14'),
(29,'fortinet','forticlient','CVE-2025-46774','CVE-2025-46774',NULL,'inconnue','2025-10-14'),
(30,'fortinet','forticlient','CVE-2025-57716','CVE-2025-57716',NULL,'inconnue','2025-10-14'),
(31,'keepass','keepass','CVE-2026-86776','KeePass versions 2.35 through 2.61.1 fail to validate KDBX header field sizes before memory allocation in the ReadHeaderField function. Attackers can craft a malicious KDBX file declaring excessive header field lengths to trigger allocation of gigabyte...',3.3,'basse','2026-09-09'),
(32,'keepass','keepass','CVE-2023-32784','CVE-2023-32784',NULL,'inconnue','2023-05-15'),
(35,'keepass','keepass','CVE-2023-24055','CVE-2023-24055',NULL,'inconnue','2023-01-22'),
(36,'keepass','keepass','CVE-2022-0725','CVE-2022-0725',NULL,'inconnue','2022-03-10'),
(37,'keepass','keepass','CVE-2019-20184','CVE-2019-20184',NULL,'inconnue','2020-01-09'),
(38,'keepass','keepass','CVE-2017-1000066','CVE-2017-1000066',NULL,'inconnue','2017-07-17'),
(39,'keepass','keepass','CVE-2016-5119','CVE-2016-5119',NULL,'inconnue','2017-01-23'),
(40,'keepass','keepass','CVE-2010-5200','CVE-2010-5200',NULL,'inconnue','2012-09-06'),
(41,'microsoft','365_apps','CVE-2026-81955','CVE-2026-81955',NULL,'inconnue','2026-09-08'),
(42,'microsoft','365_apps','CVE-2026-120787','CVE-2026-120787',NULL,'inconnue','2026-11-23'),
(43,'microsoft','365_apps','CVE-2026-112732','CVE-2026-112732',NULL,'inconnue','2026-11-24'),
(44,'microsoft','365_apps','CVE-2026-40421','CVE-2026-40421',NULL,'inconnue','2026-05-12'),
(45,'microsoft','365_apps','CVE-2026-40420','CVE-2026-40420',NULL,'inconnue','2026-05-12'),
(46,'microsoft','365_apps','CVE-2026-40418','CVE-2026-40418',NULL,'inconnue','2026-05-12'),
(47,'microsoft','365_apps','CVE-2026-40367','CVE-2026-40367',NULL,'inconnue','2026-05-12'),
(48,'microsoft','365_apps','CVE-2026-40366','CVE-2026-40366',NULL,'inconnue','2026-05-12'),
(49,'microsoft','365_apps','CVE-2026-40362','CVE-2026-40362',NULL,'inconnue','2026-05-12'),
(50,'microsoft','365_apps','CVE-2026-40358','CVE-2026-40358',NULL,'inconnue','2026-05-12'),
(51,'microsoft','windows_11','CVE-2022-35768','CVE-2022-35768',NULL,'inconnue','2022-08-09'),
(52,'microsoft','windows_11','CVE-2022-34718','CVE-2022-34718',NULL,'inconnue','2022-09-13'),
(53,'microsoft','windows_11','CVE-2022-34707','CVE-2022-34707',NULL,'inconnue','2022-08-09'),
(54,'microsoft','windows_11','CVE-2022-30164','CVE-2022-30164',NULL,'inconnue','2022-06-15'),
(55,'microsoft','windows_11','CVE-2022-26931','CVE-2022-26931',NULL,'inconnue','2022-05-10'),
(56,'microsoft','windows_11','CVE-2022-24545','CVE-2022-24545',NULL,'inconnue','2022-04-15'),
(57,'microsoft','windows_11','CVE-2022-24486','CVE-2022-24486',NULL,'inconnue','2022-04-15'),
(58,'microsoft','windows_11','CVE-2021-43226','CVE-2021-43226',NULL,'inconnue','2021-12-15'),
(59,'microsoft','windows_11','CVE-2021-42285','CVE-2021-42285',NULL,'inconnue','2021-11-10'),
(60,'microsoft','windows_11','CVE-2021-42284','CVE-2021-42284',NULL,'inconnue','2021-11-10'),
(61,'mozilla','firefox','CVE-2026-135613','Mitigation bypass in the WebExtensions component. This vulnerability was fixed in Firefox ESR 153.8 and Thunderbird 153.8.',8.8,'haute','2026-11-24'),
(62,'mozilla','firefox','CVE-2026-135612','Privilege escalation in the Messaging System component. This vulnerability was fixed in Firefox ESR 153.8 and Thunderbird 153.8.',8.8,'haute','2026-11-24'),
(63,'mozilla','firefox','CVE-2026-135611','Privilege escalation in the Internationalization component. This vulnerability was fixed in Firefox ESR 153.8 and Thunderbird 153.8.',8.8,'haute','2026-11-24'),
(64,'mozilla','firefox','CVE-2026-135610','Invalid pointer in the Audio/Video: Playback component. This vulnerability was fixed in Firefox ESR 153.8 and Thunderbird 153.8.',7.1,'haute','2026-11-24'),
(65,'mozilla','firefox','CVE-2026-135609','Frame poisoning in the DOM: Core & HTML component. This vulnerability was fixed in Firefox 161, Firefox ESR 153.8, Thunderbird 161, and Thunderbird 153.8.',8.2,'haute','2026-11-24'),
(66,'mozilla','firefox','CVE-2026-135608','Frame poisoning in the Layout component. This vulnerability was fixed in Firefox 161, Firefox ESR 153.8, Thunderbird 161, and Thunderbird 153.8.',6.5,'moyenne','2026-11-24'),
(67,'mozilla','firefox','CVE-2026-135607','Other issue in the Graphics: WebGPU component. This vulnerability was fixed in Firefox 161 and Thunderbird 161.',6.5,'moyenne','2026-11-24'),
(68,'mozilla','firefox','CVE-2026-135606','Cryptographic issue in the Security: PSM component. This vulnerability was fixed in Firefox 161, Firefox ESR 153.8, Thunderbird 161, and Thunderbird 153.8.',6.5,'moyenne','2026-11-24'),
(69,'mozilla','firefox','CVE-2026-135605','Mitigation bypass in the Enterprise Policies component. This vulnerability was fixed in Firefox 161, Firefox ESR 153.8, Thunderbird 161, and Thunderbird 153.8.',6.5,'moyenne','2026-11-24'),
(70,'mozilla','firefox','CVE-2026-135604','Spoofing issue in the Site Identity component. This vulnerability was fixed in Firefox 161, Firefox ESR 153.8, Thunderbird 161, and Thunderbird 153.8.',5.4,'moyenne','2026-11-24'),
(71,'zoom','zoom','CVE-2023-49646','CVE-2023-49646',NULL,'inconnue','2023-12-13'),
(72,'zoom','zoom','CVE-2023-39214','CVE-2023-39214',NULL,'inconnue','2023-08-08'),
(73,'zoom','zoom','CVE-2025-49464','CVE-2025-49464',NULL,'inconnue','2025-07-10'),
(74,'zoom','zoom','CVE-2025-49463','CVE-2025-49463',NULL,'inconnue','2025-07-10'),
(75,'zoom','zoom','CVE-2025-49462','CVE-2025-49462',NULL,'inconnue','2025-07-10'),
(76,'zoom','zoom','CVE-2025-46789','CVE-2025-46789',NULL,'inconnue','2025-07-10'),
(77,'zoom','zoom','CVE-2024-27247','CVE-2024-27247',NULL,'inconnue','2024-04-09'),
(78,'zoom','zoom','CVE-2024-27242','CVE-2024-27242',NULL,'inconnue','2024-04-09'),
(79,'zoom','zoom','CVE-2024-24699','CVE-2024-24699',NULL,'inconnue','2024-02-14'),
(80,'zoom','zoom','CVE-2024-24698','CVE-2024-24698',NULL,'inconnue','2024-02-14'),
(81,'google','chrome','CVE-2026-121253','CVE-2026-121253',NULL,'inconnue','2026-11-03'),
(82,'google','chrome','CVE-2026-134401','Improper input validation in Variations in Google Chrome prior to 158.0.8127.88 allowed a remote attacker to potentially execute arbitrary code outside the sandbox via a crafted HTML page. (Chromium security severity: Critical)',9.6,'critique','2026-11-24'),
(83,'google','chrome','CVE-2026-130904','CVE-2026-130904',NULL,'inconnue','2026-11-17'),
(84,'google','chrome','CVE-2026-130905','CVE-2026-130905',NULL,'inconnue','2026-11-17'),
(85,'google','chrome','CVE-2026-130926','CVE-2026-130926',NULL,'inconnue','2026-11-17'),
(86,'google','chrome','CVE-2026-130927','CVE-2026-130927',NULL,'inconnue','2026-11-17'),
(87,'google','chrome','CVE-2026-130928','CVE-2026-130928',NULL,'inconnue','2026-11-17'),
(88,'google','chrome','CVE-2026-130906','CVE-2026-130906',NULL,'inconnue','2026-11-17'),
(91,'autodesk','autocad','CVE-2026-93299','A maliciously crafted DWG file, when parsed through Autodesk AutoCAD or processed by the installed DWG thumbnail handler, can force an Out-of-Bounds Write vulnerability resulting in heap corruption. A malicious actor can leverage this vulnerability to ...',7.8,'haute','2026-11-17'),
(92,'autodesk','autocad','CVE-2026-93298','A maliciously crafted DXF file containing crafted VBA project data, when parsed through Autodesk AutoCAD, can force an Out-of-Bounds Read vulnerability. A malicious actor can leverage this vulnerability to read sensitive data from process memory.',5.5,'moyenne','2026-11-17'),
(93,'autodesk','autocad','CVE-2026-93297','A maliciously crafted DWG or DXF file containing a crafted field format string, when parsed through Autodesk AutoCAD, can force an Out-of-Bounds Read vulnerability. A malicious actor can leverage this vulnerability to read sensitive data from process m...',5.5,'moyenne','2026-11-17'),
(94,'autodesk','autocad','CVE-2026-85648','A maliciously crafted DDS file, when parsed through Autodesk AutoCAD, can force a Heap-Based Buffer Overflow vulnerability. A malicious actor can leverage this vulnerability to cause a crash or execute arbitrary code in the context of the current process.',7.8,'haute','2026-11-17'),
(95,'autodesk','autocad','CVE-2026-85647','A maliciously crafted DWG file containing a malformed embedded image, when parsed through Autodesk AutoCAD, can force a Heap-Based Buffer Overflow vulnerability. A malicious actor can leverage this vulnerability to cause a crash or execute arbitrary co...',7.8,'haute','2026-11-17'),
(96,'autodesk','autocad','CVE-2026-85646','A maliciously crafted DWF file, when parsed through Autodesk AutoCAD, can force a Heap-Based Buffer Overflow vulnerability. A malicious actor can leverage this vulnerability to cause a crash or execute arbitrary code in the context of the current process.',7.8,'haute','2026-11-17'),
(97,'autodesk','autocad','CVE-2026-84855','A maliciously crafted DGN file, when parsed through Autodesk AutoCAD, can force a Heap-Based Buffer Overflow vulnerability. A malicious actor can leverage this vulnerability to cause a crash or execute arbitrary code in the context of the current process.',7.8,'haute','2026-11-17'),
(98,'autodesk','autocad','CVE-2026-77944','A maliciously crafted DXF file containing a scene-background object with an attacker-controlled network path, when parsed through Autodesk AutoCAD, can force an Information Disclosure vulnerability. A malicious actor can leverage this vulnerability to ...',3.3,'basse','2026-11-17'),
(99,'autodesk','autocad','CVE-2026-77943','A maliciously crafted DXF file, when parsed through Autodesk AutoCAD, can force an Out-of-Bounds Write vulnerability. A malicious actor can leverage this vulnerability to cause a crash or execute arbitrary code in the context of the current process.',7.8,'haute','2026-11-17'),
(100,'autodesk','autocad','CVE-2026-77942','A maliciously crafted IES file, when parsed through Autodesk AutoCAD, can force an Out-of-Bounds Write vulnerability. A malicious actor can leverage this vulnerability to cause a crash or execute arbitrary code in the context of the current process.',7.8,'haute','2026-11-17'),
(101,'videolan','vlc_media_player','CVE-2019-5439','CVE-2019-5439',NULL,'inconnue','2019-06-13'),
(102,'videolan','vlc_media_player','CVE-2019-14970','CVE-2019-14970',NULL,'inconnue','2019-08-29'),
(103,'videolan','vlc_media_player','CVE-2019-14778','CVE-2019-14778',NULL,'inconnue','2019-08-29'),
(104,'videolan','vlc_media_player','CVE-2019-14777','CVE-2019-14777',NULL,'inconnue','2019-08-29'),
(105,'videolan','vlc_media_player','CVE-2019-14776','CVE-2019-14776',NULL,'inconnue','2019-08-29'),
(106,'videolan','vlc_media_player','CVE-2019-14535','CVE-2019-14535',NULL,'inconnue','2019-08-29'),
(107,'videolan','vlc_media_player','CVE-2019-14534','CVE-2019-14534',NULL,'inconnue','2019-08-29'),
(108,'videolan','vlc_media_player','CVE-2019-14533','CVE-2019-14533',NULL,'inconnue','2019-08-29'),
(109,'videolan','vlc_media_player','CVE-2019-14498','CVE-2019-14498',NULL,'inconnue','2019-08-29'),
(110,'videolan','vlc_media_player','CVE-2019-14438','CVE-2019-14438',NULL,'inconnue','2019-08-29'),
(111,'teamviewer','teamviewer','CVE-2024-6053','CVE-2024-6053',NULL,'inconnue','2024-08-28'),
(112,'teamviewer','teamviewer','CVE-2022-23242','CVE-2022-23242',NULL,'inconnue','2022-03-23'),
(113,'teamviewer','teamviewer','CVE-2021-35005','CVE-2021-35005',NULL,'inconnue','2022-01-24'),
(114,'teamviewer','teamviewer','CVE-2021-34859','CVE-2021-34859',NULL,'inconnue','2021-10-25'),
(115,'teamviewer','teamviewer','CVE-2021-34858','CVE-2021-34858',NULL,'inconnue','2022-01-13'),
(116,'teamviewer','teamviewer','CVE-2021-34803','CVE-2021-34803',NULL,'inconnue','2021-06-16'),
(117,'teamviewer','teamviewer','CVE-2020-13699','CVE-2020-13699',NULL,'inconnue','2020-07-29'),
(118,'teamviewer','teamviewer','CVE-2019-19362','CVE-2019-19362',NULL,'inconnue','2019-12-02'),
(119,'teamviewer','teamviewer','CVE-2019-18988','CVE-2019-18988',NULL,'inconnue','2020-02-07'),
(120,'teamviewer','teamviewer','CVE-2019-18251','CVE-2019-18251',NULL,'inconnue','2019-11-26'),
(121,'synology','diskstation_manager','CVE-2024-10441','CVE-2024-10441',NULL,'inconnue','2025-03-19'),
(122,'synology','diskstation_manager','CVE-2025-13392','CVE-2025-13392',NULL,'inconnue','2026-05-27'),
(123,'synology','diskstation_manager','CVE-2024-5401','CVE-2024-5401',NULL,'inconnue','2025-12-04'),
(124,'synology','diskstation_manager','CVE-2024-45538','CVE-2024-45538',NULL,'inconnue','2025-12-04'),
(125,'synology','diskstation_manager','CVE-2024-45539','CVE-2024-45539',NULL,'inconnue','2025-12-04'),
(126,'synology','diskstation_manager','CVE-2025-1021','CVE-2025-1021',NULL,'inconnue','2025-04-23'),
(127,'synology','diskstation_manager','CVE-2024-50629','CVE-2024-50629',NULL,'inconnue','2025-03-19'),
(128,'synology','diskstation_manager','CVE-2024-10445','CVE-2024-10445',NULL,'inconnue','2025-03-19'),
(129,'synology','diskstation_manager','CVE-2024-10444','CVE-2024-10444',NULL,'inconnue','2025-03-19'),
(130,'synology','diskstation_manager','CVE-2024-0854','CVE-2024-0854',NULL,'inconnue','2024-01-24'),
(131,'microsoft','windows_server_2019','CVE-2026-119883','CVE-2026-119883',NULL,'inconnue','2026-11-10'),
(132,'microsoft','windows_server_2019','CVE-2026-113847','CVE-2026-113847',NULL,'inconnue','2026-11-10'),
(133,'microsoft','windows_server_2019','CVE-2026-113848','CVE-2026-113848',NULL,'inconnue','2026-11-10'),
(134,'microsoft','windows_server_2019','CVE-2026-119858','CVE-2026-119858',NULL,'inconnue','2026-11-10'),
(135,'microsoft','windows_server_2019','CVE-2026-118124','CVE-2026-118124',NULL,'inconnue','2026-11-10'),
(136,'microsoft','windows_server_2019','CVE-2026-121670','CVE-2026-121670',NULL,'inconnue','2026-11-10'),
(137,'microsoft','windows_server_2019','CVE-2026-118125','CVE-2026-118125',NULL,'inconnue','2026-11-10'),
(138,'microsoft','windows_server_2019','CVE-2026-121673','CVE-2026-121673',NULL,'inconnue','2026-11-10'),
(139,'microsoft','windows_server_2019','CVE-2026-122166','CVE-2026-122166',NULL,'inconnue','2026-11-10'),
(140,'microsoft','windows_server_2019','CVE-2026-122179','CVE-2026-122179',NULL,'inconnue','2026-11-10');
/*!40000 ALTER TABLE `vulnerabilites` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed
