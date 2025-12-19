-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Servidor: sql109.infinityfree.com
-- Tiempo de generación: 23-07-2025 a las 10:24:34
-- Versión del servidor: 11.4.7-MariaDB
-- Versión de PHP: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `if0_38644603_grhclean`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `num_ficha` varchar(20) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `tipo_usuario` enum('admin','empleado','supervisor','revisor','rh','lean','seguridad','revisor_lectura') DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_registro` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `num_ficha`, `username`, `password`, `tipo_usuario`, `email`, `activo`, `fecha_registro`) VALUES
(1, '3242', 'victor.fraustro', '3242', 'lean', 'victorf@famisa.mx', 1, '2025-03-31 20:42:04'),
(2, '3210', 'marcosp', 'FMI010119', 'supervisor', 'marcosp@famisa.mx', 1, '2025-04-02 20:58:27'),
(3, '718', 'oeromo@famisa.mx', 'roho041374', 'supervisor', 'oeromo@famisa.mx', 1, '2025-04-04 16:17:34'),
(4, '2929', 'jose.flores', 'Jlaemi01!', 'empleado', 'jlflores@famisa.mx', 1, '2025-04-04 16:35:57'),
(5, '2644', 'Vanessa', 'Noviembre96v!', 'empleado', 'AUX.CONTABILIDAD@FAMISA.MX', 1, '2025-04-04 16:41:44'),
(6, '2134', 'luis.lopez', 'luis.perez.lopez', 'supervisor', 'mtto@famisa.mx', 1, '2025-04-04 17:00:28'),
(7, '2600', 'maria.ortiz', 'fernanda1', 'empleado', 'fernandag@famisa.mx', 1, '2025-04-04 17:05:47'),
(8, '2866', 'Luis', 'luis1234', 'empleado', 'luiselbeberamos11@gmail.com', 1, '2025-04-04 17:49:11'),
(9, '3194', 'francisco1', 'Biblia1010', 'empleado', 'frankbarrarosas1998@gmail.com', 1, '2025-04-04 17:50:01'),
(10, '748', 'vmr', 'Nievedezarzamora1!', 'empleado', 'vmacias@famisa.mx', 1, '2025-04-04 18:12:38'),
(11, '3046', 'juan.berlanga', 'juan.berlanga', 'empleado', 'mtto@famisa.mx', 1, '2025-04-04 18:35:48'),
(12, '2572', 'CarolinaG', 'Tadeog06', 'supervisor', '', 1, '2025-04-04 18:46:11'),
(13, '1346', 'BerumenPablo', 'Famisa1346', 'supervisor', '', 1, '2025-04-04 18:48:29'),
(14, '2857', 'mpolendo', 'Mario*8504', 'supervisor', 'habilitado@famisa.mx', 1, '2025-04-04 19:07:14'),
(15, '2078', 'luis.herrera', 'Chavarria12', 'empleado', 'habilitado@famisa.mx', 1, '2025-04-04 19:21:37'),
(16, '2909', 'siqc', 'Andy2309', 'empleado', 'salvador1507@hotmail.com', 1, '2025-04-04 19:23:42'),
(17, '3080', 'gmartinez', 'German01', 'empleado', 'habilitado@famisa.mx', 1, '2025-04-04 19:25:43'),
(18, '2436', 'roberto.armendariz', 'Roberto01', 'empleado', 'habilitado@famisa.mx', 1, '2025-04-04 19:28:36'),
(19, '3077', 'manuel.arriaga', 'Manuel01', 'empleado', 'habilitado@famisa.mx', 1, '2025-04-04 19:30:21'),
(20, '2956', 'javier91', 'Ariana17', 'empleado', 'jlaraaglzz@gmail.com', 1, '2025-04-04 19:35:55'),
(21, '2726', 'leo.villacortahdz', 'cproyectos14563', 'supervisor', 'qualityad@famisa.mx', 1, '2025-04-04 21:18:07'),
(22, '1303', 'seth56', 'Fam55', 'supervisor', 'sbaron@famisa.mx', 1, '2025-04-04 21:28:05'),
(23, '3185', 'isaias.bernal', 'Alessandra621909', 'supervisor', 'seguridad@famisa.mx', 1, '2025-04-04 22:48:54'),
(24, '2368', 'JennyCalidad', '1311', 'empleado', 'calidad@famisa.mx', 1, '2025-04-04 23:04:24'),
(25, '2638', 'gilberto.vaquera', 'gonzalez97', 'seguridad', 'glzgil245@mail.com', 1, '2025-04-04 23:15:11'),
(26, '893', 'mauro893', 'alfa1', 'seguridad', 'mauroalbertocedillosalazar@gmail.com', 1, '2025-04-04 23:52:07'),
(27, '1618', 'silviam', 's05', 'empleado', 'karinab@famisa.mx', 1, '2025-04-04 23:56:04'),
(28, '3244', 'aeae', 'Tap121214', 'empleado', 'aeae.zxr@gmail.com', 1, '2025-04-05 00:18:57'),
(29, '889', 'ROBERTO RUIZ', 'rc070483', 'supervisor', 'rcruiz@famisa.mx', 1, '2025-04-05 00:32:57'),
(30, '3254', 'Daniel Garza', 'Daniel19', 'empleado', 'garza.moran.daniel@gmail.com', 1, '2025-04-05 00:51:38'),
(31, '3255', 'Daniel17', 'Daniel17', 'seguridad', 'danielyankogarcia@gmail.com', 1, '2025-04-05 01:00:33'),
(32, '2503', 'jerman_villa', '1968', 'seguridad', 'zamarripavillaj@gmail.com', 1, '2025-04-05 14:56:53'),
(33, '2450', 'ABDIEL GTZ', 'ABDIEL281199', 'supervisor', 'MAQUINADOS@FAMISA.MX', 1, '2025-04-07 14:18:30'),
(34, '3201', 'Susana.Zurita', 'Susa0393.', 'supervisor', 'aux.maq@famisa.mx', 1, '2025-04-07 14:20:14'),
(35, '3142', 'ilse.guajardo', 'Famisa2025*', 'rh', 'zlopez@famisa.mx', 1, '2025-04-07 14:24:55'),
(36, '3039', 'Claudia_Lizeth', 'Lizeth-1710', 'empleado', 'imp-exp@famisa.mx', 1, '2025-04-07 14:32:07'),
(37, '940', 'mario.gonzalez', 'GONZALEZ', 'empleado', 'mario.glz@famisa.mx', 1, '2025-04-07 14:33:06'),
(38, '3174', 'michell_rodriguez', 'michell0808', 'empleado', 'mrodriguez@famisa.mx', 1, '2025-04-07 14:55:49'),
(39, '1192', 'elizabethmg.92', 'FAMISA123', 'empleado', 'recepcionfacturas@famisa.mx', 1, '2025-04-07 16:18:45'),
(40, '3265', 'jorgefamisa', 'renata21', 'seguridad', 'marcosp@famisa.mx', 1, '2025-04-07 18:12:23'),
(41, '713', 'yessika713', 'Redaca07', 'empleado', 'ypalacios@famisa.mx', 1, '2025-04-07 21:38:24'),
(42, '719', 'jmvasquez', 'PPVas2023', 'supervisor', '', 1, '2025-04-08 13:54:39'),
(43, '3226', 'nestors', 'Famisa2025*', 'supervisor', 'nestors@famisa.mx', 1, '2025-04-08 14:21:32'),
(44, '1', 'ALE SIERRA', '6775', 'revisor', 'alesierra@famisa.mx', 1, '2025-04-08 18:00:59'),
(45, '1962', 'Zury1962', 'Famisa2025*', 'rh', 'RH@FAMISA.MX', 1, '2025-04-08 21:24:10'),
(46, '2858', 'jrrg', '227900', 'supervisor', 'jesus.rdz@famisa.mx', 1, '2025-04-08 21:47:31'),
(47, '2442', 'emilys', '2442', 'empleado', 'almacen@famisa.mx', 1, '2025-04-10 21:59:03'),
(48, '2919', 'Oscar.torres', 'famisa25', 'revisor', 'omtorres@famisa.mx', 1, '2025-04-11 17:43:34'),
(49, '714', 'JESUS SIERRA', '714', 'revisor', 'jsierrab@famisa.mx', 1, '2025-04-11 17:49:19'),
(50, '557', 'jace', 'jace123', 'supervisor', 'jacelestino@famisa.mx', 1, '2025-04-11 18:13:23'),
(51, '2666', 'gsias', '2666g', 'empleado', 'jesus.rdz@famisa.mx', 1, '2025-04-16 16:51:13'),
(52, 'testing', 'testing', 'route', 'rh', 'marcosp@famisa.mx', 1, '2025-04-21 16:38:41'),
(53, '2905', 'Sergio Sanchez', 'Sergio123', 'empleado', 'aux.compras@famisa.mx', 1, '2025-04-25 15:27:21'),
(54, '752', 'karlag', 'SISTEMADIGITALFAMISA2025', 'empleado', 'karlamorales12345@gmail.com', 1, '2025-04-25 15:30:01'),
(55, '2441', 'YESENIA GALAVIZ', 'Yesrdz110895.', 'empleado', 'contabilidad@iusiba.mx', 1, '2025-04-25 18:49:10'),
(56, '3298', 'xitlalyb', 'esme0317', 'supervisor', 'xitlalyb@famisa.mx', 1, '2025-04-29 18:24:51'),
(57, '2357', 'jose.aviles', 'julian022', 'empleado', 'julian.salinas02210@gmail.com', 1, '2025-04-29 22:42:38'),
(58, 'rhpases', 'rh.pases', 'rhpases', 'seguridad', 'rh@famisa.mx', 1, '2025-04-30 21:08:02'),
(63, '616', 'victorf', 'rev2025.', 'revisor', 'victorf@famisa.mx', 1, '2025-05-13 19:07:13'),
(64, '2842', 'jesus.requenez', 'jesus.lopez', 'empleado', 'jesuseliezerlopez279@gmail.com', 1, '2025-05-13 19:08:49'),
(65, '870', 'pedro.sarabia', 'Pedrofamisa01', 'supervisor', 'pedros@famisa.mx', 1, '2025-05-15 18:55:50'),
(66, '2002', 'civo', 'Emil1an0.', 'supervisor', 'almacengrl@famisa.mx', 1, '2025-06-04 14:37:14'),
(67, '3310', 'ISSA.FLORES', '123456789', 'rh', 'isabelf@famisa.mx', 1, '2025-06-16 21:45:59'),
(68, '2119', 'victor_infante', '32978030701', 'supervisor', 'victor_lived@hotmail.com', 1, '2025-06-27 21:25:08'),
(69, '1629', 'jesus.ortiz', 'jesusyeremy', 'supervisor', 'jesusmanuelseguraortiz1999@gmail.com', 1, '2025-07-11 21:25:22'),
(70, '456', 'jorge456', 'JARN', 'supervisor', 'jorgerdznavarro89@gmail.com', 1, '2025-07-14 21:26:40'),
(71, '894', 'Carlosgrimaldo', 'Carlos85', 'supervisor', 'carlosgrimaldo353@gmail.com', 1, '2025-07-15 17:05:41'),
(72, '1361', 'Ricardo1361', 'alexaleo2303', 'supervisor', 'ricardo.glzsanchez@gmail.com', 1, '2025-07-15 17:30:40'),
(73, '1836', 'carlos.carrizalez', 'c@rlos4455', 'supervisor', 'carlosernestonc@hotmail.com', 1, '2025-07-15 18:08:14'),
(74, '461', 'JoseLuisVC', 'jlvc0608', 'supervisor', 'wichovaldez13@gmail.com', 1, '2025-07-16 17:06:08'),
(75, '1628', 'fernando_castro', '080119fnc', 'supervisor', 'najeracastrofernando@gimail.com', 1, '2025-07-16 17:58:53'),
(76, '1896', 'juanavila', 'moncayo1', 'empleado', 'juanmoncayo3078@gmail.com', 1, '2025-07-17 17:05:33');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `num_ficha` (`num_ficha`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=77;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`num_ficha`) REFERENCES `empleados` (`num_ficha`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
