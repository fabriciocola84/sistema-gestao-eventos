/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.11-MariaDB, for debian-linux-gnu (aarch64)
--
-- Host: localhost    Database: job_links_teste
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
-- Table structure for table `chamados`
--

DROP TABLE IF EXISTS `chamados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `chamados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `descricao` text NOT NULL,
  `status` enum('aberto','em andamento','resolvido') DEFAULT 'aberto',
  `criado_em` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  CONSTRAINT `chamados_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chamados`
--

LOCK TABLES `chamados` WRITE;
/*!40000 ALTER TABLE `chamados` DISABLE KEYS */;
INSERT INTO `chamados` VALUES
(1,116,'Desassociação de portas da RB','Ao Dessassociar uma porta da RB De uma sala, não está sendo atualizado.','aberto','2025-05-11 18:51:43','2025-05-11 21:31:19'),
(3,4,'Desassociação de portas da RB','Ao Dessassociar uma porta da RB De uma sala, não está sendo atualizado.','aberto','2025-05-11 20:41:43','2025-05-11 20:44:20'),
(6,116,'Layout do Menu lateral','padronizar o layout do menu lateral. \r\ncada vez que clica fica de um jeito.','aberto','2025-05-12 00:28:36','2025-05-12 00:28:36'),
(7,116,'relatórios','atualizar relatórios para que venha com os valores de acordo com a seleção.','resolvido','2025-05-12 00:29:16','2025-05-12 02:44:00'),
(8,116,'Alteração de cadastro.','Reestruturar página de cadastro para que se possa alterar qualquer informação de cadastro.\r\nSalas, valores, tipos de cobrança','aberto','2025-05-12 02:45:52','2025-05-12 02:45:52'),
(9,116,'Dashboard','Revisar informações da Dashbard\r\ninserir botão \"ativar agora\"para cada sala de eventos. \r\nao clicar nesse botão, abrir modal do calendário já com a sala selecionada para que seja feita ativação o mais rápido possível.','aberto','2025-05-12 02:48:23','2025-05-12 02:48:23'),
(10,116,'informações dashboard','revisar informações da Dashboard..','aberto','2025-05-12 02:49:17','2025-05-12 02:49:17'),
(11,117,'Dashboard','trazer status dos schadulers on e off e queues, e foram criados corretamente.. ou se houve erro de conexão','aberto','2025-05-12 02:51:08','2025-05-12 02:51:08'),
(12,117,'envio de schedulers on e off','criar rotina caso RB esteja Offline para tentar enviar os schedulers novamente e informar erros por telegram.','aberto','2025-05-12 02:52:24','2025-05-12 02:52:24'),
(13,116,'envio de schedulers on e off','criar rotina caso RB esteja Offline para tentar enviar os schedulers novamente e informar erros por telegram.','aberto','2025-05-12 02:52:47','2025-05-12 02:52:47'),
(14,116,'remover chamado da seleção de usuarios','Chamados são somente para admins.. mas todos os admins podem ver e criar no mesmo ambiente.','aberto','2025-05-12 02:54:03','2025-05-12 02:54:03'),
(15,116,'atualizar cronograma.','Atualizar tela de cronograma, inserir novos objetivos e desenvolvimentos incrementados.','aberto','2025-05-12 02:56:09','2025-05-12 02:56:09'),
(16,116,'backup','verificar processo de backup, login de banco de dados.','aberto','2025-05-12 02:57:44','2025-05-12 02:57:44'),
(17,116,'Seleção de prioridade no chamado','inserir seletor de prioridades para página de chamados','aberto','2025-05-12 02:58:31','2025-05-12 02:58:31'),
(18,116,'priotity no queues','adicionar priotity 1 para os queues gerdos através dos schedulers.','resolvido','2025-05-12 15:11:24','2025-05-13 12:46:37'),
(19,116,'relatório com erro na exibição','Quando criado um evento agendado.. o status não altera quando o evento inicial','aberto','2025-05-12 15:33:29','2025-05-12 15:33:29'),
(20,116,'alteração na validação de exibição de porta da RB','Os Queues das RBs não funcionam se a porta estiver associada a uma Bridge, portanto foi necessário criar uma rede para cada porta. \r\ndessa forma precisa alterar  a exibição das portas e remover a regra que não exibe portas com ip address.','aberto','2025-05-13 17:36:43','2025-05-13 17:36:43'),
(21,116,'Cadastro de hardware','RBs estão dentro do cadastro de hardware. Só deveria aparecer os serviços colapsados.','aberto','2025-05-14 02:53:31','2025-05-14 02:53:31');
/*!40000 ALTER TABLE `chamados` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=127 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
(116,'Job','job','421d7ac0cfb0dcbe3056a07e7358fe462345a10514e61ae1e4865e6f5ea473a8',NULL,NULL,NULL,8728,'comum',1),
(117,'Homecola','homecola','789ad1f5218fd2cf8a30d86be2cf5b80c9ee528b2f15074ab24d479179176010',NULL,NULL,NULL,8728,'comum',1),
(118,'','','e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855',NULL,NULL,NULL,8728,'comum',1),
(126,'aass','aass','ef18b90aec166cb245d316f5489d09fac8c3edc58496095c375b59989d6fabc1',NULL,NULL,NULL,8728,'comum',1);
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
(1,1,1,1,1,1,0,1,1,1,1,1,1,1,1,1,1,1,0,1,0,0,0,0,0,0,0,0,0,0,0,1,1,0,0,0,0,0,0,0,0,0,0,1,1,1,1,1,0);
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
  `velocidade_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sala_id` (`sala_id`),
  CONSTRAINT `eventos_ibfk_1` FOREIGN KEY (`sala_id`) REFERENCES `salas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=196 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `eventos`
--

LOCK TABLES `eventos` WRITE;
/*!40000 ALTER TABLE `eventos` DISABLE KEYS */;
INSERT INTO `eventos` VALUES
(144,34,'Evento3','fabriciocola84@gmail.com','',116,'2025-05-08 23:02:00','2025-05-09 23:32:00','2025-05-09 02:02:45','concluido',17),
(155,34,'xsdd','asda@asd.com','',116,'2025-05-11 23:41:00','2025-05-11 00:42:00','2025-05-11 02:41:22','concluido',18),
(175,33,'213','','',116,'2025-05-11 23:38:00','2025-05-12 00:08:00','2025-05-12 02:39:07','concluido',17),
(176,33,'Teste dia 20','fabriciocola84@gmail.com','',116,'2025-05-12 14:44:00','2025-05-12 15:14:00','2025-05-12 03:20:47','concluido',18),
(177,36,'teste','fabriciocola84@gmail.com','',117,'2025-05-12 01:24:00','2025-05-12 01:54:00','2025-05-12 04:24:03','concluido',22),
(178,36,'teste','fabriciocola84@gmail.com','',117,'2025-05-12 02:03:00','2025-05-12 04:13:00','2025-05-12 05:03:40','concluido',19);
/*!40000 ALTER TABLE `eventos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gbox_one`
--

DROP TABLE IF EXISTS `gbox_one`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `gbox_one` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `identificador` varchar(50) NOT NULL,
  `mac` varchar(30) NOT NULL,
  `ip_rede` varchar(45) DEFAULT NULL,
  `cliente_id` int(11) NOT NULL,
  `sala_id` int(11) NOT NULL,
  `ativo` tinyint(1) DEFAULT 1,
  `criado_em` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `identificador` (`identificador`),
  UNIQUE KEY `mac` (`mac`),
  KEY `cliente_id` (`cliente_id`),
  KEY `sala_id` (`sala_id`),
  CONSTRAINT `gbox_one_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `gbox_one_ibfk_2` FOREIGN KEY (`sala_id`) REFERENCES `salas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gbox_one`
--

LOCK TABLES `gbox_one` WRITE;
/*!40000 ALTER TABLE `gbox_one` DISABLE KEYS */;
INSERT INTO `gbox_one` VALUES
(1,'GBOX001','AA:BB:CC:00:11:22','192.168.55.24',117,36,0,'2025-05-14 03:17:06'),
(2,'GBOX002','bA:BB:CC:00:11:22','192.168.55.24',116,33,0,'2025-05-14 03:17:52'),
(3,'GBOX003','Ac:bB:CC:00:13:22','192.1.15.35',116,34,1,'2025-05-15 13:35:13');
/*!40000 ALTER TABLE `gbox_one` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gbox_provisionamento`
--

DROP TABLE IF EXISTS `gbox_provisionamento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `gbox_provisionamento` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `identificador` varchar(50) DEFAULT 'GBOX_ONE',
  `mac` varchar(30) DEFAULT NULL,
  `ip_rede` varchar(45) DEFAULT NULL,
  `ultima_comunicacao` datetime DEFAULT NULL,
  `status` enum('pendente','ignorado','provisionado') DEFAULT 'pendente',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gbox_provisionamento`
--

LOCK TABLES `gbox_provisionamento` WRITE;
/*!40000 ALTER TABLE `gbox_provisionamento` DISABLE KEYS */;
INSERT INTO `gbox_provisionamento` VALUES
(1,'GBOX_ONE','AA:BB:CC:00:11:22','192.1.15.26','2025-05-20 12:56:28','pendente'),
(2,'GBOX_ONE','bA:BB:CC:00:11:22','192.168.55.24','2025-05-14 03:17:36','provisionado'),
(3,'GBOX_ONE','AA:BB:CC:00:11:42','127.0.0.1','2025-05-14 04:52:48','pendente'),
(4,'GBOX_ONE','AA:BB:CC:00:12:42','192.168.55.24','2025-05-14 04:02:04','pendente'),
(5,'GBOX_ONE','A3:BB:CC:00:12:42','192.168.55.24','2025-05-14 04:17:18','pendente'),
(6,'GBOX_ONE','Ac:bB:CC:00:11:22','192.1.15.35','2025-05-15 13:34:47','pendente'),
(7,'GBOX_ONE','Ac:bB:CC:00:13:22','192.1.15.35','2025-05-15 13:34:51','provisionado');
/*!40000 ALTER TABLE `gbox_provisionamento` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=95 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissoes_cliente`
--

LOCK TABLES `permissoes_cliente` WRITE;
/*!40000 ALTER TABLE `permissoes_cliente` DISABLE KEYS */;
INSERT INTO `permissoes_cliente` VALUES
(73,116,'agenda_links',1),
(74,116,'projecao_com_token',0),
(75,117,'agenda_links',1),
(76,117,'projecao_com_token',0),
(77,118,'agenda_links',1),
(78,118,'projecao_com_token',0),
(93,126,'agenda_links',1),
(94,126,'projecao_com_token',0);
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
) ENGINE=InnoDB AUTO_INCREMENT=143 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `portas_routerboards`
--

LOCK TABLES `portas_routerboards` WRITE;
/*!40000 ALTER TABLE `portas_routerboards` DISABLE KEYS */;
INSERT INTO `portas_routerboards` VALUES
(19,4,'ether2 - WI-FI','ether2'),
(20,4,'ether3 - ZABBIX','ether3'),
(21,4,'ether4 - LAN','ether4'),
(22,4,'ether5','ether5'),
(23,4,'ether6','ether6'),
(24,4,'ether7 - SALA1','ether7'),
(25,4,'ether8 - SALA 2','ether8'),
(26,4,'ether9 - SALA 3','ether9'),
(27,4,'ether10 - IMPRESSORA','ether10'),
(28,4,'sfp1','sfp1'),
(134,27,'ether1 - ISP(CLARO)','ether1'),
(135,27,'ether2 - ISP(TIM)','ether2'),
(136,27,'ether3','ether3'),
(137,27,'ether4','ether4'),
(138,27,'ether5','ether5'),
(139,27,'ether6 - JP2','ether6'),
(140,27,'ether7 - PSL','ether7'),
(141,27,'ether8 - WJP2','ether8'),
(142,27,'ether9 - WPSL','ether9');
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
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `routerboards`
--

LOCK TABLES `routerboards` WRITE;
/*!40000 ALTER TABLE `routerboards` DISABLE KEYS */;
INSERT INTO `routerboards` VALUES
(4,116,NULL,'192.1.15.254','admin','Job@2023',8772,NULL,'2025-05-08 18:36:24',1),
(27,126,NULL,'10.155.255.21','admin','Job@2023',8772,NULL,'2025-05-23 02:47:18',1);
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
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `salas`
--

LOCK TABLES `salas` WRITE;
/*!40000 ALTER TABLE `salas` DISABLE KEYS */;
INSERT INTO `salas` VALUES
(33,116,'Sala1','ether7 - SALA1',NULL,4,1,1,0,NULL),
(34,116,'Sala2','ether8 - SALA 2',NULL,4,1,1,0,NULL),
(35,116,'Recepção','ether9 - SALA 3',NULL,4,0,0,1,NULL),
(36,117,'Casa','ether3 - SALA HOME',NULL,5,1,0,0,NULL),
(37,118,'',NULL,NULL,NULL,0,0,0,NULL),
(51,126,'qe','ether6 - JP2',NULL,27,1,0,0,NULL);
/*!40000 ALTER TABLE `salas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `servicos_cliente`
--

DROP TABLE IF EXISTS `servicos_cliente`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `servicos_cliente` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `tipo_servico` enum('link','projecao','sinalizacao') NOT NULL,
  `nome_local` varchar(100) NOT NULL,
  `preco` decimal(10,2) NOT NULL,
  `tipo_cobranca` enum('hora','evento','dia','mes') DEFAULT NULL,
  `criado_em` timestamp NULL DEFAULT current_timestamp(),
  `atualizado_em` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  CONSTRAINT `servicos_cliente_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `servicos_cliente`
--

LOCK TABLES `servicos_cliente` WRITE;
/*!40000 ALTER TABLE `servicos_cliente` DISABLE KEYS */;
INSERT INTO `servicos_cliente` VALUES
(61,116,'projecao','padrão',120.00,'hora','2025-05-08 18:25:58','2025-05-08 18:25:58'),
(62,116,'sinalizacao','padrão',35.00,'mes','2025-05-08 18:25:58','2025-05-08 18:25:58');
/*!40000 ALTER TABLE `servicos_cliente` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `velocidades_link`
--

DROP TABLE IF EXISTS `velocidades_link`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `velocidades_link` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `download` varchar(20) NOT NULL,
  `upload` varchar(20) NOT NULL,
  `tipo_cobranca` enum('hora','evento','dia','mes') DEFAULT NULL,
  `preco` decimal(10,2) NOT NULL,
  `criado_em` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  CONSTRAINT `velocidades_link_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `velocidades_link`
--

LOCK TABLES `velocidades_link` WRITE;
/*!40000 ALTER TABLE `velocidades_link` DISABLE KEYS */;
INSERT INTO `velocidades_link` VALUES
(17,116,'5mb','5mb','evento',100.00,'2025-05-08 18:25:58'),
(18,116,'10mb','10mb','evento',200.00,'2025-05-08 18:25:58'),
(19,117,'1mb','1mb','hora',5.00,'2025-05-11 23:48:38'),
(20,117,'2mb','2mb','hora',10.00,'2025-05-11 23:48:38'),
(21,117,'5mb','5mb','hora',25.00,'2025-05-11 23:48:38'),
(22,117,'10mb','10mb','hora',50.00,'2025-05-11 23:48:38'),
(23,118,'50mb','50mb','hora',150.00,'2025-05-12 04:01:12'),
(37,126,'1mb','1mb','hora',0.23,'2025-05-23 02:47:00');
/*!40000 ALTER TABLE `velocidades_link` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-05-23 21:49:12
