<?php

namespace Comptes;

use Database;

class CompteManager implements CompteManagerInterface {
    private Database $database;

    public function __construct() {
        $this->database = new Database();
    }

    // Récupérer tous les comptes
    public function getComptes(): array {
        $sql = "SELECT * FROM compte";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->execute();

        $lignes = $stmt->fetchAll();

        $comptes = [];

        foreach ($lignes as $ligne) {
            // bloque_jusqua peut être vide (null) dans la base
            $bloqueJusqua = null;
            if ($ligne['bloque_jusqua'] !== null) {
                $bloqueJusqua = new \DateTime($ligne['bloque_jusqua']);
            }

            $compte = new Compte(
                $ligne['id_compte'],
                $ligne['pseudo'],
                $ligne['email'],
                $ligne['mot_de_passe_hash'],
                $ligne['langue'],
                (bool) $ligne['email_confirme'],
                new \DateTime($ligne['date_inscription']),
                new \DateTime($ligne['date_acceptation_cgu']),
                $ligne['nb_echecs_connexion'],
                $bloqueJusqua,
                $ligne['role']

            );
            $comptes[] = $compte;
        }

        return $comptes;
    }

    public function getCompteById(int $id): ?Compte {
        $sql = "SELECT * FROM compte WHERE id_compte = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id', $id);
        $stmt->execute();

        $ligne = $stmt->fetch();
        if ($ligne) {
            // bloque_jusqua peut être vide (null) dans la base
            $bloqueJusqua = null;
            if ($ligne['bloque_jusqua'] !== null) {
                $bloqueJusqua = new \DateTime($ligne['bloque_jusqua']);
            }

            return new Compte(
                $ligne['id_compte'],
                $ligne['pseudo'],
                $ligne['email'],
                $ligne['mot_de_passe_hash'],
                $ligne['langue'],
                (bool) $ligne['email_confirme'],
                new \DateTime($ligne['date_inscription']),
                new \DateTime($ligne['date_acceptation_cgu']),
                $ligne['nb_echecs_connexion'],
                $bloqueJusqua,
                $ligne['role']
            );
        }

        return null;
    }

    public function getCompteByEmail(string $email): ?Compte {
        $sql = "SELECT * FROM compte WHERE email = :email";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->execute();

        $ligne = $stmt->fetch();
        if ($ligne) {
            // bloque_jusqua peut être vide (null) dans la base
            $bloqueJusqua = null;
            if ($ligne['bloque_jusqua'] !== null) {
                $bloqueJusqua = new \DateTime($ligne['bloque_jusqua']);
            }

            return new Compte(
                $ligne['id_compte'],
                $ligne['pseudo'],
                $ligne['email'],
                $ligne['mot_de_passe_hash'],
                $ligne['langue'],
                (bool) $ligne['email_confirme'],
                new \DateTime($ligne['date_inscription']),
                new \DateTime($ligne['date_acceptation_cgu']),
                $ligne['nb_echecs_connexion'],
                $bloqueJusqua,
                $ligne['role']
            );
        }

        return null;
    }

    public function getCompteByPseudo(string $pseudo): ?Compte {
        $sql = "SELECT * FROM compte WHERE pseudo = :pseudo";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':pseudo', $pseudo);
        $stmt->execute();

        $ligne = $stmt->fetch();

        if ($ligne) {
            // bloque_jusqua peut être vide (null) dans la base
            $bloqueJusqua = null;
            if ($ligne['bloque_jusqua'] !== null) {
                $bloqueJusqua = new \DateTime($ligne['bloque_jusqua']);
            }

            return new Compte(
                $ligne['id_compte'],
                $ligne['pseudo'],
                $ligne['email'],
                $ligne['mot_de_passe_hash'],
                $ligne['langue'],
                (bool) $ligne['email_confirme'],
                new \DateTime($ligne['date_inscription']),
                new \DateTime($ligne['date_acceptation_cgu']),
                $ligne['nb_echecs_connexion'],
                $bloqueJusqua,
                $ligne['role']
            );
        }

        return null;
    }

    public function addCompte(Compte $compte): int {
        $sql = "INSERT INTO compte (pseudo, email, mot_de_passe_hash, langue, email_confirme,
                    date_inscription, date_acceptation_cgu, nb_echecs_connexion, bloque_jusqua)
                VALUES (:pseudo, :email, :mot_de_passe_hash, :langue, :email_confirme,
                    :date_inscription, :date_acceptation_cgu, :nb_echecs_connexion, :bloque_jusqua)";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':pseudo', $compte->getPseudo());
        $stmt->bindValue(':email', $compte->getEmail());
        $stmt->bindValue(':mot_de_passe_hash', $compte->getMotDePasseHash());
        $stmt->bindValue(':langue', $compte->getLangue());
        $stmt->bindValue(':email_confirme', $compte->isEmailConfirme(), \PDO::PARAM_BOOL);
        $stmt->bindValue(':date_inscription', $compte->getDateInscription()->format('Y-m-d H:i:s'));
        $stmt->bindValue(':date_acceptation_cgu', $compte->getDateAcceptationCgu()->format('Y-m-d H:i:s'));
        $stmt->bindValue(':nb_echecs_connexion', $compte->getNbEchecsConnexion(), \PDO::PARAM_INT);
        // Si la date est vide, on enregistre NULL
        $bloqueJusqua = null;
        if ($compte->getBloqueJusqua() !== null) {
            $bloqueJusqua = $compte->getBloqueJusqua()->format('Y-m-d H:i:s');
        }
        $stmt->bindValue(':bloque_jusqua', $bloqueJusqua);
        $stmt->execute();

        // Identifiant du compte qui vient d'être créé
        return (int) $this->database->getPdo()->lastInsertId();
    }

    public function updateCompte(Compte $compte): bool {
        $sql = "UPDATE compte SET pseudo = :pseudo, email = :email, mot_de_passe_hash = :mot_de_passe_hash,
                    langue = :langue, email_confirme = :email_confirme, date_inscription = :date_inscription,
                    date_acceptation_cgu = :date_acceptation_cgu, nb_echecs_connexion = :nb_echecs_connexion,
                    bloque_jusqua = :bloque_jusqua
                WHERE id_compte = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':pseudo', $compte->getPseudo());
        $stmt->bindValue(':email', $compte->getEmail());
        $stmt->bindValue(':mot_de_passe_hash', $compte->getMotDePasseHash());
        $stmt->bindValue(':langue', $compte->getLangue());
        $stmt->bindValue(':email_confirme', $compte->isEmailConfirme(), \PDO::PARAM_BOOL);
        $stmt->bindValue(':date_inscription', $compte->getDateInscription()->format('Y-m-d H:i:s'));
        $stmt->bindValue(':date_acceptation_cgu', $compte->getDateAcceptationCgu()->format('Y-m-d H:i:s'));
        $stmt->bindValue(':nb_echecs_connexion', $compte->getNbEchecsConnexion(), \PDO::PARAM_INT);
        // Si la date est vide, on enregistre NULL
        $bloqueJusqua = null;
        if ($compte->getBloqueJusqua() !== null) {
            $bloqueJusqua = $compte->getBloqueJusqua()->format('Y-m-d H:i:s');
        }
        $stmt->bindValue(':bloque_jusqua', $bloqueJusqua);

        $stmt->bindValue(':id', $compte->getId());

        return $stmt->execute();
    }

    public function updateRole(int $idCompte, string $role): bool {
        $sql = "UPDATE compte SET role = :role WHERE id_compte = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':role', $role);
        $stmt->bindValue(':id', $idCompte);

        return $stmt->execute();
    }

    public function removeCompte(int $id): bool {
        $sql = "DELETE FROM compte WHERE id_compte = :id";

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id', $id);

        return $stmt->execute();
    }
}
