<?php

namespace Profils;

use Database;

class ProfilManager implements ProfilManagerInterface {
    private Database $database;

    public function __construct() {
        $this->database = new Database();
    }

    public function getProfils(): array {
        $sql = "SELECT * FROM profil";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->execute();

        $lignes = $stmt->fetchAll();

        $resultats = [];

        // On transforme chaque ligne de la base en objet
        foreach ($lignes as $ligne) {
            $resultats[] = new Profil(
                $ligne['id_profil'],
                $ligne['genre'],
                new \DateTime($ligne['date_naissance']),
                $ligne['photo_profil'],
                $ligne['nom_instagram'],
                $ligne['ville'],
                $ligne['id_compte']
            );
        }

        return $resultats;    }

    public function getProfilById(int $id): ?Profil {
        $sql = "SELECT * FROM profil WHERE id_profil = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id', $id);
        $stmt->execute();

        $ligne = $stmt->fetch();

        if ($ligne) {
            return new Profil(
                $ligne['id_profil'],
                $ligne['genre'],
                new \DateTime($ligne['date_naissance']),
                $ligne['photo_profil'],
                $ligne['nom_instagram'],
                $ligne['ville'],
                $ligne['id_compte']
            );
        }

        return null;    }

    // Retrouve le profil d'un compte (par exemple celui de la personne connectée)
    public function getProfilByCompteId(int $idCompte): ?Profil {
        $sql = "SELECT * FROM profil WHERE id_compte = :id_compte";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id_compte', $idCompte);
        $stmt->execute();

        $ligne = $stmt->fetch();
        if ($ligne) {
            return new Profil(
                $ligne['id_profil'],
                $ligne['genre'],
                new \DateTime($ligne['date_naissance']),
                $ligne['photo_profil'],
                $ligne['nom_instagram'],
                $ligne['ville'],
                $ligne['id_compte']
            );
        }

        return null;
    }

    public function addProfil(Profil $profil): int {
        $sql = "INSERT INTO profil (genre, date_naissance, photo_profil, nom_instagram, ville, id_compte)
                VALUES (:genre, :date_naissance, :photo_profil, :nom_instagram, :ville, :id_compte)";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':genre', $profil->getGenre());
        $stmt->bindValue(':date_naissance', $profil->getDateNaissance()->format('Y-m-d'));
        $stmt->bindValue(':photo_profil', $profil->getPhotoProfil());
        $stmt->bindValue(':nom_instagram', $profil->getNomInstagram());
        $stmt->bindValue(':ville', $profil->getVille());
        $stmt->bindValue(':id_compte', $profil->getIdCompte(), \PDO::PARAM_INT);
        $stmt->execute();

        // Identifiant du profil qui vient d'être créé
        return (int) $this->database->getPdo()->lastInsertId();
    }

    public function updateProfil(Profil $profil): bool {
        $sql = "UPDATE profil SET genre = :genre, date_naissance = :date_naissance, photo_profil = :photo_profil,
                    nom_instagram = :nom_instagram, ville = :ville, id_compte = :id_compte
                WHERE id_profil = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':genre', $profil->getGenre());
        $stmt->bindValue(':date_naissance', $profil->getDateNaissance()->format('Y-m-d'));
        $stmt->bindValue(':photo_profil', $profil->getPhotoProfil());
        $stmt->bindValue(':nom_instagram', $profil->getNomInstagram());
        $stmt->bindValue(':ville', $profil->getVille());
        $stmt->bindValue(':id_compte', $profil->getIdCompte(), \PDO::PARAM_INT);
        $stmt->bindValue(':id', $profil->getId());

        return $stmt->execute();
    }

    public function removeProfil(int $id): bool {
        $sql = "DELETE FROM profil WHERE id_profil = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id', $id);

        return $stmt->execute();
    }
}
