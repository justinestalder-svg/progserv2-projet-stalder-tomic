<?php

namespace Jetons;

use Database;

class JetonVerificationManager implements JetonVerificationManagerInterface {
    private Database $database;

    public function __construct() {
        $this->database = new Database();
    }

    public function getJetons(): array {
        $sql = "SELECT * FROM jeton_verification";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->execute();

        $lignes = $stmt->fetchAll();

        $resultats = [];

        // On transforme chaque ligne de la base en objet
        foreach ($lignes as $ligne) {
            // date_utilisation est vide (null) tant que le jeton n'a pas été utilisé
            $dateUtilisation = null;
            if ($ligne['date_utilisation'] !== null) {
                $dateUtilisation = new \DateTime($ligne['date_utilisation']);
            }

            $resultats[] = new JetonVerification(
                $ligne['id_jeton'],
                $ligne['type'],
                $ligne['valeur_hash'],
                $ligne['email_cible'],
                new \DateTime($ligne['date_creation']),
                new \DateTime($ligne['date_expiration']),
                $dateUtilisation,
                $ligne['id_compte']
            );
        }

        return $resultats;
    }

    public function getJetonById(int $id): ?JetonVerification {
        $sql = "SELECT * FROM jeton_verification WHERE id_jeton = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id', $id);
        $stmt->execute();

        $ligne = $stmt->fetch();

        if ($ligne) {
            // date_utilisation est vide (null) tant que le jeton n'a pas été utilisé
            $dateUtilisation = null;
            if ($ligne['date_utilisation'] !== null) {
                $dateUtilisation = new \DateTime($ligne['date_utilisation']);
            }

            return new JetonVerification(
                $ligne['id_jeton'],
                $ligne['type'],
                $ligne['valeur_hash'],
                $ligne['email_cible'],
                new \DateTime($ligne['date_creation']),
                new \DateTime($ligne['date_expiration']),
                $dateUtilisation,
                $ligne['id_compte']
            );
        }

        return null;
    }

    // Retrouve le jeton correspondant au lien sur lequel la personne a cliqué
    public function getJetonByValeurHash(string $valeurHash): ?JetonVerification {
        $sql = "SELECT * FROM jeton_verification WHERE valeur_hash = :valeur_hash";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':valeur_hash', $valeurHash);
        $stmt->execute();

        $ligne = $stmt->fetch();

        if ($ligne) {
            // date_utilisation est vide (null) tant que le jeton n'a pas été utilisé
            $dateUtilisation = null;
            if ($ligne['date_utilisation'] !== null) {
                $dateUtilisation = new \DateTime($ligne['date_utilisation']);
            }

            return new JetonVerification(
                $ligne['id_jeton'],
                $ligne['type'],
                $ligne['valeur_hash'],
                $ligne['email_cible'],
                new \DateTime($ligne['date_creation']),
                new \DateTime($ligne['date_expiration']),
                $dateUtilisation,
                $ligne['id_compte']
            );
        }

        return null;
    }

    public function addJeton(JetonVerification $jeton): int {
        $sql = "INSERT INTO jeton_verification (type, valeur_hash, email_cible, date_creation,
                    date_expiration, date_utilisation, id_compte)
                VALUES (:type, :valeur_hash, :email_cible, :date_creation,
                    :date_expiration, :date_utilisation, :id_compte)";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':type', $jeton->getType());
        $stmt->bindValue(':valeur_hash', $jeton->getValeurHash());
        $stmt->bindValue(':email_cible', $jeton->getEmailCible());
        $stmt->bindValue(':date_creation', $jeton->getDateCreation()->format('Y-m-d H:i:s'));
        $stmt->bindValue(':date_expiration', $jeton->getDateExpiration()->format('Y-m-d H:i:s'));
        // Si la date est vide, on enregistre NULL
        $dateUtilisation = null;
        if ($jeton->getDateUtilisation() !== null) {
            $dateUtilisation = $jeton->getDateUtilisation()->format('Y-m-d H:i:s');
        }
        $stmt->bindValue(':date_utilisation', $dateUtilisation);
        $stmt->bindValue(':id_compte', $jeton->getIdCompte(), \PDO::PARAM_INT);
        $stmt->execute();

        // Identifiant du jeton qui vient d'être créé
        return (int) $this->database->getPdo()->lastInsertId();
    }

    public function updateJeton(JetonVerification $jeton): bool {
        $sql = "UPDATE jeton_verification SET type = :type, valeur_hash = :valeur_hash, email_cible = :email_cible,
                    date_creation = :date_creation, date_expiration = :date_expiration,
                    date_utilisation = :date_utilisation, id_compte = :id_compte
                WHERE id_jeton = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':type', $jeton->getType());
        $stmt->bindValue(':valeur_hash', $jeton->getValeurHash());
        $stmt->bindValue(':email_cible', $jeton->getEmailCible());
        $stmt->bindValue(':date_creation', $jeton->getDateCreation()->format('Y-m-d H:i:s'));
        $stmt->bindValue(':date_expiration', $jeton->getDateExpiration()->format('Y-m-d H:i:s'));
        // Si la date est vide, on enregistre NULL
        $dateUtilisation = null;
        if ($jeton->getDateUtilisation() !== null) {
            $dateUtilisation = $jeton->getDateUtilisation()->format('Y-m-d H:i:s');
        }
        $stmt->bindValue(':date_utilisation', $dateUtilisation);
        $stmt->bindValue(':id_compte', $jeton->getIdCompte(), \PDO::PARAM_INT);
        $stmt->bindValue(':id', $jeton->getId());

        return $stmt->execute();
    }

    public function removeJeton(int $id): bool {
        $sql = "DELETE FROM jeton_verification WHERE id_jeton = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id', $id);

        return $stmt->execute();
    }
}
