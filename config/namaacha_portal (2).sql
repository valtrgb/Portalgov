-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 20, 2026 at 11:10 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `namaacha_portal`
--

-- --------------------------------------------------------

--
-- Table structure for table `administradores`
--

CREATE TABLE `administradores` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nome_completo` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `nivel_acesso` enum('admin','editor') DEFAULT 'editor',
  `ultimo_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `administradores`
--

INSERT INTO `administradores` (`id`, `username`, `password_hash`, `nome_completo`, `email`, `nivel_acesso`, `ultimo_login`) VALUES
(1, 'admin', '55a5e9e78207b4df8699d60886fa070079463547b095d1a05bc719bb4e6cd251', 'Administrador', 'admin@namaacha.gov.mz', 'admin', '2026-03-13 10:57:12');

-- --------------------------------------------------------

--
-- Table structure for table `cargos`
--

CREATE TABLE `cargos` (
  `id` int(11) NOT NULL,
  `nome` varchar(150) NOT NULL,
  `pessoa` varchar(150) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `descricao` text DEFAULT NULL,
  `nivel` int(11) NOT NULL,
  `ordem` int(11) DEFAULT 0,
  `parent_id` int(11) DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cargos`
--

INSERT INTO `cargos` (`id`, `nome`, `pessoa`, `foto`, `descricao`, `nivel`, `ordem`, `parent_id`, `criado_em`) VALUES
(1, 'Administrador do Distrito', 'Carlos Mourinho', '1773333611_admin.jpg', 'Excelentisimo Administrador, coordenador das activiades do Distrito.', 1, 1, NULL, '2026-03-12 16:00:57'),
(2, 'Secretério Permanente', 'Mauricio Mangwe', '1773333658_spp.jpg', '', 2, 1, NULL, '2026-03-12 16:00:57'),
(3, 'Director da Saúde', 'Nelson Da Silva', 'saude.jpg', '', 3, 1, NULL, '2026-03-12 16:00:57'),
(4, 'Director da Educação', 'Agostinho Baptista', '1773333726_agostinho.jpg', '', 3, 2, NULL, '2026-03-12 16:00:57'),
(5, 'Directora das Actividades Económicas', 'Vania Da Coinceção', 'economia.jpg', '', 3, 3, NULL, '2026-03-12 16:00:57'),
(6, 'Director de Infraestrutura', 'Félix', '1773333814_felix.jpg', '', 3, 4, NULL, '2026-03-12 16:00:57'),
(7, 'Comandante da Polícia do Distrito', 'João Eugénio Macamo', '1773333860_comandante.jpg', '', 3, 5, NULL, '2026-03-12 16:00:57'),
(8, 'Chefe do Posto Administrativo de Namaacha', 'Herculano Fanheiro', 'namaacha.jpg', '', 4, 1, NULL, '2026-03-12 16:00:57'),
(9, 'Chefe do Posto Administrativo de Changalane', 'Helena ', '1773333912_helena.jpg', '', 4, 2, NULL, '2026-03-12 16:00:57');

-- --------------------------------------------------------

--
-- Table structure for table `categorias_noticias`
--

CREATE TABLE `categorias_noticias` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `slug` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categorias_noticias`
--

INSERT INTO `categorias_noticias` (`id`, `nome`, `slug`) VALUES
(1, 'Educação', 'educação'),
(2, 'Saúde', 'saúde'),
(3, 'Infra-estruturas', 'infraestruturas'),
(4, 'Agricultura', 'agricultura'),
(5, 'Turismo', 'turismo'),
(6, 'Governação', 'governação'),
(7, 'Eventos', 'eventos'),
(8, 'Cultura', 'cultura');

-- --------------------------------------------------------

--
-- Table structure for table `documentos`
--

CREATE TABLE `documentos` (
  `id` int(11) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `descricao` text DEFAULT NULL,
  `arquivo_url` varchar(255) NOT NULL,
  `tipo` varchar(50) DEFAULT NULL,
  `categoria` varchar(100) DEFAULT NULL,
  `tamanho` varchar(20) DEFAULT NULL,
  `data_upload` datetime DEFAULT current_timestamp(),
  `downloads` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `documentos`
--

INSERT INTO `documentos` (`id`, `titulo`, `descricao`, `arquivo_url`, `tipo`, `categoria`, `tamanho`, `data_upload`, `downloads`) VALUES
(1, 'Balanco dos 9 meses', 'Balanco', '1766999619_RelatrioMensal.docx', 'PDF', 'Governacao ', '25532', '2025-12-29 11:13:39', 3),
(2, 'Balanço Anual-2025', 'Este balanco reprenta todas actividades realizadas no decorrer do ano 2025', '1767014441_BalancoANUAL-PRELIMINARPESOD2025.SD.v1.doc', 'Word', 'Governacao ', '5311488', '2025-12-29 15:20:41', 5),
(3, 'Anexos FIDEL', '', '1767080678_ANEXOSFDEL.doc', 'Word', 'Governação ', '1677312', '2025-12-30 09:44:38', 0);

-- --------------------------------------------------------

--
-- Table structure for table `estrutura`
--

CREATE TABLE `estrutura` (
  `id` int(11) NOT NULL,
  `secao` varchar(100) NOT NULL,
  `titulo` varchar(255) DEFAULT NULL,
  `conteudo` text DEFAULT NULL,
  `ordem` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `estrutura`
--

INSERT INTO `estrutura` (`id`, `secao`, `titulo`, `conteudo`, `ordem`) VALUES
(1, 'divisao_administrativa', 'Divis?o Administrativa', '<p>O Distrito de Namaacha divide-se em 2 postos administrativos:</p><ul><li><strong>Posto Administrativo de Namaacha</strong> (sede)</li><li><strong>Posto Administrativo de Changalane</strong></li></ul><h4>Localidades</h4><ul><li>Namaacha-sede</li><li>Mahelane</li><li>Mpuluzi</li><li>Changalane</li><li>Goba</li></ul>', 1),
(2, 'governo', 'Governo do Distrito', '<p>A administra??o distrital ? chefiada pelo Administrador, coadjuvado pelos seguintes ?rg?os:</p><div class=\"card mb-3\"><div class=\"card-header bg-primary text-white\"><strong>Administrador</strong></div><div class=\"card-body\"><p class=\"card-text\">Carlos Matsinhe - Respons?vel pela coordena??o geral das actividades governamentais no distrito.</p></div></div><div class=\"card mb-3\"><div class=\"card-header bg-secondary text-white\"><strong>Secret?rio Permanente</strong></div><div class=\"card-body\"><p class=\"card-text\">Apoia a administra??o na gest?o dos servi?os p?blicos e recursos humanos.</p></div></div><div class=\"card mb-3\"><div class=\"card-header bg-secondary text-white\"><strong>Chefes dos Postos Administrativos</strong></div><div class=\"card-body\"><ul class=\"mb-0\"><li>Namaacha: [Nome]</li><li>Changalane: [Nome]</li></ul></div></div>', 2),
(3, 'servicos', 'Servi?os Distritais', '<p>Os servi?os p?blicos est?o organizados nas seguintes ?reas:</p><ul><li>Educa??o, Juventude e Tecnologia</li><li>Sa?de, Mulher e Ac??o Social</li><li>Agricultura e Desenvolvimento Rural</li><li>Obras P?blicas e Habita??o</li><li>Planeamento e Infra-estruturas</li></ul><p>Para mais informa??es, contacte a Secretaria do Distrito ou visite as instala??es da administra??o.</p>', 3);

-- --------------------------------------------------------

--
-- Table structure for table `noticias`
--

CREATE TABLE `noticias` (
  `id` int(11) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `conteudo` text NOT NULL,
  `resumo` varchar(500) DEFAULT NULL,
  `categoria` varchar(100) DEFAULT NULL,
  `imagem_url` varchar(255) DEFAULT NULL,
  `imagem_arquivo` varchar(255) DEFAULT NULL,
  `autor` varchar(100) DEFAULT NULL,
  `data_publicacao` datetime DEFAULT current_timestamp(),
  `data_atualizacao` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('publicado','rascunho') DEFAULT 'publicado'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `noticias`
--

INSERT INTO `noticias` (`id`, `titulo`, `conteudo`, `resumo`, `categoria`, `imagem_url`, `imagem_arquivo`, `autor`, `data_publicacao`, `data_atualizacao`, `status`) VALUES
(2, 'NAMAACHA PARTICIPA E SE EVIDENCIA NA IVª EDIÇÃO DA GALA PROVINCIAL MAGUIGUANA KHOSSA', 'Tivemos o privilégio de participar da IVª edição da Gala Provincial *\"Maguiguana Khossa\"*, um evento de carácter cultural e social, que teve lugar no dia 20 de Dezembro de 2025, na Vila Municipal da Matola-Rio.\r\nA Poesia, foi a expressão cultural que mereceu destaque e mérito durante o evento, no qual o nosso Distrito brilhou e encantou a Província com o seu emblemático e reconhecido potencial Poético através do grupo Cultural *Poetas do Monte*, um dos grupos que mereceu reconhecimento e homenagem pela contribuição no processo de desenvolvimento da Província de Maputo na esfera artístico cultural. \r\n_*Namaacha, o destino ideal para o seu investimento*_ ', 'A Poesia, foi a expressão cultural que mereceu destaque e mérito durante o evento, no qual o nosso Distrito brilhou e encantou a Província com o seu emblemático e reconhecido potencial Poético através do grupo Cultural *Poetas do Monte*, um dos grupos que mereceu reconhecimento e homenagem pela contribuição no processo de desenvolvimento da Província de Maputo na esfera artístico cultural. ', 'Cultura', '', '695371c467f28_1767076292.jpg', 'Governo de Namaacha', '2025-12-29 14:58:07', '2025-12-30 08:31:32', 'publicado'),
(4, 'CELEBRAÇÃO DO NATAL SOLIDÁRIO', 'No âmbito das celebrações natalícias num gesto de profundo humanismo e solidariedade, Mama *Paula Mourinho*, Esposa do Administrador do Distrito de Namaacha, ofereceu nesta quarta-feira (17/12), um almoço de natal solidário, a acção benefeciou cerca de *40* crianças e *60* idosos da Localidade de *Michangulene*, Posto Administrativo de *Changalane*.\r\n‎\r\n‎Acompanhada pelo Director Distrital de Saúde, *Nelson da Silva,* Esposa do Chefe da Localidade de Michangulene, *Margarida  Cau,* e da representante do Esposo da Chefe do Posto Administrativo de Changalane, *Aderita Mulalene,* Mama *Paula Mourinho*, juntou-se às crianças e idosos num gesto de partilha, levando momentos de alegria e afecto reforçando o compromisso do *Governo Distrital de Namaacha*, com a inclusão social e o bem estar das famílias em situação de vulnerabilidade.\r\n‎\r\n‎O evento foi marcado por muita alegria, solidariedade e incluiu a entrega de kits de vestuário, calçado e meios compensação doados por cidadãos de boa vontade e *ADPP- Moçambique* seguido de um almoço no qual todos puderam confraternizar.\r\n‎\r\n‎*Fonte: Departamento de Comunicação e Imagem do Gabinete da Esposa do Administrador Distrital.*', 'ESPOSA DO ADMINISTRADOR DE NAMAACHA LEVA ESPERANÇA ÀS CRIANÇAS E IDOSOS DE MICHANGULENE', 'Solidariedade', 'https://scontent.fmpm1-1.fna.fbcdn.net/v/t39.30808-6/601435803_2317080705475140_5573421901335238027_n.jpg?stp=dst-jpg_s590x590_tt6&_nc_cat=107&ccb=1-7&_nc_sid=833d8c&_nc_eui2=AeHtGhWH_NL9Nbvhib4znyRbo0H2M7XidUGjQfYzteJ1QRrv0EvYPj-rNhNmdisMU1Jc1vP314jdWA18', '69537142031de_1767076162.jpg', 'Governo de Namaacha', '2025-12-29 17:13:22', '2025-12-30 08:29:22', 'publicado'),
(5, 'ADMINISTRADOR DE NAMAACHA, EFECTUA A ENTREGA DE INFRAESTRUTURAS INTEGRADAS, NA ESCOLA BÁSICA LURDES MUTOLA', 'Carlos Mourinho* Administrador do Distrito de Namaacha, procedeu  nesta Quarta-Feira (17/12), a Inauguração de Infraestruturas integradas, constituidas por um sistema de abastecimento de água, balneários e alpendre na Escola Básica Lurdes Mutola, no Posto Administrativo de Changalane.\r\nNa ocasião, *o dirigente,* disse estar convicto que as crianças têm condições favoráveis e complementares para que o processo de ensino e aprendizagem seja significativo, gerando activos valorosos no desenvolvimento do capital, naquele ponto do distrito.\r\n*Mourinho,* endereçou agradecimentos especiais aos parceiros da Ayuda In Accion e Fundação Encontro, pela continua cooperação com o governo, ma criação de condições significativas para o desenvolvimento dos sectores sociais da Administração Publica em Namaacha.\r\n*O Chefe do Executivo Distrital,* desafiou a todos intervenientes do sector da educação, em Wamongo, a serem zelosos, prudentes, vigilantes e responsáveis na gestão das infra-estruturas entregues.\r\n_*Namaacha, o Destino Ideal para o seu Investimento', 'Carlos Mourinho* Administrador do Distrito de Namaacha, procedeu  nesta Quarta-Feira (17/12), a Inauguração de Infraestruturas integradas, constituidas por um sistema de abastecimento de água, balneários e alpendre na Escola Básica Lurdes Mutola, no Posto Administrativo de Changalane', 'Governacao ', 'https://scontent.fmpm1-1.fna.fbcdn.net/v/t39.30808-6/598151617_2313854735797737_1727810549385790358_n.jpg?stp=dst-jpg_s590x590_tt6&_nc_cat=109&ccb=1-7&_nc_sid=833d8c&_nc_eui2=AeGF_jjw-L2zW729toEz6ql9ZwRBECYb1IpnBEEQJhvUigjXL5xvkidmVEMPywQ6ikrYcTS4YcJU_fOZ', '6952a9fea4484_1767025150.jpg', 'Governo de Namaacha', '2025-12-29 17:15:09', '2025-12-29 18:19:10', 'publicado'),
(6, 'ADMINISTRADOR DE NAMAACHA SAÚDA OS GRADUADOS DO IFP - NAMAACHA', 'No decurso da 47ª Cerimónia de Graduação do Instituto de Formação de Professores (IFP) de Namaacha, que teve lugar nesta Sexta-Feira (12/12), *Carlos Mourinho,* Administrador do Distrito de Namaacha saudou  de forma efusiva os graduados, desafiando os a colocar o conhecimento e habilidades adquiridas para o desenvolvimento de Moçambique, dos Moçambicanos  e de toda a humanidade.\r\n*\"Hoje o País recebe novos Mestros da Qualidade de Ensino\"*, afirmou *Mourinho,* com orgulho e certeza de que o saber fazer sempre esteve de maos dadas com o conhecimento teórico e que os 97 docentes graduados irão saber honrar o bom nome do IFP de Namaacha.\r\n_*Namaacha, o destino ideal para o seu investimento*_ \r\n*#GABINETE DE COMUNICAÇÃO E IMAGEM DO ADMINISTRADOR#', 'No decurso da 47ª Cerimónia de Graduação do Instituto de Formação de Professores (IFP) de Namaacha, que teve lugar nesta Sexta-Feira (12/12), Carlos Mourinho, Administrador do Distrito de Namaacha saudou  de forma efusiva os graduados, desafiando os a colocar o conhecimento e habilidades adquiridas para o desenvolvimento de Moçambique, dos Moçambicanos  e de toda a humanidade', 'Educação ', '', '6952a0032f26a_1767022595.jpg', 'Governo de Namaacha', '2025-12-29 17:36:35', '2025-12-30 09:52:09', 'publicado'),
(8, 'CARLOS MOURINHO, VISITA A CONSERVATÓRIA DO REGISTO CIVIL E NOTARIADOS', 'O Administrador do Distrito de Namaacha, *Carlos Mourinho,* efectuou uma visita de trabalho a Conservatória do Registo Civil e Notariados de Namaacha, para se inteirar do funcionamento daquela instituição pública e avaliar  o nível de cumprimento das recomendacoes deixadas na última visita.\r\nNa ocasião, *o dirigente,* foi informado que a instituição já efectua os registos e emissão de alguns documentos digitalizados, com destaque para a introdução de Serviços de Entidades Legais para registo de empresas e muito mais.\r\nNa ocasião *Mourinho,* interagiu com os Defensores Públicos do Instituto de Patrocínio e Assistência Jurídica (IPAJ), uma instituição pública, que oferece assistência jurídica e patrocínio judiciário gratuito a cidadãos economicamente vulneráveis, garantindo o direito à defesa e o acesso à justiça.\r\n*O dirigente,* mostrou-se satisfeito pelo trabalho realizado pelas instituições,  apesar do desafio da exiguidade de recursos humanos qualificados.\r\n_*Namaacha, o destino ideal para o seu investimento*_ \r\n*#GABINETE DE COMUNICAÇÃO E IMAGEM DO ADMINISTRADOR', 'O Administrador do Distrito de Namaacha, *Carlos Mourinho,* efectuou uma visita de trabalho a Conservatória do Registo Civil e Notariados de Namaacha, para se inteirar do funcionamento daquela instituição pública e avaliar  o nível de cumprimento das recomendacoes deixadas na última visita.', 'Governação ', 'https://scontent.fmpm5-1.fna.fbcdn.net/v/t39.30808-6/650749196_2385303001986243_1949381312439176876_n.jpg?_nc_cat=104&ccb=1-7&_nc_sid=7b2446&_nc_eui2=AeHl-N158TtOfirT5DmwV2hnbRSgP7__T2NtFKA_v_9PY17HvViul35ZcO22SMuxkwPaEJ29Du98YOLX2ClFujHN&_nc_ohc=ImMnxf_F', '69b2f4950b33b_1773335701.jpg', 'Gabinete do Adminitrador', '2026-03-12 19:15:01', '2026-03-12 19:15:01', 'publicado');

-- --------------------------------------------------------

--
-- Table structure for table `sugestoes`
--

CREATE TABLE `sugestoes` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `assunto` varchar(200) NOT NULL,
  `mensagem` text NOT NULL,
  `data_envio` timestamp NOT NULL DEFAULT current_timestamp(),
  `lida` tinyint(1) DEFAULT 0,
  `respondida` tinyint(1) DEFAULT 0,
  `resposta` text DEFAULT NULL,
  `data_resposta` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sugestoes`
--

INSERT INTO `sugestoes` (`id`, `nome`, `email`, `assunto`, `mensagem`, `data_envio`, `lida`, `respondida`, `resposta`, `data_resposta`) VALUES
(1, 'Dra Ilancia', 'admin@clinica.com', 'ffdf', 'xysryy', '2025-12-30 06:41:03', 1, 0, NULL, NULL),
(2, 'valterio', 'valteriorogerio53@gmail.com', 'reclamacao', '122 vamos testar', '2025-12-30 06:44:05', 0, 0, NULL, NULL),
(4, 'sergio macamo', 'admin@gmail.com', 'sugestao', 'vamos organizar', '2025-12-30 08:02:35', 0, 0, NULL, NULL),
(7, 'Rogério Sitoe', 'Rogeriositoe@gmail.com', 'Sistema de Abastecimento de Agua', 'gostava de saber a quanto o istema de abastecimento de agua.', '2026-01-06 19:57:00', 0, 0, NULL, NULL),
(8, 'valterio', 'valteriorogerio53@gmail.com', 'Sistema de Abastecimento de Agua', 'meelhoarr o sitemas de abastecimento de agua no bairro 25 de junho.', '2026-03-12 18:16:44', 0, 0, NULL, NULL),
(9, 'Jorge jose', 'jorgejose@gamil.com', 'reclamacao', 'nao est a funcionar', '2026-03-13 08:58:53', 0, 0, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `administradores`
--
ALTER TABLE `administradores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `cargos`
--
ALTER TABLE `cargos`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `categorias_noticias`
--
ALTER TABLE `categorias_noticias`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `documentos`
--
ALTER TABLE `documentos`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `estrutura`
--
ALTER TABLE `estrutura`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `noticias`
--
ALTER TABLE `noticias`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sugestoes`
--
ALTER TABLE `sugestoes`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `administradores`
--
ALTER TABLE `administradores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `cargos`
--
ALTER TABLE `cargos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `categorias_noticias`
--
ALTER TABLE `categorias_noticias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `documentos`
--
ALTER TABLE `documentos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `estrutura`
--
ALTER TABLE `estrutura`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `noticias`
--
ALTER TABLE `noticias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `sugestoes`
--
ALTER TABLE `sugestoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
