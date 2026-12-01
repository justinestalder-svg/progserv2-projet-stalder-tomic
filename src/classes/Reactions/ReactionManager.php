<?php

namespace Reactions;

use Database;

class ReactionManager implements ReactionManagerInterface {

    private Database $database;

    public function __construct() {
        $this->database = new Database();
    }

    // Récupérer toutes les réactions
    public function getReactions(): array {
        $sql = "SELECT * FROM reaction";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->execute();

        $lignes = $stmt->fetchAll();

        $resultats = [];

        // On transforme chaque ligne de la base en objet
        foreach ($lignes as $ligne) {
            $resultats[] = new Reaction(
                (int) $ligne['id_session'],
                (int) $ligne['id_extrait'],
                $ligne['choix'],
                new \DateTimeImmutable($ligne['date_reaction'])
            );
        }

        return $resultats;
    }

    // Récupérer une réaction précise
    public function getReactionById(
        int $idSession,
        int $idExtrait
    ): ?Reaction {
        $sql = "SELECT * FROM reaction
                WHERE id_session = :id_session
                AND id_extrait = :id_extrait";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id_session', $idSession, \PDO::PARAM_INT);
        $stmt->bindValue(':id_extrait', $idExtrait, \PDO::PARAM_INT);
        $stmt->execute();

        $ligne = $stmt->fetch();

        if ($ligne) {
            return new Reaction(
                (int) $ligne['id_session'],
                (int) $ligne['id_extrait'],
                $ligne['choix'],
                new \DateTimeImmutable($ligne['date_reaction'])
            );
        }

        return null; }
    // Toutes les réactions d'une session
    public function getReactionsBySession(int $idSession): array {
        $sql = "SELECT * FROM reaction WHERE id_session = :id_session";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id_session', $idSession, \PDO::PARAM_INT);
        $stmt->execute();

        $lignes = $stmt->fetchAll();

        $resultats = [];

        // On transforme chaque ligne de la base en objet
        foreach ($lignes as $ligne) {
            $resultats[] = new Reaction(
                (int) $ligne['id_session'],
                (int) $ligne['id_extrait'],
                $ligne['choix'],
                new \DateTimeImmutable($ligne['date_reaction'])
            );
        }

        return $resultats;
    }

    // Supprimer toutes les réactions d'une session (quand on quitte la session)
    public function removeReactionsBySession(int $idSession): bool {
        $sql = "DELETE FROM reaction WHERE id_session = :id_session";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id_session', $idSession, \PDO::PARAM_INT);

        return $stmt->execute();
    }
    // Ajouter une réaction
    public function addReaction(Reaction $reaction): bool {
        $sql = "INSERT INTO reaction
                    (id_session, id_extrait, choix, date_reaction)
                VALUES
                    (:id_session, :id_extrait, :choix, :date_reaction)";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id_session', $reaction->getIdSession(), \PDO::PARAM_INT);
        $stmt->bindValue(':id_extrait', $reaction->getIdExtrait(), \PDO::PARAM_INT);
        $stmt->bindValue(':choix', $reaction->getChoix());
        $stmt->bindValue(':date_reaction', $reaction->getDateReaction()->format('Y-m-d H:i:s'));

        return $stmt->execute();
    }

    // Modifier une réaction
    public function updateReaction(Reaction $reaction): bool {
        $sql = "UPDATE reaction SET
                    choix = :choix,
                    date_reaction = :date_reaction
                WHERE id_session = :id_session
                AND id_extrait = :id_extrait";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id_session', $reaction->getIdSession(), \PDO::PARAM_INT);
        $stmt->bindValue(':id_extrait', $reaction->getIdExtrait(), \PDO::PARAM_INT);
        $stmt->bindValue(':choix', $reaction->getChoix());
        $stmt->bindValue(':date_reaction', $reaction->getDateReaction()->format('Y-m-d H:i:s'));

        return $stmt->execute();
    }

    // Supprimer une réaction
    public function removeReaction(
        int $idSession,
        int $idExtrait
    ): bool {
        $sql = "DELETE FROM reaction
                WHERE id_session = :id_session
                AND id_extrait = :id_extrait";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id_session', $idSession, \PDO::PARAM_INT);
        $stmt->bindValue(':id_extrait', $idExtrait, \PDO::PARAM_INT);

        return $stmt->execute();
    }
}
