-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 13, 2026 at 09:10 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `muzikk`
--

-- --------------------------------------------------------

--
-- Table structure for table `albumler`
--

CREATE TABLE `albumler` (
  `album_id` int(11) NOT NULL,
  `album_adi` varchar(150) NOT NULL,
  `cikis_yili` year(4) NOT NULL,
  `sanatci_id` int(11) DEFAULT NULL,
  `kapak_fotografi` varchar(255) DEFAULT 'varsayilan_album_kapak.jpg'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kullanicilar`
--

CREATE TABLE `kullanicilar` (
  `kullanici_id` int(11) NOT NULL,
  `kullanici_adi` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `sifre` varchar(255) NOT NULL,
  `rol` enum('admin','kullanici') DEFAULT 'kullanici',
  `kayit_tarihi` datetime DEFAULT current_timestamp(),
  `profil_fotografi` varchar(255) DEFAULT 'varsayilan_profil.png'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `playlistler`
--

CREATE TABLE `playlistler` (
  `playlist_id` int(11) NOT NULL,
  `playlist_adi` varchar(100) NOT NULL,
  `kullanici_id` int(11) DEFAULT NULL,
  `olusturulma_tarihi` datetime DEFAULT current_timestamp(),
  `kapak_fotografi` varchar(255) DEFAULT 'varsayilan_kapak.jpg',
  `gizlilik_durumu` enum('gizli','acik') DEFAULT 'gizli',
  `tur` enum('normal','begenilenler') DEFAULT 'normal'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `playlist_sarki`
--

CREATE TABLE `playlist_sarki` (
  `playlist_id` int(11) NOT NULL,
  `sarki_id` int(11) NOT NULL,
  `eklenme_tarihi` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sanatcilar`
--

CREATE TABLE `sanatcilar` (
  `sanatci_id` int(11) NOT NULL,
  `sanatci_adi` varchar(150) NOT NULL,
  `biyografi` text DEFAULT NULL,
  `eklenme_tarihi` datetime DEFAULT current_timestamp(),
  `sanatci_yolu` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sarkilar`
--

CREATE TABLE `sarkilar` (
  `sarki_id` int(11) NOT NULL,
  `sarki_adi` varchar(150) NOT NULL,
  `sure_saniye` int(11) NOT NULL,
  `album_id` int(11) DEFAULT NULL,
  `sarki_yolu` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `albumler`
--
ALTER TABLE `albumler`
  ADD PRIMARY KEY (`album_id`),
  ADD KEY `sanatci_id` (`sanatci_id`);

--
-- Indexes for table `kullanicilar`
--
ALTER TABLE `kullanicilar`
  ADD PRIMARY KEY (`kullanici_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `playlistler`
--
ALTER TABLE `playlistler`
  ADD PRIMARY KEY (`playlist_id`),
  ADD KEY `kullanici_id` (`kullanici_id`);

--
-- Indexes for table `playlist_sarki`
--
ALTER TABLE `playlist_sarki`
  ADD PRIMARY KEY (`playlist_id`,`sarki_id`),
  ADD KEY `sarki_id` (`sarki_id`);

--
-- Indexes for table `sanatcilar`
--
ALTER TABLE `sanatcilar`
  ADD PRIMARY KEY (`sanatci_id`);

--
-- Indexes for table `sarkilar`
--
ALTER TABLE `sarkilar`
  ADD PRIMARY KEY (`sarki_id`),
  ADD KEY `album_id` (`album_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `albumler`
--
ALTER TABLE `albumler`
  MODIFY `album_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kullanicilar`
--
ALTER TABLE `kullanicilar`
  MODIFY `kullanici_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `playlistler`
--
ALTER TABLE `playlistler`
  MODIFY `playlist_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sanatcilar`
--
ALTER TABLE `sanatcilar`
  MODIFY `sanatci_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sarkilar`
--
ALTER TABLE `sarkilar`
  MODIFY `sarki_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `albumler`
--
ALTER TABLE `albumler`
  ADD CONSTRAINT `albumler_ibfk_1` FOREIGN KEY (`sanatci_id`) REFERENCES `sanatcilar` (`sanatci_id`) ON DELETE CASCADE;

--
-- Constraints for table `playlistler`
--
ALTER TABLE `playlistler`
  ADD CONSTRAINT `playlistler_ibfk_1` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`kullanici_id`) ON DELETE CASCADE;

--
-- Constraints for table `playlist_sarki`
--
ALTER TABLE `playlist_sarki`
  ADD CONSTRAINT `playlist_sarki_ibfk_1` FOREIGN KEY (`playlist_id`) REFERENCES `playlistler` (`playlist_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `playlist_sarki_ibfk_2` FOREIGN KEY (`sarki_id`) REFERENCES `sarkilar` (`sarki_id`) ON DELETE CASCADE;

--
-- Constraints for table `sarkilar`
--
ALTER TABLE `sarkilar`
  ADD CONSTRAINT `sarkilar_ibfk_1` FOREIGN KEY (`album_id`) REFERENCES `albumler` (`album_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
