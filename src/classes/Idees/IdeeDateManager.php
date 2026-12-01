<?php

namespace Idees;

use Database;
use PDO;

class IdeeDateManager implements IdeeDateManagerInterface {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = (new Database())->getPdo();
    }

    public function getIdeesDate(): array {
        // Requête préparée, même sans saisie de l'utilisateur (recommandé par le cours)
        $sql = "SELECT * FROM idee_date ORDER BY id_idee";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $idees = [];

        foreach ($lignes as $ligne) {
            $idees[] = new IdeeDate(
                (int) $ligne['id_idee'],
                (int) $ligne['id_genre'],
                $ligne['titre'],
                $ligne['description']
            );
        }

        return $idees;
    }

    public function getIdeeDateById(int $idIdee): ?IdeeDate {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM idee_date WHERE id_idee = :id"
        );

        $stmt->execute([':id' => $idIdee]);
        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($ligne) {
            return new IdeeDate(
                (int) $ligne['id_idee'],
                (int) $ligne['id_genre'],
                $ligne['titre'],
                $ligne['description']
            );
        }

        return null;
        }

    public function getIdeesDateByGenre(int $idGenre): array {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM idee_date WHERE id_genre = :id"
        );

        $stmt->execute([':id' => $idGenre]);

        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $idees = [];

        foreach ($lignes as $ligne) {
            $idees[] = new IdeeDate(
                (int) $ligne['id_idee'],
                (int) $ligne['id_genre'],
                $ligne['titre'],
                $ligne['description']
            );
        }

        return $idees;
    }

    public function addIdeeDate(IdeeDate $ideeDate): bool {
        $stmt = $this->pdo->prepare(
            "INSERT INTO idee_date (id_genre, titre, description)
             VALUES (:genre, :titre, :description)"
        );

        return $stmt->execute([
            ':genre' => $ideeDate->getIdGenre(),
            ':titre' => $ideeDate->getTitre(),
            ':description' => $ideeDate->getDescription()
        ]);
    }

    public function updateIdeeDate(IdeeDate $ideeDate): bool {
        $stmt = $this->pdo->prepare(
            "UPDATE idee_date
             SET id_genre = :genre,
                 titre = :titre,
                 description = :description
             WHERE id_idee = :id"
        );

        return $stmt->execute([
            ':id' => $ideeDate->getIdIdee(),
            ':genre' => $ideeDate->getIdGenre(),
            ':titre' => $ideeDate->getTitre(),
            ':description' => $ideeDate->getDescription()
        ]);
    }

    public function removeIdeeDate(int $idIdee): bool {
        $stmt = $this->pdo->prepare(
            "DELETE FROM idee_date WHERE id_idee = :id"
        );

        return $stmt->execute([':id' => $idIdee]);
    }
}
