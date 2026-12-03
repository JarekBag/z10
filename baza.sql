SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+01:00";

-- 1. Tabela podklad (pkt 11b)
CREATE TABLE `podklad` (
  `idpod` INT(11) NOT NULL AUTO_INCREMENT,
  `nazwa` VARCHAR(100) NOT NULL,
  `nazwa_pliku` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`idpod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE `pomieszczenie` (
  `idpom` INT(11) NOT NULL AUTO_INCREMENT,
  `nazwa` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`idpom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE `typ_srodka` (
  `idtyp` INT(11) NOT NULL AUTO_INCREMENT,
  `nazwa` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`idtyp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `nazwa_srodka` (
  `idnazwa` INT(11) NOT NULL AUTO_INCREMENT,
  `nazwa` VARCHAR(100) NOT NULL,
  `nazwa_pliku` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`idnazwa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE `pracownik` (
  `idp` INT(11) NOT NULL AUTO_INCREMENT,
  `idpod` INT(11) DEFAULT 1,
  `nazwisko` VARCHAR(100) NOT NULL,
  `haslo` VARCHAR(255) NOT NULL,
  `stan` INT(11) NOT NULL DEFAULT 1,
  `X_pracownika` FLOAT NOT NULL DEFAULT 10,
  `Y_pracownika` FLOAT NOT NULL DEFAULT 10,
  `nazwa_pliku_fotki_pracownika` VARCHAR(255) DEFAULT 'default_user.png',
  PRIMARY KEY (`idp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `srodek` (
  `ids` INT(11) NOT NULL AUTO_INCREMENT,
  `idp` INT(11) NOT NULL,
  `idpod` INT(11) NOT NULL,
  `idpom` INT(11) NOT NULL,
  `idtyp` INT(11) NOT NULL,
  `idnazwa` INT(11) NOT NULL,
  `nazwa` VARCHAR(100) NOT NULL,
  `identyfikator` VARCHAR(100) NOT NULL,
  `koszt` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `datatime` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `X_srodka` FLOAT NOT NULL DEFAULT 15,
  `Y_srodka` FLOAT NOT NULL DEFAULT 15,
  `uwagi` TEXT DEFAULT NULL,
  PRIMARY KEY (`ids`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



INSERT INTO `podklad` (`idpod`, `nazwa`, `nazwa_pliku`) VALUES
(1, 'Parter - rzut główny', 'parter.png');

INSERT INTO `pomieszczenie` (`idpom`, `nazwa`) VALUES
(1, 'Biuro / Sala główna'),
(2, 'Serwerownia'),
(3, 'Sala konferencyjna'),
(4, 'Pomieszczenie socjalne'),
(5, 'WC');

INSERT INTO `typ_srodka` (`idtyp`, `nazwa`) VALUES
(1, 'Środki trwałe'),
(2, 'Wyposażenie');


INSERT INTO `nazwa_srodka` (`idnazwa`, `nazwa`, `nazwa_pliku`) VALUES
(1, 'Komputer', 'komputer.png'),
(2, 'IP Phone', 'ip_phone.png'),
(3, 'Drukarka', 'drukarka.png'),
(4, 'Switch LAN', 'switch.png'),
(5, 'Szafa rakowa', 'rack.png'),
(6, 'Serwer', 'serwer.png'),
(7, 'Biurko', 'biurko.png'),
(8, 'Fotel obrotowy', 'fotel.png');

INSERT INTO `pracownik` (`idp`, `idpod`, `nazwisko`, `haslo`, `stan`, `X_pracownika`, `Y_pracownika`, `nazwa_pliku_fotki_pracownika`) VALUES
(1, 1, 'admin', 'admin', 1, 12.5, 18.0, 'admin.jpg'),
(2, 1, 'pracownik1', 'pass1', 1, 25.0, 30.0, 'pracownik1.jpg'),
(3, 1, 'pracownik2', 'pass2', 2, 45.0, 22.0, 'pracownik2.jpg'),
(4, 1, 'pracownik3', 'pass3', 4, 60.0, 40.0, 'pracownik3.jpg');

