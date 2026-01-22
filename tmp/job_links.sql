/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.11-MariaDB, for debian-linux-gnu (aarch64)
--
-- Host: localhost    Database: job_links
-- ------------------------------------------------------
-- Server version	10.11.11-MariaDB-0+deb12u1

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
-- Table structure for table `clientes`
--

DROP TABLE IF EXISTS `clientes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `clientes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `api_ip` varchar(100) DEFAULT NULL,
  `api_usuario` varchar(50) DEFAULT NULL,
  `api_senha` varchar(50) DEFAULT NULL,
  `api_porta` int(11) DEFAULT 8728,
  `tipo` enum('admin','comum') DEFAULT 'comum',
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clientes`
--

LOCK TABLES `clientes` WRITE;
/*!40000 ALTER TABLE `clientes` DISABLE KEYS */;
INSERT INTO `clientes` VALUES
(4,'JobBox Admin','jobbox','421d7ac0cfb0dcbe3056a07e7358fe462345a10514e61ae1e4865e6f5ea473a8',NULL,NULL,NULL,8728,'admin',1),
(46,'Carlos','carlos','41b20732cf29cc624df0e4bb2ec95436c19c19fd5954520cbd84df1608da1a69',NULL,NULL,NULL,8728,'admin',1),
(52,'Fabrício','fabricio','421d7ac0cfb0dcbe3056a07e7358fe462345a10514e61ae1e4865e6f5ea473a8',NULL,NULL,NULL,8728,'admin',1),
(56,'Homecola','homecola','789ad1f5218fd2cf8a30d86be2cf5b80c9ee528b2f15074ab24d479179176010',NULL,NULL,NULL,8728,'comum',1),
(57,'Jobbox It','jobboxit','421d7ac0cfb0dcbe3056a07e7358fe462345a10514e61ae1e4865e6f5ea473a8',NULL,NULL,NULL,8728,'comum',1);
/*!40000 ALTER TABLE `clientes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cronograma_detalhado`
--

DROP TABLE IF EXISTS `cronograma_detalhado`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cronograma_detalhado` (
  `id` int(11) NOT NULL,
  `etapa1_1` tinyint(4) DEFAULT 0,
  `etapa1_2` tinyint(4) DEFAULT 0,
  `etapa1_3` tinyint(4) DEFAULT 0,
  `etapa1_4` tinyint(4) DEFAULT 0,
  `etapa1_5` tinyint(4) DEFAULT 0,
  `etapa1_6` tinyint(4) DEFAULT 0,
  `etapa2_1` tinyint(4) DEFAULT 0,
  `etapa2_2` tinyint(4) DEFAULT 0,
  `etapa2_3` tinyint(4) DEFAULT 0,
  `etapa2_4` tinyint(4) DEFAULT 0,
  `etapa2_5` tinyint(4) DEFAULT 0,
  `etapa2_6` tinyint(4) DEFAULT 0,
  `etapa3_1` tinyint(4) DEFAULT 0,
  `etapa3_2` tinyint(4) DEFAULT 0,
  `etapa3_3` tinyint(4) DEFAULT 0,
  `etapa3_4` tinyint(4) DEFAULT 0,
  `etapa3_5` tinyint(4) DEFAULT 0,
  `etapa3_6` tinyint(4) DEFAULT 0,
  `etapa4_1` tinyint(4) DEFAULT 0,
  `etapa4_2` tinyint(4) DEFAULT 0,
  `etapa4_3` tinyint(4) DEFAULT 0,
  `etapa4_4` tinyint(4) DEFAULT 0,
  `etapa4_5` tinyint(4) DEFAULT 0,
  `etapa4_6` tinyint(4) DEFAULT 0,
  `etapa5_1` tinyint(4) DEFAULT 0,
  `etapa5_2` tinyint(4) DEFAULT 0,
  `etapa5_3` tinyint(4) DEFAULT 0,
  `etapa5_4` tinyint(4) DEFAULT 0,
  `etapa5_5` tinyint(4) DEFAULT 0,
  `etapa5_6` tinyint(4) DEFAULT 0,
  `etapa6_1` tinyint(4) DEFAULT 0,
  `etapa6_2` tinyint(4) DEFAULT 0,
  `etapa6_3` tinyint(4) DEFAULT 0,
  `etapa6_4` tinyint(4) DEFAULT 0,
  `etapa6_5` tinyint(4) DEFAULT 0,
  `etapa6_6` tinyint(4) DEFAULT 0,
  `etapa7_1` tinyint(4) DEFAULT 0,
  `etapa7_2` tinyint(4) DEFAULT 0,
  `etapa7_3` tinyint(4) DEFAULT 0,
  `etapa7_4` tinyint(4) DEFAULT 0,
  `etapa7_5` tinyint(4) DEFAULT 0,
  `etapa7_6` tinyint(4) DEFAULT 0,
  `etapa8_1` tinyint(4) DEFAULT 0,
  `etapa8_2` tinyint(4) DEFAULT 0,
  `etapa8_3` tinyint(4) DEFAULT 0,
  `etapa8_4` tinyint(4) DEFAULT 0,
  `etapa8_5` tinyint(4) DEFAULT 0,
  `etapa8_6` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cronograma_detalhado`
--

LOCK TABLES `cronograma_detalhado` WRITE;
/*!40000 ALTER TABLE `cronograma_detalhado` DISABLE KEYS */;
INSERT INTO `cronograma_detalhado` VALUES
(1,1,1,1,1,1,0,1,1,1,1,1,1,1,1,1,1,1,0,1,0,0,0,0,0,0,0,0,0,0,0,0,1,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0);
/*!40000 ALTER TABLE `cronograma_detalhado` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `eventos`
--

DROP TABLE IF EXISTS `eventos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `eventos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sala_id` int(11) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `email_contato` varchar(255) DEFAULT NULL,
  `descricao_evento` text DEFAULT NULL,
  `cliente_id` int(11) NOT NULL,
  `inicio` datetime NOT NULL,
  `fim` datetime NOT NULL,
  `criado_em` timestamp NULL DEFAULT current_timestamp(),
  `status` varchar(50) DEFAULT 'agendado',
  PRIMARY KEY (`id`),
  KEY `sala_id` (`sala_id`),
  CONSTRAINT `eventos_ibfk_1` FOREIGN KEY (`sala_id`) REFERENCES `salas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=104 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `eventos`
--

LOCK TABLES `eventos` WRITE;
/*!40000 ALTER TABLE `eventos` DISABLE KEYS */;
INSERT INTO `eventos` VALUES
(52,1,'teste','fabriciocola84@gmail.com','',56,'2025-04-26 21:42:00','2025-04-26 22:12:00','2025-04-27 00:32:52','concluido'),
(54,2,'teste','fabriciocola84@gmail.com','',57,'2025-04-26 22:06:00','2025-04-26 22:36:00','2025-04-27 01:06:17','concluido');
/*!40000 ALTER TABLE `eventos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `logs_acoes`
--

DROP TABLE IF EXISTS `logs_acoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `logs_acoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `evento_id` int(11) NOT NULL,
  `acao` varchar(50) NOT NULL,
  `resultado` text DEFAULT NULL,
  `executado_em` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `evento_id` (`evento_id`),
  CONSTRAINT `logs_acoes_ibfk_1` FOREIGN KEY (`evento_id`) REFERENCES `eventos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs_acoes`
--

LOCK TABLES `logs_acoes` WRITE;
/*!40000 ALTER TABLE `logs_acoes` DISABLE KEYS */;
/*!40000 ALTER TABLE `logs_acoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissoes_cliente`
--

DROP TABLE IF EXISTS `permissoes_cliente`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissoes_cliente` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `acao` varchar(100) NOT NULL,
  `requer_confirmacao` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cliente_id` (`cliente_id`,`acao`),
  CONSTRAINT `permissoes_cliente_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissoes_cliente`
--

LOCK TABLES `permissoes_cliente` WRITE;
/*!40000 ALTER TABLE `permissoes_cliente` DISABLE KEYS */;
INSERT INTO `permissoes_cliente` VALUES
(37,56,'agenda_links',1),
(38,56,'projecao_com_token',0),
(39,57,'agenda_links',1),
(40,57,'projecao_com_token',0);
/*!40000 ALTER TABLE `permissoes_cliente` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `portas_routerboards`
--

DROP TABLE IF EXISTS `portas_routerboards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `portas_routerboards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `rb_id` int(11) NOT NULL,
  `nome` varchar(50) NOT NULL,
  `default_port_name` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rb_id` (`rb_id`),
  CONSTRAINT `portas_routerboards_ibfk_1` FOREIGN KEY (`rb_id`) REFERENCES `routerboards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `portas_routerboards`
--

LOCK TABLES `portas_routerboards` WRITE;
/*!40000 ALTER TABLE `portas_routerboards` DISABLE KEYS */;
INSERT INTO `portas_routerboards` VALUES
(1,1,'ether2 - ACCESS POINT','ether2'),
(2,1,'ether3 - SALA HOME','ether3'),
(3,1,'ether4 - POE SWITCH CFTV','ether4'),
(4,1,'ether5 - DVR','ether5'),
(5,2,'ether2 - WI-FI','ether2'),
(6,2,'ether3 - ZABBIX','ether3'),
(7,2,'ether4 - LAN','ether4'),
(8,2,'ether5','ether5'),
(9,2,'ether6','ether6'),
(10,2,'ether7 - SALA1','ether7'),
(11,2,'ether8 - SALA 2','ether8'),
(12,2,'ether9 - SALA 3','ether9'),
(13,2,'ether10 - IMPRESSORA','ether10'),
(14,2,'sfp1','sfp1');
/*!40000 ALTER TABLE `portas_routerboards` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rbs`
--

DROP TABLE IF EXISTS `rbs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rbs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) DEFAULT NULL,
  `nome` varchar(100) DEFAULT NULL,
  `ip` varchar(100) DEFAULT NULL,
  `usuario` varchar(100) DEFAULT NULL,
  `senha` varchar(100) DEFAULT NULL,
  `porta` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  CONSTRAINT `rbs_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rbs`
--

LOCK TABLES `rbs` WRITE;
/*!40000 ALTER TABLE `rbs` DISABLE KEYS */;
/*!40000 ALTER TABLE `rbs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `routerboards`
--

DROP TABLE IF EXISTS `routerboards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `routerboards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) DEFAULT NULL,
  `nome` varchar(100) DEFAULT NULL,
  `ip` varchar(100) NOT NULL,
  `usuario` varchar(100) NOT NULL,
  `senha` varchar(100) NOT NULL,
  `porta` int(11) DEFAULT 8728,
  `observacoes` text DEFAULT NULL,
  `criado_em` timestamp NULL DEFAULT current_timestamp(),
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  CONSTRAINT `routerboards_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `routerboards`
--

LOCK TABLES `routerboards` WRITE;
/*!40000 ALTER TABLE `routerboards` DISABLE KEYS */;
INSERT INTO `routerboards` VALUES
(1,56,NULL,'192.168.55.1','admin','Job@2023',8775,NULL,'2025-04-26 04:31:30',1),
(2,57,NULL,'192.1.15.254','admin','Job@2023',8772,NULL,'2025-04-26 04:34:35',1);
/*!40000 ALTER TABLE `routerboards` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `salas`
--

DROP TABLE IF EXISTS `salas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `salas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `porta_mikrotik` varchar(50) DEFAULT NULL,
  `rb_id` int(11) DEFAULT NULL,
  `routerboard_id` int(11) DEFAULT NULL,
  `tem_link` tinyint(1) DEFAULT 0,
  `tem_projecao` tinyint(1) DEFAULT 0,
  `tem_sinalizacao` tinyint(1) DEFAULT 0,
  `status_porta` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `rb_id` (`rb_id`),
  CONSTRAINT `salas_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `salas_ibfk_2` FOREIGN KEY (`rb_id`) REFERENCES `rbs` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `salas`
--

LOCK TABLES `salas` WRITE;
/*!40000 ALTER TABLE `salas` DISABLE KEYS */;
INSERT INTO `salas` VALUES
(1,56,'Casa','ether3 - SALA HOME',NULL,1,1,0,0,'inativo'),
(2,57,'Sala1','ether7 - SALA1',NULL,2,1,0,0,'inativo'),
(3,57,'Sala2','ether8 - SALA 2',NULL,2,1,0,0,'inativo'),
(4,57,'Sala3','ether9 - SALA 3',NULL,2,0,0,0,'inativo');
/*!40000 ALTER TABLE `salas` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-04-28  4:31:44
