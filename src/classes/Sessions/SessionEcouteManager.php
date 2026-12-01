<?php

namespace Sessions;

use Database;

class SessionEcouteManager implements SessionEcouteManagerInterface {

    private Database $database;

    public function __construct() {
        $this->database = new Database();
    }

    // Récupérer toutes les sessions
    public function getSessionsEcoute(): array {
        $sql = "SELECT * FROM session_ecoute";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->execute();

        $lignes = $stmt->fetchAll();

        $resultats = [];

        // On transforme chaque ligne de la base en objet
        foreach ($lignes as $ligne) {
            $resultats[] = new SessionEcoute(
                (int) $ligne['id_session'],
                new \DateTimeImmutable($ligne['date_debut']),
                $ligne['statut'],
                (int) $ligne['id_profil'],
                (int) $ligne['id_serie']
            );
        }

        return $resultats;
    }

    // Récupérer une session par son identifiant
    public function getSessionEcouteById(int $id): ?SessionEcoute {
        $sql = "SELECT * FROM session_ecoute
                WHERE id_session = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();

        $ligne = $stmt->fetch();

        if ($ligne) {
            return new SessionEcoute(
                (int) $ligne['id_session'],
                new \DateTimeImmutable($ligne['date_debut']),
                $ligne['statut'],
                (int) $ligne['id_profil'],
                (int) $ligne['id_serie']
            );
        }

        return null;
        }
    // La session « en cours » d'un profil (null s'il n'y en a pas)
    public function getSessionEnCoursByProfil(int $idProfil): ?SessionEcoute {
        $sql = "SELECT * FROM session_ecoute
                WHERE id_profil = :id_profil AND statut = 'en_cours'";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id_profil', $idProfil, \PDO::PARAM_INT);
        $stmt->execute();

        $ligne = $stmt->fetch();

        if ($ligne) {
            return new SessionEcoute(
                (int) $ligne['id_session'],
                new \DateTimeImmutable($ligne['date_debut']),
                $ligne['statut'],
                (int) $ligne['id_profil'],
                (int) $ligne['id_serie']
            );
        }

        return null;
    }
    // Ajouter une session
    public function addSessionEcoute(SessionEcoute $session): int {
        $sql = "INSERT INTO session_ecoute
                    (date_debut, statut, id_profil, id_serie)
                VALUES
                    (:date_debut, :statut, :id_profil, :id_serie)";

        $pdo = $this->database->getPdo();
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':date_debut', $session->getDateDebut()->format('Y-m-d H:i:s'));
        $stmt->bindValue(':statut', $session->getStatut());
        $stmt->bindValue(':id_profil', $session->getIdProfil(), \PDO::PARAM_INT);
        $stmt->bindValue(':id_serie', $session->getIdSerie(), \PDO::PARAM_INT);
        $stmt->execute();

        return (int) $pdo->lastInsertId();
    }

    // Modifier une session
    public function updateSessionEcoute(SessionEcoute $session): bool {
        if ($session->getId() === null) {
            throw new \InvalidArgumentException(
                "La session doit avoir un identifiant."
            );
        }

        $sql = "UPDATE session_ecoute SET
                    date_debut = :date_debut,
                    statut = :statut,
                    id_profil = :id_profil,
                    id_serie = :id_serie
                WHERE id_session = :id";

        $stmt = $this->database->getPdo()->prepare($sql);

        $stmt->bindValue(':date_debut', $session->getDateDebut()->format('Y-m-d H:i:s'));
        $stmt->bindValue(':statut', $session->getStatut());
        $stmt->bindValue(':id_profil', $session->getIdProfil(), \PDO::PARAM_INT);
        $stmt->bindValue(':id_serie', $session->getIdSerie(), \PDO::PARAM_INT);
        $stmt->bindValue(
            ':id',
            $session->getId(),
            \PDO::PARAM_INT
        );

        return $stmt->execute();
    }

    // Supprimer une session
    public function removeSessionEcoute(int $id): bool {
        $sql = "DELETE FROM session_ecoute
                WHERE id_session = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);

        return $stmt->execute();
    }
}
